<?php

namespace App\Services\Ai;

use App\Contracts\AiClient;

/**
 * A provider that never leaves the app, for the tests and the browser tests (S4-21 BR-3).
 * Answers are queued with push() and returned in order; every call is recorded.
 */
class FakeAiClient implements AiClient
{
    /** @var list<string|\Throwable> */
    private array $answers = [];

    /** @var list<array{system: string, content: string}> */
    public array $calls = [];

    public function __construct(private bool $configured = true) {}

    /** Queue an answer: an array (sent as JSON), a raw string, or an exception to throw. */
    public function push(array|string|\Throwable $answer): static
    {
        $this->answers[] = is_array($answer) ? json_encode($answer, JSON_UNESCAPED_UNICODE) : $answer;

        return $this;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function completeJson(string $systemPrompt, string $userContent, int $maxOutputTokens): AiResponse
    {
        $this->calls[] = ['system' => $systemPrompt, 'content' => $userContent];
        $answer = array_shift($this->answers) ?? new AiProviderException('No fake answer queued.');

        if ($answer instanceof \Throwable) {
            throw $answer;
        }

        return new AiResponse($answer, 100, 50);
    }
}
