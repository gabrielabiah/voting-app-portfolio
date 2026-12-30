<?php

namespace Tests\Feature;

use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoterLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openVotingSession();
    }

    public function test_voter_cannot_login_when_token_not_verified(): void
    {
        $voter = Voter::create([
            'ref_number' => '1001',
            'name' => '',
            'activated' => false,
        ]);

        $this->post(route('vote.login'), [
            'ref_number' => '1001',
            'pin' => $voter->activation_code,
        ])
            ->assertSessionHasErrors('auth')
            ->assertRedirect('/');
    }

    public function test_voter_cannot_login_with_wrong_pin(): void
    {
        Voter::create([
            'ref_number' => '1002',
            'name' => '',
            'activated' => true,
            'activation_code' => '123456',
        ]);

        $this->post(route('vote.login'), [
            'ref_number' => '1002',
            'pin' => '999999',
        ])
            ->assertSessionHasErrors('auth')
            ->assertRedirect('/');
    }

    public function test_verified_voter_can_login_with_matching_pin(): void
    {
        Voter::create([
            'ref_number' => '1003',
            'name' => '',
            'activated' => true,
            'activation_code' => '654321',
        ]);

        $this->post(route('vote.login'), [
            'ref_number' => '1003',
            'pin' => '654321',
        ])
            ->assertRedirect(route('vote.portal'));
    }

    public function test_login_does_not_mark_voter_as_voted_when_no_positions_exist(): void
    {
        $voter = Voter::create([
            'ref_number' => '1004',
            'name' => '',
            'activated' => true,
            'activation_code' => '111111',
        ]);

        $this->post(route('vote.login'), [
            'ref_number' => '1004',
            'pin' => '111111',
        ])
            ->assertRedirect(route('vote.portal'));

        $this->get(route('vote.portal'))
            ->assertOk()
            ->assertSee('Ballot not ready', false)
            ->assertDontSee('Thank you', false);

        $voter->refresh();

        $this->assertFalse($voter->has_voted);
        $this->assertNull($voter->voted_at);
    }
}
