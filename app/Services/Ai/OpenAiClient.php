<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * OpenAI API (S4-21, final defense). One Chat Completions call per answer: the system prompt and
 * the member data as the user message; JSON mode or function calling. The key goes in the
 * Authorization header only.
 */
class OpenAiClient implements AiClient
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly string $baseUrl,
        private readonly int $timeout,
    ) {}

    public function isConfigured(): bool
    {
        return is_string($this->apiKey) && trim($this->apiKey) !== '';
    }

    public function completeJson(string $systemPrompt, string $userContent, int $maxOutputTokens): AiResponse
    {
        $response = $this->chat([
            'model' => $this->model,
            'messages' => [
                // JSON mode refuses a request whose messages never mention JSON, so say it here.
                ['role' => 'system', 'content' => $systemPrompt."\n\nAnswer with a single JSON object only."],
                ['role' => 'user', 'content' => $userContent],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.4,
            'max_completion_tokens' => $maxOutputTokens,
        ]);

        $text = $response->json('choices.0.message.content');

        return new AiResponse(is_string($text) ? $text : '', ...$this->tokens($response));
    }

    public function completeWithTools(string $systemPrompt, string $userContent, array $tools, int $maxOutputTokens): AiToolResponse
    {
        $response = $this->chat([
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userContent],
            ],
            'tools' => array_map(fn (ToolDefinition $tool) => $tool->forOpenAi(), $tools),
            'tool_choice' => 'auto',
            // One action per message: the model may not ask for several at once.
            'parallel_tool_calls' => false,
            'temperature' => 0.1,
            'max_completion_tokens' => $maxOutputTokens,
        ]);

        $calls = collect($response->json('choices.0.message.tool_calls') ?? [])
            ->filter(fn ($call) => is_array($call) && is_string($call['function']['name'] ?? null))
            ->map(function (array $call) {
                // OpenAI sends the arguments as a JSON string, not an object.
                $arguments = json_decode((string) ($call['function']['arguments'] ?? ''), true);

                return new ToolCall($call['function']['name'], is_array($arguments) ? $arguments : []);
            })
            ->values()
            ->all();

        $text = $response->json('choices.0.message.content');

        return new AiToolResponse(is_string($text) ? $text : '', $calls, ...$this->tokens($response));
    }

    /** Sends one request; asks again without temperature for models that only accept the default. */
    private function chat(array $body): Response
    {
        if (! $this->isConfigured()) {
            throw new AiProviderException('No API key.');
        }

        $response = $this->send($body);

        if ($response->status() === 400 && str_contains(strtolower($response->body()), 'temperature')) {
            unset($body['temperature']);
            $response = $this->send($body);
        }

        if (! $response->successful()) {
            throw new AiProviderException('OpenAI answered HTTP '.$response->status().'.');
        }

        return $response;
    }

    /** @return array{int, int} input and output tokens */
    private function tokens(Response $response): array
    {
        return [(int) $response->json('usage.prompt_tokens', 0), (int) $response->json('usage.completion_tokens', 0)];
    }

    private function send(array $body): Response
    {
        try {
            return Http::withToken((string) $this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post(rtrim($this->baseUrl, '/').'/chat/completions', $body);
        } catch (ConnectionException) {
            throw new AiProviderException('OpenAI could not be reached.');
        }
    }
}
