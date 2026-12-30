<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LiveTableFeedTest extends TestCase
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

    public function test_admin_token_feed_returns_json_tokens(): void
    {
        Voter::create([
            'ref_number' => 'LIVE1',
            'name' => '',
            'activated' => true,
            'activation_code' => '445566',
        ]);

        $this->actingAs($this->adminUser())
            ->getJson(route('admin.tokens.feed'))
            ->assertOk()
            ->assertJsonPath('tokens.0.ref_number', 'LIVE1')
            ->assertJsonPath('tokens.0.activation_code', '445566');
    }

    public function test_ec_token_feed_returns_json_tokens(): void
    {
        $token = Voter::create([
            'ref_number' => 'EC1',
            'name' => '',
            'activated' => false,
        ]);

        $this->actingAs($this->ecUser())
            ->getJson(route('ec.tokens.feed'))
            ->assertOk()
            ->assertJsonPath('tokens.0.ref_number', 'EC1')
            ->assertJsonPath('tokens.0.pin', $token->activation_code);
    }

    public function test_ec_votes_feed_returns_only_voted_tokens(): void
    {
        Voter::create([
            'ref_number' => 'CAST1',
            'name' => '',
            'has_voted' => true,
            'voted_at' => now(),
            'voted_device' => 'Windows · Chrome',
        ]);

        Voter::create(['ref_number' => 'OPEN1', 'name' => '']);

        $this->actingAs($this->ecUser())
            ->getJson(route('ec.voted-lists.feed'))
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.ref_number', 'CAST1')
            ->assertJsonPath('rows.0.voted_device', 'Windows · Chrome');
    }

    public function test_live_feeds_require_authentication(): void
    {
        $this->getJson(route('admin.tokens.feed'))->assertUnauthorized();
        $this->getJson(route('ec.tokens.feed'))->assertUnauthorized();
        $this->getJson(route('ec.voted-lists.feed'))->assertUnauthorized();
    }
}
