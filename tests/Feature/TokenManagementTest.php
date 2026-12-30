<?php

namespace Tests\Feature;

use App\Models\ElectionSetting;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TokenManagementTest extends TestCase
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

    public function test_admin_can_bulk_import_tokens(): void
    {
        Voter::create(['ref_number' => '1001', 'name' => '']);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.import'), [
                'token_list' => "1001\n1002, 1003\n1004",
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('voters', ['ref_number' => '1002']);
        $this->assertNotNull(Voter::where('ref_number', '1002')->value('activation_code'));
        $this->assertDatabaseHas('voters', ['ref_number' => '1003']);
        $this->assertDatabaseHas('voters', ['ref_number' => '1004']);
        $this->assertDatabaseCount('voters', 4);
    }

    public function test_admin_can_import_tokens_and_pins_from_excel_file(): void
    {
        Voter::create([
            'ref_number' => '9001',
            'name' => '',
            'activation_code' => '1111',
            'activated' => true,
        ]);

        $file = $this->makeTokenSpreadsheet([
            ['9001', '1111'],
            ['9002', '2222'],
            ['9003', '3333'],
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.import'), [
                'import_file' => $file,
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('voters', [
            'ref_number' => '9002',
            'activation_code' => '2222',
            'activated' => true,
        ]);
        $this->assertDatabaseHas('voters', [
            'ref_number' => '9003',
            'activation_code' => '3333',
            'activated' => true,
        ]);
        $this->assertDatabaseCount('voters', 3);
    }

    public function test_import_rejects_file_and_pasted_tokens_together(): void
    {
        $file = $this->makeTokenSpreadsheet([
            ['8001', '1234'],
        ]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.import'), [
                'import_file' => $file,
                'token_list' => '8002',
            ])
            ->assertSessionHasErrors('import_file');
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     */
    private function makeTokenSpreadsheet(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Token', 'PIN']);

        foreach ($rows as $index => [$token, $pin]) {
            $rowNumber = $index + 2;
            $sheet->setCellValue('A'.$rowNumber, $token);
            $sheet->setCellValue('B'.$rowNumber, $pin);
        }

        $path = tempnam(sys_get_temp_dir(), 'token-import-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'tokens.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_admin_can_auto_generate_numeric_tokens(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.generate'), [
                'token_count' => 5,
                'token_type' => 'numeric',
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('voters', 5);

        Voter::all()->each(function (Voter $token) {
            $this->assertSame(6, strlen($token->ref_number));
            $this->assertMatchesRegularExpression('/^\d{6}$/', $token->ref_number);
            $this->assertNotSame('0', $token->ref_number[0]);
            $this->assertSame(4, strlen($token->activation_code));
            $this->assertNotSame('0', $token->activation_code[0]);
        });
    }

    public function test_auto_generate_uses_token_length_from_settings(): void
    {
        \App\Models\ElectionSetting::current()->update(['token_length' => 8]);

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.generate'), [
                'token_count' => 2,
                'token_type' => 'numeric',
            ])
            ->assertRedirect(route('admin.tokens.index'));

        Voter::all()->each(function (Voter $token) {
            $this->assertSame(8, strlen($token->ref_number));
        });
    }

    public function test_admin_can_auto_generate_alphanumeric_tokens(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.generate'), [
                'token_count' => 3,
                'token_type' => 'alphanumeric',
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('voters', 3);

        Voter::all()->each(function (Voter $token) {
            $this->assertSame(6, strlen($token->ref_number));
            $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $token->ref_number);
        });
    }

    public function test_admin_can_bulk_delete_selected_tokens(): void
    {
        $tokens = collect(['A1', 'A2', 'A3'])->map(function (string $number) {
            return Voter::create(['ref_number' => $number, 'name' => '']);
        });

        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-destroy'), [
                'token_ids' => [$tokens[0]->id, $tokens[2]->id],
            ])
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('voters', 1);
        $this->assertDatabaseHas('voters', ['ref_number' => 'A2']);
    }

    public function test_bulk_delete_requires_selection(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.tokens.bulk-destroy'), [
                'token_ids' => [],
            ])
            ->assertSessionHasErrors('token_ids');
    }

    public function test_admin_can_export_all_tokens_to_excel(): void
    {
        Voter::create(['ref_number' => 'T100', 'name' => '', 'activation_code' => '123456', 'activated' => true]);
        Voter::create(['ref_number' => 'T200', 'name' => '']);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export'));

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->assertStringContainsString('tokens-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_admin_can_export_selected_tokens_to_excel(): void
    {
        $first = Voter::create(['ref_number' => 'SEL1', 'name' => '', 'activation_code' => '1234', 'activated' => true]);
        Voter::create(['ref_number' => 'SEL2', 'name' => '']);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export', ['token_ids' => [$first->id]]));

        $response->assertOk();
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));
    }

    public function test_admin_can_export_token_cards_to_pdf(): void
    {
        Voter::create(['ref_number' => '108292', 'name' => '', 'activation_code' => '9274', 'activated' => true]);
        Voter::create(['ref_number' => 'T200', 'name' => '']);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export-cards'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('token-cards-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->streamedContent());
    }

    public function test_admin_can_export_selected_token_cards_to_pdf(): void
    {
        $first = Voter::create(['ref_number' => 'CARD1', 'name' => '', 'activation_code' => '5678', 'activated' => true]);
        Voter::create(['ref_number' => 'CARD2', 'name' => '', 'activation_code' => '9012', 'activated' => true]);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export-cards', ['token_ids' => [$first->id]]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_token_card_export_requires_tokens_with_pins(): void
    {
        $token = Voter::create(['ref_number' => 'NOPIN1', 'name' => '']);
        $token->forceFill(['activation_code' => null])->saveQuietly();

        $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export-cards'))
            ->assertRedirect(route('admin.tokens.index'))
            ->assertSessionHas('error');
    }

    public function test_token_card_export_requires_admin_authentication(): void
    {
        $this->get(route('admin.tokens.export-cards'))->assertRedirect(route('login'));
    }

    public function test_token_card_pdf_layout_resolves_from_settings(): void
    {
        ElectionSetting::current()->update([
            'token_card_pdf_columns' => 4,
            'token_card_pdf_rows' => 5,
        ]);

        $layout = ElectionSetting::current()->tokenCardPdfLayout();

        $this->assertSame(4, $layout['columns']);
        $this->assertSame(5, $layout['rows']);
        $this->assertSame(20, $layout['cardsPerPage']);
    }

    public function test_token_export_requires_admin_authentication(): void
    {
        $this->get(route('admin.tokens.export'))->assertRedirect(route('login'));
    }

    public function test_export_can_filter_tokens_by_search_query(): void
    {
        Voter::create(['ref_number' => 'ALPHA1', 'name' => '', 'activation_code' => '111111', 'activated' => true]);
        Voter::create(['ref_number' => 'BETA2', 'name' => '']);

        $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.export', ['search' => 'ALPHA']))
            ->assertOk();
    }

    public function test_admin_can_sort_tokens_table(): void
    {
        Voter::create(['ref_number' => 'ZULU', 'name' => '']);
        Voter::create(['ref_number' => 'ALPHA', 'name' => '']);

        $response = $this->actingAs($this->adminUser())
            ->get(route('admin.tokens.index', ['sort' => 'ref_number', 'direction' => 'asc']));

        $response->assertOk()
            ->assertSeeInOrder(['ALPHA', 'ZULU'], false);
    }
}
