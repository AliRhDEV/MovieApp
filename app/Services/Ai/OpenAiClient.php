<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * OpenAI API (S4-21). One Chat Completions call per answer: the system prompt, the member
 * data as the user message and JSON mode on. The key goes in the Authorization header only.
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
        if (! $this->isConfigured()) {
            throw new AiProviderException('No API key.');
        }

        $body = [
            'model' => $this->model,
            'messages' => [
                // JSON mode refuses a request whose messages never mention JSON, so say it here.
                ['role' => 'system', 'content' => $systemPrompt."\n\nAnswer with a single JSON object only."],
                ['role' => 'user', 'content' => $userContent],
            ],
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.4,
            'max_completion_tokens' => $maxOutputTokens,
        ];

        $response = $this->send($body);

        // Reasoning models only accept the default temperature: ask again without it.
        if ($response->status() === 400 && str_contains(strtolower($response->body()), 'temperature')) {
            unset($body['temperature']);
            $response = $this->send($body);
        }

        if (! $response->successful()) {
            throw new AiProviderException('OpenAI answered HTTP '.$response->status().'.');
        }

        $text = $response->json('choices.0.message.content');

        return new AiResponse(
            is_string($text) ? $text : '',
            (int) $response->json('usage.prompt_tokens', 0),
            (int) $response->json('usage.completion_tokens', 0),
        );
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
