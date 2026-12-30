<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminVotedListTest extends TestCase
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

    public function test_voted_list_requires_admin_authentication(): void
    {
        $this->get(route('admin.voted-list'))->assertRedirect(route('login'));
        $this->getJson(route('admin.voted-list.feed'))->assertUnauthorized();
    }

    public function test_voted_list_shows_token_activation_code_device_and_time(): void
    {
        Voter::create([
            'ref_number' => 'VOTED1',
            'name' => '',
            'has_voted' => true,
            'activation_code' => '042817',
            'voted_at' => now(),
            'voted_device' => 'Windows · Chrome',
        ]);

        Voter::create(['ref_number' => 'OPEN1', 'name' => '']);

        $this->actingAs($this->adminUser())
            ->get(route('admin.voted-list'))
            ->assertOk()
            ->assertSee('Tokens used to vote', false)
            ->assertSee('VOTED1', false)
            ->assertSee('042817', false)
            ->assertSee('Windows · Chrome', false)
            ->assertDontSee('OPEN1', false);
    }

    public function test_voted_list_feed_returns_json_rows(): void
    {
        Voter::create([
            'ref_number' => 'VOTED2',
            'name' => '',
            'has_voted' => true,
            'activation_code' => '991122',
            'voted_at' => now(),
            'voted_device' => 'Android · Chrome',
        ]);

        $this->actingAs($this->adminUser())
            ->getJson(route('admin.voted-list.feed'))
            ->assertOk()
            ->assertJsonPath('rows.0.ref_number', 'VOTED2')
            ->assertJsonPath('rows.0.activation_code', '991122')
            ->assertJsonPath('rows.0.voted_device', 'Android · Chrome');
    }
}
