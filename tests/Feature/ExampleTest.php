<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /** The landing page (S4-17) answers for a guest even with TMDB unreachable. */
    public function test_the_application_returns_a_successful_response(): void
    {
        Http::fake();

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
