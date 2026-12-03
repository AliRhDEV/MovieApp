<?php

namespace Tests\Feature\Ai;

use App\Contracts\AiClient;
use App\Services\Ai\AiProviderException;
use App\Services\Ai\GeminiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S4-21 NFR-1, BR-3: the Gemini request and answer, always with a faked HTTP layer. */
class GeminiClientTest extends TestCase
{
    private function client(?string $key = 'test-key'): GeminiClient
    {
        return new GeminiClient($key, 'gemini-flash-latest', 'https://generativelanguage.googleapis.com/v1beta', 15);
    }

    public function test_it_sends_the_system_prompt_the_data_and_asks_for_json(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [
                ['text' => 'hidden reasoning', 'thought' => true],
                ['text' => '{"picks": []}'],
            ]]]],
            'usageMetadata' => ['promptTokenCount' => 321, 'candidatesTokenCount' => 12],
        ])]);

        $answer = $this->client()->completeJson('System rules', '<member_request>hi</member_request>', 800);

        $this->assertSame('{"picks": []}', $answer->text);
        $this->assertSame([321, 12], [$answer->inputTokens, $answer->outputTokens]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent'
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && ! str_contains($request->url(), 'test-key') // the key never goes in the URL
                && $request['systemInstruction']['parts'][0]['text'] === 'System rules'
                && $request['contents'][0]['parts'][0]['text'] === '<member_request>hi</member_request>'
                && $request['generationConfig']['responseMimeType'] === 'application/json'
                && $request['generationConfig']['maxOutputTokens'] === 800;
        });
    }

    public function test_a_model_that_cannot_turn_thinking_off_is_asked_again_without_it(): void
    {
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => ['message' => 'thinkingBudget is not supported']], 400)
            ->push(['candidates' => [['content' => ['parts' => [['text' => '{}']]]]]]);

        $this->assertSame('{}', $this->client()->completeJson('s', 'c', 800)->text);

        $sent = Http::recorded();
        $this->assertArrayHasKey('thinkingConfig', $sent[0][0]['generationConfig']);
        $this->assertArrayNotHasKey('thinkingConfig', $sent[1][0]['generationConfig']);
    }

    public function test_errors_and_timeouts_become_provider_exceptions(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'quota'], 429)]);
        $this->expectException(AiProviderException::class);
        $this->client()->completeJson('s', 'c', 800);
    }

    public function test_a_connection_failure_becomes_a_provider_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->expectException(AiProviderException::class);
        $this->client()->completeJson('s', 'c', 800);
    }

    public function test_without_a_key_it_is_not_configured_and_calls_nothing(): void
    {
        Http::fake();

        $this->assertFalse($this->client(null)->isConfigured());
        $this->assertFalse($this->client('  ')->isConfigured());
        $this->assertTrue($this->client()->isConfigured());

        try {
            $this->client(null)->completeJson('s', 'c', 800);
            $this->fail('Expected an exception.');
        } catch (AiProviderException) {
        }
        Http::assertNothingSent();
    }

    public function test_the_app_uses_gemini_with_the_key_from_the_environment(): void
    {
        config(['ai.provider' => 'gemini', 'ai.providers.gemini.api_key' => 'from-env']);
        $this->app->forgetInstance(AiClient::class);

        $client = app(AiClient::class);

        $this->assertInstanceOf(GeminiClient::class, $client);
        $this->assertTrue($client->isConfigured());
    }
}
