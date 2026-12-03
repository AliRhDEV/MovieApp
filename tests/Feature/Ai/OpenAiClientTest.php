<?php

namespace Tests\Feature\Ai;

use App\Contracts\AiClient;
use App\Services\Ai\AiProviderException;
use App\Services\Ai\OpenAiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** S4-21 NFR-1, BR-3: the OpenAI request and answer, always with a faked HTTP layer. */
class OpenAiClientTest extends TestCase
{
    private function client(?string $key = 'test-key'): OpenAiClient
    {
        return new OpenAiClient($key, 'gpt-4.1-mini', 'https://api.openai.com/v1', 15);
    }

    public function test_it_sends_the_system_prompt_the_data_and_asks_for_json(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'choices' => [['message' => ['role' => 'assistant', 'content' => '{"picks": []}']]],
            'usage' => ['prompt_tokens' => 321, 'completion_tokens' => 12],
        ])]);

        $answer = $this->client()->completeJson('System rules', '<member_request>hi</member_request>', 800);

        $this->assertSame('{"picks": []}', $answer->text);
        $this->assertSame([321, 12], [$answer->inputTokens, $answer->outputTokens]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && ! str_contains($request->url(), 'test-key')
                && $request['model'] === 'gpt-4.1-mini'
                && str_starts_with($request['messages'][0]['content'], 'System rules')
                && str_contains($request['messages'][0]['content'], 'JSON')
                && $request['messages'][1]['content'] === '<member_request>hi</member_request>'
                && $request['response_format']['type'] === 'json_object'
                && $request['max_completion_tokens'] === 800;
        });
    }

    public function test_a_model_that_rejects_temperature_is_asked_again_without_it(): void
    {
        Http::fakeSequence('api.openai.com/*')
            ->push(['error' => ['message' => "Unsupported value: 'temperature' does not support 0.4"]], 400)
            ->push(['choices' => [['message' => ['content' => '{}']]]]);

        $this->assertSame('{}', $this->client()->completeJson('s', 'c', 800)->text);

        $sent = Http::recorded();
        $this->assertArrayHasKey('temperature', $sent[0][0]->data());
        $this->assertArrayNotHasKey('temperature', $sent[1][0]->data());
    }

    public function test_errors_and_timeouts_become_provider_exceptions(): void
    {
        Http::fake(['api.openai.com/*' => Http::response(['error' => 'quota'], 429)]);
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

    public function test_the_app_uses_openai_with_the_key_from_the_environment(): void
    {
        config(['ai.provider' => 'openai', 'ai.providers.openai.api_key' => 'from-env']);
        $this->app->forgetInstance(AiClient::class);

        $client = app(AiClient::class);

        $this->assertInstanceOf(OpenAiClient::class, $client);
        $this->assertTrue($client->isConfigured());
    }
}
