<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function manifest(): array
    {
        return json_decode(file_get_contents(public_path('manifest.webmanifest')), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_ac4_manifest_is_valid_json_with_the_required_fields(): void
    {
        $manifest = $this->manifest();

        $this->assertSame('MovieApplication', $manifest['name']);
        $this->assertSame('MovieApp', $manifest['short_name']);
        $this->assertSame('/movies', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#07080c', $manifest['background_color']);
        $this->assertSame('#07080c', $manifest['theme_color']);

        $icons = collect($manifest['icons']);
        $this->assertTrue($icons->contains(fn ($icon) => $icon['sizes'] === '192x192' && $icon['purpose'] === 'any'));
        $this->assertTrue($icons->contains(fn ($icon) => $icon['sizes'] === '512x512' && $icon['purpose'] === 'any'));
        $this->assertTrue($icons->contains(fn ($icon) => $icon['sizes'] === '512x512' && $icon['purpose'] === 'maskable'));
    }

    public function test_every_icon_exists_with_the_declared_size(): void
    {
        foreach ($this->manifest()['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);

            [$width, $height] = getimagesize($path);
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }

        $this->assertFileExists(public_path('images/icons/apple-touch-icon.png'));
    }

    public function test_head_links_the_manifest_and_registers_the_service_worker(): void
    {
        // Guest pages too (login is the first page a phone sees).
        $this->get(route('login'))->assertSee('rel="manifest"', false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('rel="apple-touch-icon"', false)
            ->assertSee("navigator.serviceWorker.register('/sw.js'", false);
    }

    public function test_ac2_offline_page_is_public_and_holds_no_session_data(): void
    {
        $this->get(route('offline'))
            ->assertOk()
            ->assertSee('You are offline')
            ->assertSee('Check your connection and try again.')
            ->assertSee('Retry')
            ->assertDontSee('csrf-token', false);

        // Same page for a signed-in member: nothing personal ends up in the cached copy.
        $user = User::factory()->create(['name' => 'Private Person']);
        $this->actingAs($user)
            ->get(route('offline'))
            ->assertOk()
            ->assertDontSee('Private Person')
            ->assertDontSee('csrf-token', false);
    }

    public function test_ac3_service_worker_only_caches_static_files(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        $this->assertLessThan(3 * 1024, strlen($worker));
        $this->assertStringContainsString("const CACHE = 'movieapp-static-v2';", $worker);

        // Pre-cache: the offline page, CSS and icons only.
        preg_match("/const PRECACHE = \[(.*?)\];/", $worker, $match);
        $this->assertSame(
            ['/offline', '/css/app.css', '/images/icons/icon-192.png', '/images/icons/icon-512.png'],
            array_map(fn ($item) => trim($item, " '"), explode(',', $match[1])),
        );

        // Non-GET requests and pages are never cached; pages fall back to the offline page.
        $this->assertStringContainsString("if (request.method !== 'GET')", $worker);
        $this->assertStringContainsString("fetch(request).catch(() => caches.match('/offline'))", $worker);
        $this->assertStringContainsString('/^\/(css|images|fonts)\//', $worker);
        $this->assertStringNotContainsString('themoviedb', $worker);

        // Old caches are deleted on activate.
        $this->assertStringContainsString('caches.delete(key)', $worker);
    }
}
