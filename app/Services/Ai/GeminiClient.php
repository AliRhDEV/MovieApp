<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini API (S4-21). One REST call per answer: generateContent with a system
 * instruction, the member data as user content and a JSON-only response.
 * The key is sent in the x-goog-api-key header, never in the URL, so it cannot end up in logs.
 */
class GeminiClient implements AiClient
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
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $userContent]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.4,
                'maxOutputTokens' => $maxOutputTokens,
                // No hidden «thinking» tokens: they cost money and would eat the output budget.
                'thinkingConfig' => ['thinkingBudget' => 0],
            ],
        ];

        $response = $this->send($body);

        // A model that cannot turn thinking off rejects the setting: ask again without it.
        if ($response->status() === 400 && str_contains(strtolower($response->body()), 'thinking')) {
            unset($body['generationConfig']['thinkingConfig']);
            $response = $this->send($body);
        }

        if (! $response->successful()) {
            throw new AiProviderException('Gemini answered HTTP '.$response->status().'.');
        }

        $parts = $response->json('candidates.0.content.parts') ?? [];
        $text = collect(is_array($parts) ? $parts : [])
            ->reject(fn ($part) => ! is_array($part) || ($part['thought'] ?? false))
            ->pluck('text')
            ->filter(fn ($value) => is_string($value))
            ->implode('');

        return new AiResponse(
            $text,
            (int) $response->json('usageMetadata.promptTokenCount', 0),
            (int) $response->json('usageMetadata.candidatesTokenCount', 0),
        );
    }

    private function send(array $body): Response
    {
        try {
            return Http::withHeaders(['x-goog-api-key' => (string) $this->apiKey])
                ->acceptJson()
                ->timeout($this->timeout)
                ->post(rtrim($this->baseUrl, '/').'/models/'.rawurlencode($this->model).':generateContent', $body);
        } catch (ConnectionException) {
            throw new AiProviderException('Gemini could not be reached.');
        }
    }
}
