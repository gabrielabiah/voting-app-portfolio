<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenLookupTest extends TestCase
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

    public function test_admin_and_ec_can_open_token_lookup_page(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.lookup'))
            ->assertOk()
            ->assertSee('Check token', false)
            ->assertSee('Check status', false);

        $this->actingAs($this->ecUser())
            ->get(route('ec.tokens.lookup'))
            ->assertOk()
            ->assertSee('Check token', false);
    }

    public function test_lookup_reports_when_token_is_not_found(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.lookup'), ['token_number' => '4040'])
            ->assertOk()
            ->assertSee('Token not found.', false);
    }

    public function test_lookup_shows_status_for_unverified_token_with_verify_action(): void
    {
        Voter::create(['ref_number' => '1111', 'name' => '']);

        $this->actingAs($this->ecUser())
            ->post(route('ec.tokens.lookup'), ['token_number' => '1111'])
            ->assertOk()
            ->assertSee('Token status', false)
            ->assertSee('1111', false)
            ->assertSee('Verified', false)
            ->assertSee('Voted', false)
            ->assertSee('Verify token', false);
    }

    public function test_lookup_shows_verified_token_without_verify_action(): void
    {
        Voter::create([
            'ref_number' => '2222',
            'name' => '',
            'activated' => true,
            'activation_code' => '2222',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.lookup'), ['token_number' => '2222'])
            ->assertOk()
            ->assertSee('verified and ready for voting', false)
            ->assertDontSee('Verify token', false);
    }

    public function test_lookup_shows_voted_token_without_any_action(): void
    {
        Voter::create([
            'ref_number' => '3333',
            'name' => '',
            'activated' => true,
            'activation_code' => '3333',
            'has_voted' => true,
        ]);

        $this->actingAs($this->ecUser())
            ->post(route('ec.tokens.lookup'), ['token_number' => '3333'])
            ->assertOk()
            ->assertSee('No further action can be taken.', false)
            ->assertDontSee('Verify token', false);
    }

    public function test_verify_from_lookup_returns_to_lookup_with_updated_status(): void
    {
        Voter::create(['ref_number' => '4444', 'name' => '']);

        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.tokens.verify'), [
                'token_number' => '4444',
                'return_to' => 'lookup',
            ])
            ->assertRedirect(route('admin.tokens.lookup', ['token_number' => '4444']))
            ->assertSessionHas('status');

        $this->assertTrue(Voter::where('ref_number', '4444')->value('activated'));

        $this->actingAs($admin)
            ->get(route('admin.tokens.lookup', ['token_number' => '4444']))
            ->assertOk()
            ->assertSee('verified and ready for voting', false)
            ->assertDontSee('Verify token', false);
    }

    public function test_verify_from_lookup_rejects_voted_token(): void
    {
        Voter::create([
            'ref_number' => '5555',
            'name' => '',
            'activated' => true,
            'activation_code' => '5555',
            'has_voted' => true,
        ]);

        $this->actingAs($this->ecUser())
            ->post(route('ec.tokens.verify'), [
                'token_number' => '5555',
                'return_to' => 'lookup',
            ])
            ->assertRedirect(route('ec.tokens.lookup', ['token_number' => '5555']))
            ->assertSessionHasErrors('token_number');
    }
}
