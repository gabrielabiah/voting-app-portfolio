<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->openVotingSession();

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('eVote', false);
        $response->assertSee('Token number', false);
        $response->assertSee('Continue to ballot', false);
        $response->assertDontSee('Staff login', false);
    }
}
