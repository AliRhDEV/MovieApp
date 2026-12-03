<?php

namespace App\Services\Ai;

/**
 * One action the model may ask for (final defense), written once and turned into the
 * format of each provider. The schema uses only keys both providers accept
 * (type, description, properties, items, required, enum).
 */
final class ToolDefinition
{
    /** @param array<string, mixed> $parameters JSON schema of the arguments */
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly array $parameters,
    ) {}

    /** One entry of OpenAI's «tools» list. */
    public function forOpenAi(): array
    {
        return ['type' => 'function', 'function' => [
            'name' => $this->name,
            'description' => $this->description,
            'parameters' => $this->parameters,
        ]];
    }

    /** One entry of Gemini's «functionDeclarations» list. */
    public function forGemini(): array
    {
        return ['name' => $this->name, 'description' => $this->description, 'parameters' => $this->parameters];
    }
}
