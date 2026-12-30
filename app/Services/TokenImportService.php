<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TokenImportService
{
    public function __construct(private TokenManagementService $tokenManagement) {}

    /**
     * @return array{imported: int, skipped: int, skipped_tokens: list<string>, verified: int}
     */
    public function importFromUploadedFile(UploadedFile $file): array
    {
        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException('Could not read the uploaded file. Use an Excel (.xlsx, .xls) or CSV file.');
        }

        $rows = $this->extractRows($spreadsheet->getActiveSheet());

        if ($rows === []) {
            throw new InvalidArgumentException('No valid token rows were found in the uploaded file.');
        }

        return $this->tokenManagement->importRows($rows);
    }

    /**
     * @return list<array{token: string, pin: ?string}>
     */
    private function extractRows(Worksheet $sheet): array
    {
        $matrix = $sheet->toArray(null, true, true, true);

        if ($matrix === []) {
            return [];
        }

        $rows = [];
        $headerRow = array_shift($matrix);
        $headerMap = $this->mapHeaders($headerRow);

        if ($headerMap !== null) {
            foreach ($matrix as $line) {
                $token = $this->cellValue($line, $headerMap['token']);
                $pin = $headerMap['pin'] !== null
                    ? $this->cellValue($line, $headerMap['pin'])
                    : null;

                if ($token === '') {
                    continue;
                }

                $rows[] = [
                    'token' => $token,
                    'pin' => $pin !== '' ? $pin : null,
                ];
            }

            return $this->dedupeRows($rows);
        }

        array_unshift($matrix, $headerRow);

        foreach ($matrix as $line) {
            $values = array_values($line);
            $token = trim((string) ($values[0] ?? ''));
            $pin = trim((string) ($values[1] ?? ''));

            if ($token === '' || $this->looksLikeHeaderToken($token)) {
                continue;
            }

            $rows[] = [
                'token' => $token,
                'pin' => $pin !== '' ? $pin : null,
            ];
        }

        return $this->dedupeRows($rows);
    }

    /**
     * @param  array<string, mixed>  $headerRow
     * @return array{token: string, pin: ?string}|null
     */
    private function mapHeaders(array $headerRow): ?array
    {
        $tokenColumn = null;
        $pinColumn = null;

        foreach ($headerRow as $column => $label) {
            $normalized = strtolower(trim((string) $label));

            if ($normalized === '') {
                continue;
            }

            if ($this->isTokenHeader($normalized)) {
                $tokenColumn = $column;
            }

            if ($this->isPinHeader($normalized)) {
                $pinColumn = $column;
            }
        }

        if ($tokenColumn === null) {
            return null;
        }

        return [
            'token' => $tokenColumn,
            'pin' => $pinColumn,
        ];
    }

    private function isTokenHeader(string $label): bool
    {
        return in_array($label, ['token', 'tokens', 'token number', 'token_number', 'ref_number', 'ref number'], true);
    }

    private function isPinHeader(string $label): bool
    {
        return in_array($label, ['pin', 'pins', 'activation_code', 'activation code', 'code'], true);
    }

    private function looksLikeHeaderToken(string $value): bool
    {
        return $this->isTokenHeader(strtolower($value));
    }

    /**
     * @param  array<string, mixed>  $line
     */
    private function cellValue(array $line, string $column): string
    {
        return trim((string) ($line[$column] ?? ''));
    }

    /**
     * @param  list<array{token: string, pin: ?string}>  $rows
     * @return list<array{token: string, pin: ?string}>
     */
    private function dedupeRows(array $rows): array
    {
        $unique = [];

        foreach ($rows as $row) {
            $unique[$row['token']] = $row;
        }

        return array_values($unique);
    }
}
