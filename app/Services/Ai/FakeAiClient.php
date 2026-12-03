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

    /** @var list<AiToolResponse|\Throwable> */
    private array $toolAnswers = [];

    /** @var list<array{system: string, content: string, tools: list<string>}> every tools call, for the tests */
    public array $toolRequests = [];

    /** Queue the tool the model «chooses» on the next tools call. */
    public function pushTool(string $name, array $arguments): static
    {
        $this->toolAnswers[] = new AiToolResponse('', [new ToolCall($name, $arguments)], 100, 20);

        return $this;
    }

    /** Queue a plain sentence: the model chose no tool. */
    public function pushToolText(string $text): static
    {
        $this->toolAnswers[] = new AiToolResponse($text, [], 100, 20);

        return $this;
    }

    /** Queue an error for the next tools call. */
    public function pushToolError(\Throwable $error): static
    {
        $this->toolAnswers[] = $error;

        return $this;
    }

    public function completeWithTools(string $systemPrompt, string $userContent, array $tools, int $maxOutputTokens): AiToolResponse
    {
        $this->toolRequests[] = [
            'system' => $systemPrompt,
            'content' => $userContent,
            'tools' => array_map(fn (ToolDefinition $tool) => $tool->name, $tools),
        ];

        $answer = array_shift($this->toolAnswers) ?? new AiToolResponse('', []);

        if ($answer instanceof \Throwable) {
            throw $answer;
        }

        return $answer;
    }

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
