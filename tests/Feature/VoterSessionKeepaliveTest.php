<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoterSessionKeepaliveTest extends TestCase
{
    use RefreshDatabase;

    public function test_keepalive_endpoint_returns_csrf_token(): void
    {
        $this->getJson(route('vote.keepalive'))
            ->assertOk()
            ->assertJsonStructure(['csrf_token']);
    }

    public function test_voter_login_page_includes_keepalive_attributes(): void
    {
        $this->openVotingSession();

        $this->get(route('vote.login'))
            ->assertOk()
            ->assertSee('data-voter-keepalive="'.route('vote.keepalive').'"', false)
            ->assertSee('data-voter-keepalive-interval', false);
    }
}
