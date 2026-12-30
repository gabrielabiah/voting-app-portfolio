<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EcVotedListsTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_ec_tokens_page_shows_verify_form_and_token_table(): void
    {
        $token = Voter::create(['ref_number' => '5555', 'name' => '']);

        $this->actingAs($this->ecUser())
            ->get(route('ec.tokens.index'))
            ->assertOk()
            ->assertSee('Verify token', false)
            ->assertSee('All tokens', false)
            ->assertSee('5555', false)
            ->assertSee($token->activation_code, false)
            ->assertSee('data-table', false);
    }

    public function test_ec_votes_cast_list_shows_only_voted_tokens_with_device(): void
    {
        Voter::create([
            'ref_number' => 'VOTED1',
            'name' => '',
            'has_voted' => true,
            'voted_at' => now(),
            'voted_device' => 'iPhone · Safari',
        ]);

        Voter::create(['ref_number' => 'OPEN1', 'name' => '']);

        $this->actingAs($this->ecUser())
            ->get(route('ec.voted-lists'))
            ->assertOk()
            ->assertSee('List of votes cast', false)
            ->assertSee('VOTED1', false)
            ->assertSee('iPhone · Safari', false)
            ->assertDontSee('OPEN1', false);
    }
}
