<?php

namespace Tests\Feature\Ai;

use App\Contracts\AiClient;
use App\Services\Ai\AiProviderException;
use App\Services\Ai\ToolDefinition;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Final defense, requirement 3: each provider gets its own key, never the other's. */
class ProviderKeysTest extends TestCase
{
    private const OPENAI_KEY = 'sk-test-openai-only';

    private const GEMINI_KEY = 'test-gemini-only';

    protected function setUp(): void
    {
        parent::setUp();

        // Both keys are set at the same time: the worst case for a mix-up.
        config([
            'ai.providers.openai.api_key' => self::OPENAI_KEY,
            'ai.providers.gemini.api_key' => self::GEMINI_KEY,
        ]);
    }

    private function client(string $provider): AiClient
    {
        config(['ai.provider' => $provider]);
        $this->app->forgetInstance(AiClient::class);

        return app(AiClient::class);
    }

    private function tool(): ToolDefinition
    {
        return new ToolDefinition('rate_movie', 'Rate a movie.', ['type' => 'object', 'properties' => ['stars' => ['type' => 'integer']]]);
    }

    /** True when the key appears anywhere in the request: headers, address or body. */
    private function carries(Request $request, string $key): bool
    {
        return str_contains(json_encode($request->headers()).$request->url().$request->body(), $key);
    }

    public function test_gemini_receives_only_the_gemini_key(): void
    {
        Http::fake(['*' => Http::response(['candidates' => [['content' => ['parts' => [
            ['functionCall' => ['name' => 'rate_movie', 'args' => ['stars' => 4]]],
        ]]]]])]);

        $response = $this->client('gemini')->completeWithTools('system', 'content', [$this->tool()], 100);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'generativelanguage.googleapis.com')
            && $request->hasHeader('x-goog-api-key', self::GEMINI_KEY)
            && $request['tools'][0]['functionDeclarations'][0]['name'] === 'rate_movie');
        Http::assertNotSent(fn (Request $request) => $this->carries($request, self::OPENAI_KEY) || str_contains($request->url(), 'openai.com'));

        $this->assertSame('rate_movie', $response->calls[0]->name);
        $this->assertSame(['stars' => 4], $response->calls[0]->arguments);
    }

    public function test_openai_receives_only_the_openai_key(): void
    {
        Http::fake(['*' => Http::response(['choices' => [['message' => ['content' => null, 'tool_calls' => [
            ['id' => 'call_1', 'type' => 'function', 'function' => ['name' => 'rate_movie', 'arguments' => '{"stars":4}']],
        ]]]]])]);

        $response = $this->client('openai')->completeWithTools('system', 'content', [$this->tool()], 100);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'api.openai.com')
            && $request->hasHeader('Authorization', 'Bearer '.self::OPENAI_KEY)
            && $request['tools'][0]['function']['name'] === 'rate_movie'
            && $request['parallel_tool_calls'] === false);
        Http::assertNotSent(fn (Request $request) => $this->carries($request, self::GEMINI_KEY) || str_contains($request->url(), 'googleapis.com'));

        $this->assertSame(['stars' => 4], $response->calls[0]->arguments);
    }

    public function test_a_provider_without_its_own_key_never_borrows_the_other(): void
    {
        config(['ai.providers.gemini.api_key' => null]);
        Http::fake();

        $client = $this->client('gemini');
        $this->assertFalse($client->isConfigured()); // the OpenAI key is NOT used instead

        try {
            $client->completeJson('system', 'content', 10);
        } catch (AiProviderException) {
            // expected: no key, no call
        }

        Http::assertNothingSent();
    }
}
