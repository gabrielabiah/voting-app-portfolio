<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\ElectionSetting;
use App\Models\Position;
use App\Models\User;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LiveResultsFeedTest extends TestCase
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

    public function test_ec_results_feed_returns_dashboard_data(): void
    {
        $position = Position::create(['name' => 'President']);
        $candidate = Candidate::create([
            'name' => 'Demo Record 04',
            'position_id' => $position->id,
        ]);

        $voter = Voter::create([
            'ref_number' => 'V1',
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

        $this->actingAs($this->ecUser())
            ->getJson(route('ec.results.feed'))
            ->assertOk()
            ->assertJsonPath('stats.total_voters', 1)
            ->assertJsonPath('stats.verified_voters', 1)
            ->assertJsonPath('stats.votes_cast', 1)
            ->assertJsonPath('positions.0.name', 'President')
            ->assertJsonPath('positions.0.candidates.0.name', 'Demo Record 04')
            ->assertJsonPath('positions.0.candidates.0.vote_count', 1)
            ->assertJsonPath('positions.0.candidates.0.percentage', 100)
            ->assertJsonPath('positions.0.candidates.0.votes_label', '1 vote (100.0% of voters)')
            ->assertJsonPath('recentVotes.0.ref_number', 'V1')
            ->assertJsonStructure([
                'recentVotes' => [
                    ['ref_number', 'voted_at', 'voted_at_iso'],
                ],
            ]);
        $this->assertMatchesRegularExpression(
            '/^[A-Z][a-z]+ \d{1,2}, \d{4}, \d{1,2}:\d{2} (am|pm)$/',
            $this->app->make(\App\Services\ElectionResultsService::class)->build()['recentVotes'][0]['voted_at']
        );
    }

    public function test_admin_results_page_shows_dashboard_layout(): void
    {
        $position = Position::create(['name' => 'Session']);
        Candidate::create([
            'name' => 'Demo Record 08',
            'position_id' => $position->id,
        ]);

        $this->actingAs($this->adminUser())
            ->get(route('admin.results'))
            ->assertOk()
            ->assertSee('Candidates Results')
            ->assertSee('Recent Votes')
            ->assertSee('Total Voters')
            ->assertSee('results-dashboard')
            ->assertSee('data-live-results-feed')
            ->assertSee('Enter fullscreen');
    }

    public function test_results_feeds_require_authentication(): void
    {
        $this->getJson(route('admin.results.feed'))->assertUnauthorized();
        $this->getJson(route('ec.results.feed'))->assertUnauthorized();
    }

    public function test_results_calculate_voter_support_from_voters_who_voted(): void
    {
        ElectionSetting::current()->update(['min_selections' => 1, 'max_selections' => 3]);

        $position = Position::create(['name' => 'Presbyter']);
        $eric = Candidate::create(['name' => 'Demo Record 03', 'position_id' => $position->id]);
        $jones = Candidate::create(['name' => 'Demo Record 07', 'position_id' => $position->id]);

        $voters = collect(['V1', 'V2', 'V3'])->map(function (string $ref) {
            return Voter::create([
                'ref_number' => $ref,
                'name' => '',
                'activated' => true,
                'has_voted' => true,
                'voted_at' => now(),
            ]);
        });

        Vote::create([
            'voter_id' => $voters[0]->id,
            'candidate_id' => $eric->id,
            'position_id' => $position->id,
        ]);
        Vote::create([
            'voter_id' => $voters[1]->id,
            'candidate_id' => $eric->id,
            'position_id' => $position->id,
        ]);
        Vote::create([
            'voter_id' => $voters[1]->id,
            'candidate_id' => $jones->id,
            'position_id' => $position->id,
        ]);
        Vote::create([
            'voter_id' => $voters[2]->id,
            'candidate_id' => $jones->id,
            'position_id' => $position->id,
        ]);

        $results = $this->app->make(\App\Services\ElectionResultsService::class)->build();
        $candidates = collect($results['positions'][0]['candidates'])->keyBy('name');

        $this->assertSame(3, $results['stats']['votes_cast']);
        $this->assertSame(4, $results['stats']['total_vote_rows']);
        $this->assertSame(66.7, $candidates['Demo Record 03']['percentage']);
        $this->assertSame('2 votes (66.7% of voters)', $candidates['Demo Record 03']['votes_label']);
        $this->assertSame(66.7, $candidates['Demo Record 07']['percentage']);
        $this->assertSame('2 votes (66.7% of voters)', $candidates['Demo Record 07']['votes_label']);
    }
}
