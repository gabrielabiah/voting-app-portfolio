<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPositionTest extends TestCase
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

    public function test_admin_can_add_and_edit_position(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.positions.store'), ['name' => 'Session'])
            ->assertRedirect(route('admin.positions.index'));

        $position = Position::first();
        $this->assertSame('Session', $position->name);

        $this->actingAs($admin)
            ->post(route('admin.positions.store'), [
                'position_id' => $position->id,
                'name' => 'Leadership',
            ])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertSame('Leadership', $position->fresh()->name);
    }

    public function test_admin_can_delete_unused_position(): void
    {
        $position = Position::create(['name' => 'Session']);

        $this->actingAs($this->adminUser())
            ->delete(route('admin.positions.destroy', $position))
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }

    public function test_admin_cannot_delete_position_with_candidates(): void
    {
        $position = Position::create(['name' => 'Session']);
        Candidate::create([
            'name' => 'Demo Record 10',
            'position_id' => $position->id,
        ]);

        $this->actingAs($this->adminUser())
            ->from(route('admin.positions.index'))
            ->delete(route('admin.positions.destroy', $position))
            ->assertRedirect(route('admin.positions.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }

    public function test_positions_page_uses_split_layout_with_actions(): void
    {
        Position::create(['name' => 'Session']);

        $this->actingAs($this->adminUser())
            ->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Add position')
            ->assertSee('All positions')
            ->assertSee('Edit')
            ->assertSee('Delete');
    }
}
