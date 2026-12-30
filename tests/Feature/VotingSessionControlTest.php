<?php

namespace Tests\Feature;

use App\Models\ElectionSetting;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VotingSessionControlTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        return User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'role' => 'admin',
            'email' => null,
            'password' => Hash::make('portfolio-test-only-01-not-a-live-credential'),
        ]);
    }

    public function test_voter_login_hidden_when_session_not_started(): void
    {
        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_INACTIVE]);

        $this->get(route('vote.login'))
            ->assertOk()
            ->assertSee('Voting is not active at the moment', false)
            ->assertDontSee('Token number', false)
            ->assertDontSee('Continue to ballot', false);
    }

    public function test_voter_login_hidden_when_session_closed(): void
    {
        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_CLOSED]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sorry, the voting session has been closed.', false)
            ->assertDontSee('Continue to ballot', false);
    }

    public function test_voter_login_shown_when_session_is_open(): void
    {
        $this->openVotingSession();

        $this->get(route('vote.login'))
            ->assertOk()
            ->assertSee('eVote', false)
            ->assertSee('Token number', false)
            ->assertSee('Continue to ballot', false);
    }

    public function test_login_post_blocked_when_session_is_closed(): void
    {
        Voter::create([
            'ref_number' => '1001',
            'name' => '',
            'activated' => true,
            'activation_code' => '123456',
        ]);

        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_CLOSED]);

        $this->post(route('vote.login'), [
            'ref_number' => '1001',
            'pin' => '123456',
        ])
            ->assertOk()
            ->assertSee('Sorry, the voting session has been closed.', false);
    }

    public function test_admin_can_open_voting_session(): void
    {
        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_INACTIVE]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.voting-session'), ['action' => 'open'])
            ->assertRedirect(route('admin.configuration.index').'#voting-session')
            ->assertSessionHas('status');

        $this->assertSame(ElectionSetting::VOTING_ACTIVE, ElectionSetting::current()->voting_status);
    }

    public function test_admin_can_close_voting_session(): void
    {
        $this->openVotingSession();

        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.voting-session'), ['action' => 'close'])
            ->assertRedirect(route('admin.configuration.index').'#voting-session')
            ->assertSessionHas('status');

        $this->assertSame(ElectionSetting::VOTING_CLOSED, ElectionSetting::current()->voting_status);
    }

    public function test_admin_can_reopen_closed_voting_session(): void
    {
        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_CLOSED]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.voting-session'), ['action' => 'open'])
            ->assertRedirect(route('admin.configuration.index').'#voting-session');

        $this->assertSame(ElectionSetting::VOTING_ACTIVE, ElectionSetting::current()->voting_status);
    }

    public function test_ballot_access_blocked_when_session_closes(): void
    {
        $voter = Voter::create([
            'ref_number' => '1002',
            'name' => '',
            'activated' => true,
            'activation_code' => '654321',
        ]);

        $this->openVotingSession();

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->get(route('vote.portal'))
            ->assertOk();

        ElectionSetting::current()->update(['voting_status' => ElectionSetting::VOTING_CLOSED]);

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->get(route('vote.portal'))
            ->assertOk()
            ->assertSee('Sorry, the voting session has been closed.', false);
    }
}
