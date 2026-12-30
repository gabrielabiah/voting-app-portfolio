<?php

namespace Tests\Feature;

use App\Models\ElectionSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminConfigurationTest extends TestCase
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

    public function test_configuration_page_requires_admin_authentication(): void
    {
        $this->get(route('admin.configuration.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_update_election_configuration(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.configuration.store'), [
                'min_selections' => 2,
                'max_selections' => 3,
                'qualifying_seats' => 2,
                'candidates_per_screen' => 5,
                'candidate_name_font_size' => 1.5,
            ])
            ->assertRedirect(route('admin.configuration.index').'#ballot')
            ->assertSessionHas('status');

        $settings = ElectionSetting::current();

        $this->assertSame(2, $settings->min_selections);
        $this->assertSame(3, $settings->max_selections);
        $this->assertSame(2, $settings->qualifying_seats);
        $this->assertSame(5, $settings->candidates_per_screen);
        $this->assertSame(1.5, $settings->candidate_name_font_size);
    }

    public function test_settings_page_shows_ballot_theme_and_sidebar_sections(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.configuration.index'))
            ->assertOk()
            ->assertSee('Ballot configuration', false)
            ->assertSee('Voting session', false)
            ->assertSee('Token generation', false)
            ->assertSee('System theme', false)
            ->assertSee('A-BALLOT', false)
            ->assertSee('Church Blue', false)
            ->assertSee('href="#tokens"', false)
            ->assertSee('href="#theme"', false);
    }

    public function test_admin_can_update_token_and_pin_lengths(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.tokens'), [
                'token_length' => 8,
                'pin_length' => 5,
                'token_card_pdf_columns' => 4,
                'token_card_pdf_rows' => 5,
            ])
            ->assertRedirect(route('admin.configuration.index').'#tokens')
            ->assertSessionHas('status');

        $settings = ElectionSetting::current();

        $this->assertSame(8, $settings->token_length);
        $this->assertSame(5, $settings->pin_length);
        $this->assertSame(4, $settings->token_card_pdf_columns);
        $this->assertSame(5, $settings->token_card_pdf_rows);
    }

    public function test_settings_page_shows_pdf_card_export_fields(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.configuration.index'))
            ->assertOk()
            ->assertSee('PDF card export', false)
            ->assertSee('Columns per page', false)
            ->assertSee('Rows per page', false)
            ->assertDontSee('Page margin (mm)', false);
    }

    public function test_admin_can_update_system_theme(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.theme'), [
                'theme' => 'aballot',
            ])
            ->assertRedirect(route('admin.configuration.index').'#theme')
            ->assertSessionHas('status');

        $this->assertSame('aballot', ElectionSetting::current()->theme);
    }

    public function test_theme_applies_to_admin_layout(): void
    {
        ElectionSetting::current()->update(['theme' => 'aballot']);

        $this->actingAs($this->adminUser())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-theme="aballot"', false);
    }

    public function test_settings_page_includes_reset_section(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.configuration.index'))
            ->assertOk()
            ->assertSee('Settings')
            ->assertSee('Reset election data')
            ->assertSee('Confirm reset')
            ->assertDontSee('href="'.route('admin.reset.index').'"', false);
    }

    public function test_configuration_rejects_max_below_min(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.configuration.store'), [
                'min_selections' => 4,
                'max_selections' => 2,
                'qualifying_seats' => 2,
                'candidates_per_screen' => 5,
                'candidate_name_font_size' => 1.25,
            ])
            ->assertSessionHasErrors('max_selections');
    }

    public function test_qualifying_seats_cannot_exceed_candidates_on_a_position(): void
    {
        $position = \App\Models\Position::create(['name' => 'Elder']);
        \App\Models\Candidate::create(['name' => 'One', 'position_id' => $position->id]);
        \App\Models\Candidate::create(['name' => 'Two', 'position_id' => $position->id]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.configuration.store'), [
                'min_selections' => 1,
                'max_selections' => 2,
                'qualifying_seats' => 3,
                'candidates_per_screen' => 5,
                'candidate_name_font_size' => 1.25,
            ])
            ->assertSessionHasErrors('qualifying_seats');
    }

    public function test_results_mark_qualifying_divider_after_configured_seats(): void
    {
        ElectionSetting::current()->update(['qualifying_seats' => 1]);

        $position = \App\Models\Position::create(['name' => 'Presbyter']);
        \App\Models\Candidate::create(['name' => 'First', 'position_id' => $position->id]);
        \App\Models\Candidate::create(['name' => 'Second', 'position_id' => $position->id]);

        $results = app(\App\Services\ElectionResultsService::class)->build();
        $candidates = $results['positions'][0]['candidates'];

        $this->assertFalse($candidates[0]['is_qualifying_divider']);
        $this->assertTrue($candidates[1]['is_qualifying_divider']);
    }
}
