<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use App\Models\AiRequest;
use App\Models\User;

/**
 * Every model call goes through here (S4-21): the daily limits, the usage log in
 * ai_requests, and the «valid JSON or one retry» rule. Callers get a validated array
 * or one of three exceptions, never raw model text.
 */
class AiGateway
{
    /** Types that count as one assistant question by a member. */
    /** Types that count as one assistant question by a member. */
    private const MEMBER_QUESTION_TYPES = ['assistant_parse', 'assistant_more', 'assistant_act'];

    public function __construct(private readonly AiClient $client) {}

    public function isEnabled(): bool
    {
        return $this->client->isConfigured();
    }

    public function questionsLeftToday(User $user): int
    {
        $used = AiRequest::query()->today()
            ->where('user_id', $user->id)
            ->whereIn('type', self::MEMBER_QUESTION_TYPES)
            ->where('status', '!=', AiRequest::STATUS_LIMITED)
            ->count();

        return max(0, (int) config('ai.limits.per_member_daily') - $used);
    }

    /** FR-8: 20 questions per member per day. The refused attempt is logged as «limited». */
    public function ensureMemberCanAsk(User $user, string $type): void
    {
        if ($this->questionsLeftToday($user) === 0) {
            $this->log($type, $user, AiRequest::STATUS_LIMITED);

            throw new AiLimitException('Daily member limit reached.');
        }
    }

    /**
     * Ask the model for JSON and validate it. $validate gets the decoded array and returns
     * the clean array, or null when the answer is not usable; then the model gets one more
     * try (FR-2). One row is logged per call, with the tokens of both tries.
     *
     * @param  callable(array): (array|null)  $validate
     *
     * @throws AiUnavailableException|AiLimitException|AiInvalidOutputException
     */
    public function json(string $type, ?User $user, string $systemPrompt, string $content, callable $validate): array
    {
        if (! $this->isEnabled()) {
            throw new AiUnavailableException('No API key.');
        }

        $this->ensureAppCanCall($type, $user);

        $started = hrtime(true);
        $inputTokens = 0;
        $outputTokens = 0;

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            try {
                $response = $this->client->completeJson($systemPrompt, $content, (int) config('ai.max_output_tokens'));
            } catch (AiProviderException $e) {
                $this->log($type, $user, AiRequest::STATUS_PROVIDER_ERROR, $inputTokens, $outputTokens, $started);
                report($e);

                throw new AiUnavailableException($e->getMessage(), 0, $e);
            }

            $inputTokens += $response->inputTokens;
            $outputTokens += $response->outputTokens;

            $decoded = self::decode($response->text);
            $clean = $decoded === null ? null : $validate($decoded);

            if ($clean !== null) {
                $this->log($type, $user, AiRequest::STATUS_OK, $inputTokens, $outputTokens, $started);

                return $clean;
            }
        }

        $this->log($type, $user, AiRequest::STATUS_INVALID_OUTPUT, $inputTokens, $outputTokens, $started);

        throw new AiInvalidOutputException('The model did not answer with valid JSON twice.');
    }

    /**
     * Offer tools to the model (final defense). Same limits and same log row as json().
     * Returns the ONE tool the model chose among those offered, or null. Nothing runs here.
     *
     * @param  list<ToolDefinition>  $tools
     *
     * @throws AiUnavailableException|AiLimitException
     */
    public function tools(string $type, User $user, string $systemPrompt, string $content, array $tools): ?ToolCall
    {
        if (! $this->isEnabled()) {
            throw new AiUnavailableException('No API key.');
        }

        $this->ensureAppCanCall($type, $user);
        $started = hrtime(true);

        try {
            $response = $this->client->completeWithTools($systemPrompt, $content, $tools, (int) config('ai.max_output_tokens'));
        } catch (AiProviderException $e) {
            $this->log($type, $user, AiRequest::STATUS_PROVIDER_ERROR, 0, 0, $started);
            report($e);

            throw new AiUnavailableException($e->getMessage(), 0, $e);
        }

        $this->log($type, $user, AiRequest::STATUS_OK, $response->inputTokens, $response->outputTokens, $started);

        // Only the FIRST call, and only if it is a tool we offered: the model can never do two things,
        // and a made-up tool name («delete_account») is simply ignored.
        $offered = array_map(fn (ToolDefinition $tool) => $tool->name, $tools);
        $call = $response->calls[0] ?? null;

        return $call !== null && in_array($call->name, $offered, true) ? $call : null;
    }

    /** Confirmed actions left today for this member (final defense, requirement 5). */
    public function actionsLeftToday(User $user): int
    {
        $done = AiRequest::query()->today()
            ->where('user_id', $user->id)
            ->whereIn('type', AiRequest::ACTION_TYPES)
            ->where('status', AiRequest::STATUS_OK)
            ->count();

        return max(0, (int) config('ai.limits.actions_per_member_daily') - $done);
    }

    /** Called before an action runs. The refused attempt is logged as «limited». */
    public function ensureMemberCanAct(User $user, string $type): void
    {
        if ($this->actionsLeftToday($user) === 0) {
            $this->log($type, $user, AiRequest::STATUS_LIMITED);

            throw new AiLimitException('Daily action limit reached.');
        }
    }

    /** One row per confirmed action: this is what the daily action limit counts. */
    public function recordAction(User $user, string $type): void
    {
        $this->log($type, $user, AiRequest::STATUS_OK);
    }

    /** The app-wide limit counts model calls only; confirmed actions are not model calls. */
    private function ensureAppCanCall(string $type, ?User $user): void
    {
        $calledToday = AiRequest::query()->today()
            ->where('status', '!=', AiRequest::STATUS_LIMITED)
            ->whereNotIn('type', AiRequest::ACTION_TYPES)
            ->count();

        if ($calledToday >= (int) config('ai.limits.app_daily')) {
            $this->log($type, $user, AiRequest::STATUS_LIMITED);

            throw new AiLimitException('Daily app limit reached.');
        }
    }

    /** The answer as an array, tolerating a ```json fence around it. */
    public static function decode(string $text): ?array
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text) ?? $text;
        $decoded = json_decode($text, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function log(string $type, ?User $user, string $status, int $in = 0, int $out = 0, ?int $started = null): void
    {
        AiRequest::create([
            'user_id' => $user?->id,
            'type' => $type,
            'input_tokens' => $in,
            'output_tokens' => $out,
            'duration_ms' => $started === null ? 0 : (int) ((hrtime(true) - $started) / 1_000_000),
            'status' => $status,
        ]);
    }
}
