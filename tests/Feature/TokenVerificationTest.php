<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TokenVerificationTest extends TestCase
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

    public function test_new_tokens_receive_pin_on_creation(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.store'), ['token_number' => '1234'])
            ->assertRedirect(route('admin.tokens.index'));

        $token = Voter::where('ref_number', '1234')->first();

        $this->assertFalse($token->activated);
        $this->assertNotNull($token->activation_code);
        $this->assertSame(4, strlen($token->activation_code));
        $this->assertNotSame('0', $token->activation_code[0]);
    }

    public function test_admin_verify_marks_token_ready_without_changing_pin(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.tokens.store'), ['token_number' => '1234']);

        $token = Voter::where('ref_number', '1234')->first();
        $originalPin = $token->activation_code;

        $this->actingAs($admin)
            ->post(route('admin.tokens.verify'), ['token_number' => '1234'])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $token->refresh();

        $this->assertTrue($token->activated);
        $this->assertSame($originalPin, $token->activation_code);
    }

    public function test_ec_can_verify_token_and_view_token_table(): void
    {
        $token = Voter::create(['ref_number' => '5678', 'name' => '']);
        $pin = $token->activation_code;

        $ec = $this->ecUser();

        $this->actingAs($ec)
            ->post(route('ec.tokens.verify'), ['token_number' => '5678'])
            ->assertRedirect(route('ec.tokens.index'))
            ->assertSessionHas('status');

        $this->assertTrue(Voter::where('ref_number', '5678')->value('activated'));

        $this->actingAs($ec)
            ->get(route('ec.tokens.index'))
            ->assertOk()
            ->assertSee('5678', false)
            ->assertSee($pin, false)
            ->assertSee('data-table', false);
    }

    public function test_verify_rejects_token_already_used_to_vote(): void
    {
        Voter::create([
            'ref_number' => '9999',
            'name' => '',
            'activated' => true,
            'activation_code' => '111111',
            'has_voted' => true,
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.verify'), ['token_number' => '9999'])
            ->assertSessionHasErrors('token_number');
    }

    public function test_regenerate_pin_issues_new_pin_for_unused_token(): void
    {
        $token = Voter::create([
            'ref_number' => '4321',
            'name' => '',
            'activated' => true,
            'activation_code' => '000001',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.reactivate', $token))
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $token->refresh();

        $this->assertNotSame('000001', $token->activation_code);
        $this->assertNotSame('0', $token->activation_code[0]);
    }

    public function test_verify_rejects_already_verified_token(): void
    {
        Voter::create([
            'ref_number' => '2222',
            'name' => '',
            'activated' => true,
            'activation_code' => '222222',
        ]);

        $this->actingAs($this->ecUser())
            ->post(route('ec.tokens.verify'), ['token_number' => '2222'])
            ->assertSessionHasErrors('token_number');
    }

    public function test_admin_can_bulk_verify_selected_tokens(): void
    {
        $unverified = collect(['B1', 'B2', 'B3'])->map(function (string $number) {
            return Voter::create(['ref_number' => $number, 'name' => '']);
        });

        $alreadyVerified = Voter::create([
            'ref_number' => 'B4',
            'name' => '',
            'activated' => true,
            'activation_code' => '9999',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-verify'), [
                'token_ids' => [
                    $unverified[0]->id,
                    $unverified[1]->id,
                    $alreadyVerified->id,
                ],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertTrue(Voter::where('ref_number', 'B1')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'B2')->value('activated'));
        $this->assertFalse(Voter::where('ref_number', 'B3')->value('activated'));
    }

    public function test_bulk_verify_reports_already_verified_tokens(): void
    {
        $verified = Voter::create([
            'ref_number' => 'BV1',
            'name' => '',
            'activated' => true,
            'activation_code' => '1111',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-verify'), [
                'token_ids' => [$verified->id],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('error', 'The selected token is already verified.');
    }

    public function test_bulk_verify_reports_already_used_tokens(): void
    {
        $voted = Voter::create([
            'ref_number' => 'BV2',
            'name' => '',
            'activated' => true,
            'activation_code' => '2222',
            'has_voted' => true,
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-verify'), [
                'token_ids' => [$voted->id],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('error', 'The selected token has already been used to vote.');
    }

    public function test_bulk_verify_success_message_lists_skip_reasons(): void
    {
        $unverified = Voter::create(['ref_number' => 'BV3', 'name' => '']);
        $verified = Voter::create([
            'ref_number' => 'BV4',
            'name' => '',
            'activated' => true,
            'activation_code' => '4444',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-verify'), [
                'token_ids' => [$unverified->id, $verified->id],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status', '1 token(s) verified. Skipped: 1 already verified.');
    }

    public function test_admin_can_verify_all_unverified_tokens(): void
    {
        collect(['A1', 'A2'])->each(fn (string $number) => Voter::create(['ref_number' => $number, 'name' => '']));
        Voter::create([
            'ref_number' => 'A3',
            'name' => '',
            'activated' => true,
            'activation_code' => '9999',
        ]);
        Voter::create([
            'ref_number' => 'A4',
            'name' => '',
            'activated' => true,
            'activation_code' => '8888',
            'has_voted' => true,
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.verify-all'))
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertTrue(Voter::where('ref_number', 'A1')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'A2')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'A3')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'A4')->value('activated'));
    }

    public function test_admin_can_unverify_all_verified_tokens_that_have_not_voted(): void
    {
        Voter::create(['ref_number' => 'U1', 'name' => '']);
        Voter::create([
            'ref_number' => 'U2',
            'name' => '',
            'activated' => true,
            'activation_code' => '2222',
        ]);
        Voter::create([
            'ref_number' => 'U3',
            'name' => '',
            'activated' => true,
            'activation_code' => '3333',
            'has_voted' => true,
            'voting_session_id' => 'active-session',
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.unverify-all'))
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertFalse(Voter::where('ref_number', 'U1')->value('activated'));
        $this->assertFalse(Voter::where('ref_number', 'U2')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'U3')->value('activated'));
        $this->assertSame('active-session', Voter::where('ref_number', 'U3')->value('voting_session_id'));
    }

    public function test_admin_can_bulk_unverify_selected_tokens(): void
    {
        $unverified = Voter::create(['ref_number' => 'BU1', 'name' => '']);
        $verified = Voter::create([
            'ref_number' => 'BU2',
            'name' => '',
            'activated' => true,
            'activation_code' => '4444',
        ]);
        $voted = Voter::create([
            'ref_number' => 'BU3',
            'name' => '',
            'activated' => true,
            'activation_code' => '5555',
            'has_voted' => true,
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-unverify'), [
                'token_ids' => [$unverified->id, $verified->id, $voted->id],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertFalse(Voter::where('ref_number', 'BU1')->value('activated'));
        $this->assertFalse(Voter::where('ref_number', 'BU2')->value('activated'));
        $this->assertTrue(Voter::where('ref_number', 'BU3')->value('activated'));
    }

    public function test_unverify_all_reports_when_no_verified_tokens_remain(): void
    {
        Voter::create(['ref_number' => 'UV1', 'name' => '']);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.unverify-all'))
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('error');
    }
}
