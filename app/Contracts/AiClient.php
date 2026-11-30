<?php

namespace App\Contracts;

use App\Services\Ai\AiProviderException;
use App\Services\Ai\AiResponse;

/**
 * A large language model provider (S4-21 NFR-1). The app only needs one thing from it:
 * a JSON answer to a system prompt plus delimited member data. Swapping providers
 * means writing one new class that implements this interface.
 */
interface AiClient
{
    /** False when the provider cannot be used (no API key): the AI features switch off (FR-9). */
    public function isConfigured(): bool;

    /**
     * @throws AiProviderException when the provider is down or answers with an error
     */
    public function completeJson(string $systemPrompt, string $userContent, int $maxOutputTokens): AiResponse;
}
