<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCandidateTest extends TestCase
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

    public function test_admin_cannot_add_candidate_without_picture(): void
    {
        $position = Position::create(['name' => 'Chairperson']);

        $this->actingAs($this->adminUser())
            ->from(route('admin.candidates.index'))
            ->post(route('admin.candidates.store'), [
                'position_id' => $position->id,
                'candidate_name' => 'Demo Record 01',
                'ballot_position' => 2,
            ])
            ->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHasErrors('picture');

        $this->assertDatabaseCount('candidates', 0);
    }

    public function test_admin_can_add_candidate_with_picture(): void
    {
        Storage::fake('public');
        $position = Position::create(['name' => 'Chairperson']);

        $this->actingAs($this->adminUser())
            ->post(route('admin.candidates.store'), [
                'position_id' => $position->id,
                'candidate_name' => 'Demo Record 01',
                'ballot_position' => 2,
                'picture' => UploadedFile::fake()->image('candidate.jpg'),
            ])
            ->assertRedirect(route('admin.candidates.index'))
            ->assertSessionHasNoErrors();

        $candidate = Candidate::first();
        $this->assertSame('Demo Record 01', $candidate->name);
        $this->assertNotSame('', $candidate->picture);
        Storage::disk('public')->assertExists('uploads/'.$candidate->picture);
    }
}
