<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Services\AccountDeletionService;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

/** S4-06 FR-2, FR-5, BR-1, BR-2, BR-4: who may call the API and what errors look like. */
class ApiAuthenticationTest extends ApiTestCase
{
    public function test_a_call_without_a_token_gets_a_json_401(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Unauthenticated.']);
    }

    public function test_a_browser_style_call_without_a_token_is_not_redirected_to_the_login_page(): void
    {
        $this->get('/api/v1/me/watchlist', ['Accept' => 'text/html'])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Unauthenticated.']);
    }

    public function test_the_session_of_the_web_page_does_not_open_the_api(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->getJson('/api/v1/me')
            ->assertUnauthorized();
    }

    public function test_a_valid_token_returns_its_member(): void
    {
        $user = User::factory()->create(['name' => 'Ali Rahal', 'email' => 'ali@example.test']);
        $token = $user->createToken('Script', ['read'])->plainTextToken;

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Ali Rahal')
            ->assertJsonPath('data.email', 'ali@example.test')
            ->assertJsonPath('meta.tokenAbilities', ['read']);

        $this->assertNotNull(PersonalAccessToken::first()->last_used_at);
    }

    public function test_tokens_are_stored_hashed_with_a_recognisable_prefix(): void
    {
        $plain = User::factory()->create()->createToken('Script', ['read'])->plainTextToken;

        [, $secret] = explode('|', $plain, 2);
        $this->assertStringStartsWith('movieapp_', $secret);
        $this->assertSame(hash('sha256', $secret), PersonalAccessToken::first()->token);
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => $secret]);
    }

    public function test_ac4_a_revoked_token_gets_401(): void
    {
        $user = User::factory()->create();
        $newToken = $user->createToken('Phone', ['read']);
        $this->getJson('/api/v1/me', $this->bearer($newToken->plainTextToken))->assertOk();

        $newToken->accessToken->delete();
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/me', $this->bearer($newToken->plainTextToken))->assertUnauthorized();
    }

    public function test_ac2_a_read_token_cannot_change_data(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read']);

        $this->postJson('/api/v1/me/watchlist', ['tmdb_id' => 27205])
            ->assertForbidden()
            ->assertJsonStructure(['message']);
        $this->assertDatabaseCount('watchlist_items', 0);
    }

    public function test_ac7_a_blocked_members_token_stops_working(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Script', ['read', 'write'])->plainTextToken;
        $user->forceFill(['is_blocked' => true])->save();

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertForbidden()
            ->assertExactJson(['message' => 'Your account has been blocked. Please contact an administrator.']);
    }

    public function test_ac5_the_61st_call_in_a_minute_gets_a_json_429(): void
    {
        $token = User::factory()->create()->createToken('Script', ['read'])->plainTextToken;

        for ($call = 1; $call <= 60; $call++) {
            $this->getJson('/api/v1/me', $this->bearer($token))->assertOk();
            $this->app['auth']->forgetGuards();
        }

        $this->getJson('/api/v1/me', $this->bearer($token))
            ->assertStatus(429)
            ->assertJsonStructure(['message'])
            ->assertHeader('Retry-After');
    }

    public function test_the_limit_is_counted_per_token(): void
    {
        $user = User::factory()->create();
        $busy = $user->createToken('Busy', ['read'])->plainTextToken;
        $quiet = $user->createToken('Quiet', ['read'])->plainTextToken;

        for ($call = 1; $call <= 60; $call++) {
            $this->getJson('/api/v1/me', $this->bearer($busy));
            $this->app['auth']->forgetGuards();
        }

        $this->getJson('/api/v1/me', $this->bearer($busy))->assertStatus(429);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $this->bearer($quiet))->assertOk();
    }

    public function test_unknown_api_routes_answer_json_404_without_internal_names(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['read', 'write']);

        $this->getJson('/api/v1/nothing-here')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
        $this->deleteJson('/api/v1/reviews/987654')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    }

    public function test_br4_deleting_the_account_deletes_its_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('One', ['read']);
        $user->createToken('Two', ['read', 'write']);
        $other = User::factory()->create();
        $other->createToken('Theirs', ['read']);

        app(AccountDeletionService::class)->delete($user);

        $this->assertSame(1, PersonalAccessToken::count());
        $this->assertTrue(PersonalAccessToken::first()->tokenable->is($other));
    }
}
