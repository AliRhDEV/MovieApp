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
    private const MEMBER_QUESTION_TYPES = ['assistant_parse', 'assistant_more'];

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

        $calledToday = AiRequest::query()->today()->where('status', '!=', AiRequest::STATUS_LIMITED)->count();
        if ($calledToday >= (int) config('ai.limits.app_daily')) {
            $this->log($type, $user, AiRequest::STATUS_LIMITED);

            throw new AiLimitException('Daily app limit reached.');
        }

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
