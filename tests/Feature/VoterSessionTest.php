<?php

namespace Tests\Feature;

use App\Models\Voter;
use App\Services\VoterSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoterSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->openVotingSession();
    }

    private function verifiedVoter(): Voter
    {
        return Voter::create([
            'ref_number' => '2001',
            'name' => '',
            'activated' => true,
            'activation_code' => '654321',
        ]);
    }

    public function test_second_login_is_blocked_while_token_is_active_elsewhere(): void
    {
        config(['session.driver' => 'database']);

        $voter = $this->verifiedVoter();

        DB::table('sessions')->insert([
            'id' => 'active-voter-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);

        $voter->update(['voting_session_id' => 'active-voter-session']);

        $this->from(route('vote.login'))
            ->post(route('vote.login'), [
                'ref_number' => '2001',
                'pin' => '654321',
            ])
            ->assertRedirect(route('vote.login'))
            ->assertSessionHasErrors('auth');
    }

    public function test_portal_redirects_to_login_with_already_voted_error_when_token_has_voted(): void
    {
        $voter = $this->verifiedVoter();
        $voter->update([
            'has_voted' => true,
            'voted_at' => now(),
            'voting_session_id' => null,
        ]);

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->get(route('vote.portal'))
            ->assertRedirect(route('vote.login'))
            ->assertSessionHas('already_voted', true);
    }

    public function test_already_completed_route_shows_error_on_login_page(): void
    {
        $response = $this->get(route('vote.already-completed'));
        $response
            ->assertRedirect(route('vote.login'))
            ->assertSessionHas('already_voted', true);

        $this->get(route('vote.login'))
            ->assertOk()
            ->assertSee('Vote already submitted', false)
            ->assertSee('This token has already been used to vote', false);
    }

    public function test_logout_releases_voting_session_lock(): void
    {
        $voter = $this->verifiedVoter();

        $this->post(route('vote.login'), [
            'ref_number' => '2001',
            'pin' => '654321',
        ])->assertRedirect(route('vote.portal'));

        $voter->refresh();
        $this->assertNotNull($voter->voting_session_id);

        $this->post(route('vote.logout'))
            ->assertRedirect(route('vote.login'));

        $voter->refresh();
        $this->assertNull($voter->voting_session_id);
    }

    public function test_login_with_already_voted_token_shows_error_on_login_page(): void
    {
        $voter = $this->verifiedVoter();
        $voter->update([
            'has_voted' => true,
            'voted_at' => now(),
        ]);

        $response = $this->from(route('vote.login'))
            ->post(route('vote.login'), [
                'ref_number' => '2001',
                'pin' => '654321',
            ]);
        $response
            ->assertRedirect(route('vote.login'))
            ->assertSessionHas('already_voted', true);

        $this->get(route('vote.login'))
            ->assertOk()
            ->assertSee('Vote already submitted', false)
            ->assertSee('This token has already been used to vote', false);
    }

    public function test_stale_tab_after_vote_shows_already_voted_error_on_login_page(): void
    {
        $this->withSession([
            VoterSessionService::BALLOT_COMPLETED_KEY => true,
        ])
            ->get(route('vote.portal'))
            ->assertRedirect(route('vote.login'))
            ->assertSessionHas('already_voted', true);
    }

    public function test_new_login_allowed_after_previous_session_expired(): void
    {
        config(['session.driver' => 'database']);

        $voter = $this->verifiedVoter();
        $voter->update(['voting_session_id' => 'expired-session']);

        $this->post(route('vote.login'), [
            'ref_number' => '2001',
            'pin' => '654321',
        ])
            ->assertRedirect(route('vote.portal'));

        $voter->refresh();
        $this->assertNotSame('expired-session', $voter->voting_session_id);
        $this->assertNotNull($voter->voting_session_id);
    }
}
