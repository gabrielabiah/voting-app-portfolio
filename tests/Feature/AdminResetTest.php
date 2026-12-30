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

class AdminResetTest extends TestCase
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

    private function seedElectionData(): void
    {
        $position = Position::create(['name' => 'Chairperson']);
        $candidate = Candidate::create([
            'name' => 'Demo Record 05',
            'position_id' => $position->id,
            'picture' => 'photo.jpg',
            'ballot_position' => 1,
        ]);
        $voter = Voter::create([
            'ref_number' => 'REF-001',
            'name' => 'Demo Record 06',
            'activated' => true,
            'has_voted' => true,
            'activation_code' => '123456',
            'voted_at' => now(),
        ]);
        Vote::create([
            'voter_id' => $voter->id,
            'candidate_id' => $candidate->id,
            'position_id' => $position->id,
        ]);
    }

    public function test_reset_route_redirects_to_settings_page(): void
    {
        $this->get(route('admin.reset.index'))->assertRedirect(route('login'));

        $this->actingAs($this->adminUser())
            ->get(route('admin.reset.index'))
            ->assertRedirect(route('admin.configuration.index'));
    }

    public function test_reset_rejects_incorrect_admin_password(): void
    {
        $this->seedElectionData();
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.reset.store'), [
                'reset_type' => 'votes',
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('votes', 1);
        $this->assertDatabaseHas('voters', [
            'ref_number' => 'REF-001',
            'activation_code' => '123456',
            'has_voted' => 1,
        ]);
    }

    public function test_reset_clears_votes_and_verification_but_keeps_pin(): void
    {
        $this->seedElectionData();
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.reset.store'), [
                'reset_type' => 'votes',
                'password' => 'portfolio-test-only-01-not-a-live-credential',
            ])
            ->assertRedirect(route('admin.configuration.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('votes', 0);
        $this->assertDatabaseCount('positions', 1);
        $this->assertDatabaseCount('candidates', 1);
        $this->assertDatabaseCount('voters', 1);
        $this->assertDatabaseHas('voters', [
            'ref_number' => 'REF-001',
            'name' => 'Demo Record 06',
            'activated' => 0,
            'has_voted' => 0,
            'activation_code' => '123456',
            'voted_at' => null,
            'voted_device' => null,
        ]);
    }

    public function test_reset_clears_all_election_data(): void
    {
        $this->seedElectionData();
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.reset.store'), [
                'reset_type' => 'full',
                'password' => 'portfolio-test-only-01-not-a-live-credential',
            ])
            ->assertRedirect(route('admin.configuration.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('votes', 0);
        $this->assertDatabaseCount('positions', 0);
        $this->assertDatabaseCount('candidates', 0);
        $this->assertDatabaseCount('voters', 0);
        $this->assertDatabaseCount('users', 1);
    }
}
