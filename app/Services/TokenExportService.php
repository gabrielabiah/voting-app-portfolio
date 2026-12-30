<?php

namespace App\Services;

use App\Models\Voter;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TokenExportService
{
    /**
     * @param  Collection<int, Voter>|null  $tokens
     */
    public function download(?Collection $tokens = null): StreamedResponse
    {
        $tokens ??= Voter::query()->orderBy('id')->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tokens');

        $sheet->fromArray([
            ['#', 'Token', 'PIN', 'Verified', 'Voted', 'Voted at'],
        ]);

        foreach ($tokens as $index => $token) {
            $sheet->fromArray([
                [
                    $index + 1,
                    $token->ref_number,
                    $token->activation_code ?? '',
                    $token->activated ? 'Yes' : 'No',
                    $token->has_voted ? 'Yes' : 'No',
                    $token->voted_at?->format('Y-m-d H:i:s') ?? '',
                ],
            ], null, 'A'.($index + 2));
        }

        foreach (range('A', 'F') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = 'tokens-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
