<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\ElectionSetting;
use App\Models\Position;
use App\Models\Vote;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VotingMultiSelectTest extends TestCase
{
    use RefreshDatabase;

    private function ballotSetup(): array
    {
        ElectionSetting::current()->update([
            'min_selections' => 1,
            'max_selections' => 3,
            'candidates_per_screen' => 5,
            'candidate_name_font_size' => 1.75,
            'voting_status' => ElectionSetting::VOTING_ACTIVE,
        ]);

        $position = Position::create(['name' => 'Leadership']);
        $candidates = collect(range(1, 5))->map(function (int $number) use ($position) {
            return Candidate::create([
                'name' => 'Demo Record 09'.$number,
                'position_id' => $position->id,
                'picture' => 'photo'.$number.'.jpg',
                'ballot_position' => $number,
            ]);
        });

        $voter = Voter::create([
            'ref_number' => 'REF-100',
            'name' => 'Demo Record 11',
            'activated' => true,
            'activation_code' => '654321',
        ]);

        return compact('position', 'candidates', 'voter');
    }

    public function test_voter_can_submit_multiple_selections_within_limits(): void
    {
        ['position' => $position, 'candidates' => $candidates, 'voter' => $voter] = $this->ballotSetup();

        $selected = $candidates->take(3)->pluck('id')->all();

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->post(route('vote.portal.store'), [
                'candidates' => $selected,
            ])
            ->assertRedirect(route('vote.portal'));

        $this->assertDatabaseCount('votes', 3);
        foreach ($selected as $candidateId) {
            $this->assertDatabaseHas('votes', [
                'voter_id' => $voter->id,
                'candidate_id' => $candidateId,
                'position_id' => $position->id,
            ]);
        }
    }

    public function test_voter_cannot_submit_more_than_maximum_selections(): void
    {
        ['candidates' => $candidates, 'voter' => $voter] = $this->ballotSetup();

        $selected = $candidates->pluck('id')->all();

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->post(route('vote.portal.store'), [
                'candidates' => $selected,
            ])
            ->assertSessionHasErrors('candidates');

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_voter_cannot_submit_fewer_than_minimum_selections(): void
    {
        ['candidates' => $candidates, 'voter' => $voter] = $this->ballotSetup();

        ElectionSetting::current()->update([
            'min_selections' => 2,
            'max_selections' => 3,
            'candidates_per_screen' => 5,
        ]);

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->post(route('vote.portal.store'), [
                'candidates' => [$candidates->first()->id],
            ])
            ->assertSessionHasErrors('candidates');

        $this->assertDatabaseCount('votes', 0);
    }

    public function test_ballot_screen_shows_multi_select_instructions(): void
    {
        ['voter' => $voter] = $this->ballotSetup();

        $this->withSession([
            'voter_id' => $voter->id,
            'current_position_index' => 0,
        ])
            ->get(route('vote.portal'))
            ->assertOk()
            ->assertSee('Candidates', false)
            ->assertSee('name="candidates[]"', false)
            ->assertSee('--ballot-name-size: 1.75rem', false);
    }
}
