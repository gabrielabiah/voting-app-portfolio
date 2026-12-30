<?php

namespace App\Services;

use App\Models\ElectionSetting;
use App\Models\Voter;
use InvalidArgumentException;

class TokenManagementService
{
    /**
     * @return array{imported: int, skipped: int, skipped_tokens: list<string>, verified: int}
     */
    public function import(string $rawTokens): array
    {
        $tokenNumbers = $this->parseTokenList($rawTokens);

        if ($tokenNumbers === []) {
            throw new InvalidArgumentException('No valid token numbers were found to import.');
        }

        $rows = array_map(
            fn (string $token) => ['token' => $token, 'pin' => null],
            $tokenNumbers,
        );

        return $this->importRows($rows);
    }

    /**
     * @param  list<array{token: string, pin: ?string}>  $rows
     * @return array{imported: int, skipped: int, skipped_tokens: list<string>, verified: int}
     */
    public function importRows(array $rows): array
    {
        if ($rows === []) {
            throw new InvalidArgumentException('No valid token numbers were found to import.');
        }

        $tokenNumbers = array_column($rows, 'token');

        $existing = Voter::query()
            ->whereIn('ref_number', $tokenNumbers)
            ->pluck('ref_number')
            ->all();

        $existingLookup = array_fill_keys($existing, true);
        $imported = 0;
        $verified = 0;
        $skippedTokens = [];

        foreach ($rows as $row) {
            $tokenNumber = trim($row['token']);
            $pin = isset($row['pin']) ? trim((string) $row['pin']) : null;

            if ($tokenNumber === '' || strlen($tokenNumber) > 100) {
                continue;
            }

            if ($pin !== null && $pin !== '' && strlen($pin) > 32) {
                continue;
            }

            if (isset($existingLookup[$tokenNumber])) {
                $skippedTokens[] = $tokenNumber;

                continue;
            }

            $hasPin = $pin !== null && $pin !== '';

            Voter::create([
                'ref_number' => $tokenNumber,
                'name' => '',
                'activation_code' => $hasPin ? $pin : null,
                'activated' => $hasPin,
            ]);

            if ($hasPin) {
                $verified++;
            }

            $existingLookup[$tokenNumber] = true;
            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => count($skippedTokens),
            'skipped_tokens' => $skippedTokens,
            'verified' => $verified,
        ];
    }

    /**
     * @return array{generated: int}
     */
    public function generate(int $count, string $type): array
    {
        $length = (int) (ElectionSetting::current()->token_length ?? 6);
        $length = max(4, min(20, $length));
        $charset = $this->charsetForType($type);
        $existing = Voter::query()->pluck('ref_number')->all();
        $existingLookup = array_fill_keys($existing, true);
        $generated = 0;
        $attempts = 0;
        $maxAttempts = $count * 50;

        while ($generated < $count && $attempts < $maxAttempts) {
            $attempts++;
            $tokenNumber = $this->randomToken($length, $charset);

            if (isset($existingLookup[$tokenNumber])) {
                continue;
            }

            Voter::create([
                'ref_number' => $tokenNumber,
                'name' => '',
            ]);

            $existingLookup[$tokenNumber] = true;
            $generated++;
        }

        if ($generated < $count) {
            throw new InvalidArgumentException(
                'Could only generate '.$generated.' unique token(s). Try a longer length or different format.'
            );
        }

        return ['generated' => $generated];
    }

    public function bulkDelete(array $tokenIds): int
    {
        $ids = collect($tokenIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new InvalidArgumentException('Select at least one token to delete.');
        }

        return Voter::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @return list<string>
     */
    private function parseTokenList(string $rawTokens): array
    {
        $parts = preg_split('/[\s,;]+/', trim($rawTokens)) ?: [];
        $unique = [];

        foreach ($parts as $part) {
            $tokenNumber = trim($part);

            if ($tokenNumber === '' || strlen($tokenNumber) > 100) {
                continue;
            }

            $unique[$tokenNumber] = $tokenNumber;
        }

        return array_values($unique);
    }

    private function charsetForType(string $type): string
    {
        return match ($type) {
            'numeric' => '0123456789',
            'alphanumeric' => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ',
            default => throw new InvalidArgumentException('Invalid token format selected.'),
        };
    }

    private function randomToken(int $length, string $charset): string
    {
        if ($length <= 0) {
            return '';
        }

        $maxIndex = strlen($charset) - 1;
        $token = '';

        if ($charset === '0123456789') {
            $token .= (string) random_int(1, 9);

            for ($i = 1; $i < $length; $i++) {
                $token .= $charset[random_int(0, $maxIndex)];
            }

            return $token;
        }

        for ($i = 0; $i < $length; $i++) {
            $token .= $charset[random_int(0, $maxIndex)];
        }

        return $token;
    }
}
