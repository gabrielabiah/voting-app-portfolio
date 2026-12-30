<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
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

    private function ecUser(): User
    {
        return User::create([
            'name' => 'Demo Record 02',
            'username' => 'ec',
            'role' => 'ec',
            'email' => null,
            'password' => Hash::make('portfolio-test-only-02-not-a-live-credential'),
        ]);
    }

    public function test_ec_dashboard_shows_metrics_instead_of_duplicate_links(): void
    {
        $this->actingAs($this->ecUser())
            ->get(route('ec.dashboard'))
            ->assertOk()
            ->assertSee('Token status')
            ->assertSee('Participation')
            ->assertSee('Voting activity')
            ->assertSee('Leading candidates')
            ->assertDontSee('link-list');
    }

    public function test_admin_dashboard_shows_position_vote_chart(): void
    {
        $position = Position::create(['name' => 'President']);
        $candidate = Candidate::create([
            'name' => 'Demo Record 04',
            'position_id' => $position->id,
        ]);
        $voter = Voter::create([
            'ref_number' => 'TOKEN1',
            'name' => '',
            'activated' => true,
            'has_voted' => true,
            'voted_at' => now(),
        ]);

        Vote::create([
            'voter_id' => $voter->id,
            'candidate_id' => $candidate->id,
            'position_id' => $position->id,
        ]);

        $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Votes by position')
            ->assertSee('Demo Record 04');
    }
}
