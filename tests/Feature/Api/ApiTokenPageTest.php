<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

/** S4-06 FR-1, UI-1, US-1, US-4: the «API tokens» page. */
class ApiTokenPageTest extends ApiTestCase
{
    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('api-tokens.index'))->assertRedirect(route('login'));
    }

    public function test_the_edit_profile_page_links_to_the_token_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee(route('api-tokens.index'));
    }

    public function test_ac1_a_read_token_is_shown_once_then_listed_without_its_value(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->followingRedirects()
            ->post(route('api-tokens.store'), ['name' => 'My script', 'access' => 'read'])
            ->assertOk()
            ->assertSee('Copy it now, you will not see it again.')
            ->assertSee('data-feature="api-token-plain"', false);

        $token = PersonalAccessToken::sole();
        $this->assertSame(['read'], $token->abilities);
        $this->assertTrue($token->tokenable->is($user));

        preg_match('/id="api-token-plain" type="text" value="([^"]+)"/', $response->getContent(), $match);
        $this->assertNotEmpty($match[1] ?? null);
        [$id, $secret] = explode('|', html_entity_decode($match[1]), 2);
        $this->assertSame((string) $token->id, $id);
        $this->assertSame(hash('sha256', $secret), $token->token);

        // Next visit: listed by name, the value is gone for good.
        $this->get(route('api-tokens.index'))
            ->assertOk()
            ->assertSee('My script')
            ->assertSee('Read only')
            ->assertSee('Never')
            ->assertDontSee($secret)
            ->assertDontSee('data-feature="api-token-plain"', false);
    }

    public function test_a_write_token_can_also_read(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Phone app', 'access' => 'write'])
            ->assertRedirect(route('api-tokens.index'));

        $this->assertSame(['read', 'write'], PersonalAccessToken::sole()->abilities);
    }

    public function test_name_and_access_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'ab', 'access' => 'admin'])
            ->assertSessionHasErrors(['name', 'access']);
        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => str_repeat('a', 41), 'access' => 'read'])
            ->assertSessionHasErrors(['name']);

        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_a_member_can_have_at_most_five_tokens(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $number) {
            $user->createToken('Token '.$number, ['read']);
        }

        $this->actingAs($user)->post(route('api-tokens.store'), ['name' => 'Sixth', 'access' => 'read'])
            ->assertSessionHasErrors(['name' => 'You can have at most 5 API tokens. Revoke one first.']);

        $this->assertSame(5, $user->tokens()->count());
    }

    public function test_us4_revoking_a_token_stops_it_at_once(): void
    {
        $user = User::factory()->create();
        $newToken = $user->createToken('Laptop', ['read']);

        $this->actingAs($user)->delete(route('api-tokens.destroy', $newToken->accessToken->id))
            ->assertRedirect(route('api-tokens.index'))
            ->assertSessionHas('status', 'Token revoked. Apps using it stop working at once.');

        $this->assertSame(0, PersonalAccessToken::count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $this->bearer($newToken->plainTextToken))->assertUnauthorized();
    }

    public function test_br1_another_members_token_cannot_be_revoked(): void
    {
        $theirs = User::factory()->create()->createToken('Theirs', ['read'])->accessToken;

        $this->actingAs(User::factory()->create())
            ->delete(route('api-tokens.destroy', $theirs->id))
            ->assertNotFound();

        $this->assertModelExists($theirs);
    }

    public function test_the_token_page_is_rate_limited(): void
    {
        $user = User::factory()->create();

        for ($visit = 1; $visit <= 10; $visit++) {
            $this->actingAs($user)->get(route('api-tokens.index'))->assertOk();
        }

        $this->actingAs($user)->get(route('api-tokens.index'))->assertStatus(429);
    }
}
