<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini API (S4-21, final defense). One REST call per answer: generateContent with a
 * system instruction and the member data as user content; JSON-only answers or function calling.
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
        $response = $this->generate([
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $userContent]]]],
            'generationConfig' => [
                'responseMimeType' => 'application/json',
                'temperature' => 0.4,
                'maxOutputTokens' => $maxOutputTokens,
                // No hidden «thinking» tokens: they cost money and would eat the output budget.
                'thinkingConfig' => ['thinkingBudget' => 0],
            ],
        ]);

        return new AiResponse($this->text($response), ...$this->tokens($response));
    }

    public function completeWithTools(string $systemPrompt, string $userContent, array $tools, int $maxOutputTokens): AiToolResponse
    {
        $response = $this->generate([
            'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $userContent]]]],
            'tools' => [['functionDeclarations' => array_map(fn (ToolDefinition $tool) => $tool->forGemini(), $tools)]],
            // AUTO: the model may also answer with a sentence when no tool fits.
            'toolConfig' => ['functionCallingConfig' => ['mode' => 'AUTO']],
            'generationConfig' => [
                'temperature' => 0.1,
                'maxOutputTokens' => $maxOutputTokens,
                'thinkingConfig' => ['thinkingBudget' => 0],
            ],
        ]);

        $calls = collect($this->parts($response))
            ->map(fn (array $part) => $part['functionCall'] ?? null)
            ->filter(fn ($call) => is_array($call) && is_string($call['name'] ?? null))
            ->map(fn (array $call) => new ToolCall($call['name'], is_array($call['args'] ?? null) ? $call['args'] : []))
            ->values()
            ->all();

        return new AiToolResponse($this->text($response), $calls, ...$this->tokens($response));
    }

    /** Sends one request; asks again without «thinking» when the model refuses that setting. */
    private function generate(array $body): Response
    {
        if (! $this->isConfigured()) {
            throw new AiProviderException('No API key.');
        }

        $response = $this->send($body);

        if ($response->status() === 400 && str_contains(strtolower($response->body()), 'thinking')) {
            unset($body['generationConfig']['thinkingConfig']);
            $response = $this->send($body);
        }

        if (! $response->successful()) {
            throw new AiProviderException('Gemini answered HTTP '.$response->status().'.');
        }

        return $response;
    }

    /** @return list<array> the answer's parts, without the model's hidden «thought» parts */
    private function parts(Response $response): array
    {
        $parts = $response->json('candidates.0.content.parts') ?? [];

        return collect(is_array($parts) ? $parts : [])
            ->filter(fn ($part) => is_array($part) && ! ($part['thought'] ?? false))
            ->values()
            ->all();
    }

    private function text(Response $response): string
    {
        return collect($this->parts($response))->pluck('text')->filter(fn ($value) => is_string($value))->implode('');
    }

    /** @return array{int, int} input and output tokens */
    private function tokens(Response $response): array
    {
        return [
            (int) $response->json('usageMetadata.promptTokenCount', 0),
            (int) $response->json('usageMetadata.candidatesTokenCount', 0),
        ];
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
