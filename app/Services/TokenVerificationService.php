<?php

namespace App\Services;

use App\Models\ElectionSetting;
use App\Models\Voter;
use InvalidArgumentException;

class TokenVerificationService
{
    public function generatePin(): string
    {
        $length = (int) (ElectionSetting::current()->pin_length ?? 4);
        $length = max(4, min(10, $length));

        $pin = (string) random_int(1, 9);

        for ($i = 1; $i < $length; $i++) {
            $pin .= (string) random_int(0, 9);
        }

        return $pin;
    }

    /**
     * @return array{voter: Voter, pin: string}
     */
    public function verify(string $tokenNumber): array
    {
        $voter = Voter::where('ref_number', $tokenNumber)->first();

        if (! $voter) {
            throw new InvalidArgumentException('Token not found.');
        }

        $this->verifyVoter($voter);

        return [
            'voter' => $voter->fresh(),
            'pin' => $voter->activation_code,
        ];
    }

    /**
     * @return array{
     *     verified: int,
     *     skipped: array{already_verified: int, already_voted: int, missing_pin: int},
     *     skipped_summary: string
     * }
     */
    public function bulkVerify(array $tokenIds): array
    {
        $ids = collect($tokenIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new InvalidArgumentException('Select at least one token to verify.');
        }

        $verified = 0;
        $skipped = [
            'already_verified' => 0,
            'already_voted' => 0,
            'missing_pin' => 0,
        ];

        Voter::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->each(function (Voter $voter) use (&$verified, &$skipped) {
                $reason = $this->verifySkipReason($voter);

                if ($reason !== null) {
                    $skipped[$reason]++;

                    return;
                }

                $voter->update(['activated' => true]);
                $verified++;
            });

        if ($verified === 0) {
            throw new InvalidArgumentException($this->formatBulkVerifyFailure($skipped));
        }

        return [
            'verified' => $verified,
            'skipped' => $skipped,
            'skipped_summary' => $this->formatBulkVerifySkipSummary($skipped),
        ];
    }

    /**
     * @return array{
     *     verified: int,
     *     skipped: array{already_verified: int, already_voted: int, missing_pin: int},
     *     skipped_summary: string
     * }
     */
    public function verifyAll(): array
    {
        $verified = 0;
        $skipped = [
            'already_verified' => 0,
            'already_voted' => 0,
            'missing_pin' => 0,
        ];

        Voter::query()
            ->orderBy('id')
            ->each(function (Voter $voter) use (&$verified, &$skipped) {
                $reason = $this->verifySkipReason($voter);

                if ($reason !== null) {
                    $skipped[$reason]++;

                    return;
                }

                $voter->update(['activated' => true]);
                $verified++;
            });

        if ($verified === 0) {
            throw new InvalidArgumentException($this->formatBulkVerifyFailure($skipped));
        }

        return [
            'verified' => $verified,
            'skipped' => $skipped,
            'skipped_summary' => $this->formatBulkVerifySkipSummary($skipped),
        ];
    }

    /**
     * @return array{
     *     unverified: int,
     *     skipped: array{already_unverified: int, already_voted: int},
     *     skipped_summary: string
     * }
     */
    public function bulkUnverify(array $tokenIds): array
    {
        $ids = collect($tokenIds)
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            throw new InvalidArgumentException('Select at least one token to unverify.');
        }

        $unverified = 0;
        $skipped = [
            'already_unverified' => 0,
            'already_voted' => 0,
        ];

        Voter::query()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->each(function (Voter $voter) use (&$unverified, &$skipped) {
                $reason = $this->unverifySkipReason($voter);

                if ($reason !== null) {
                    $skipped[$reason]++;

                    return;
                }

                $this->unverifyVoterRecord($voter);
                $unverified++;
            });

        if ($unverified === 0) {
            throw new InvalidArgumentException($this->formatBulkUnverifyFailure($skipped));
        }

        return [
            'unverified' => $unverified,
            'skipped' => $skipped,
            'skipped_summary' => $this->formatBulkUnverifySkipSummary($skipped),
        ];
    }

    /**
     * @return array{
     *     unverified: int,
     *     skipped: array{already_unverified: int, already_voted: int},
     *     skipped_summary: string
     * }
     */
    public function unverifyAll(): array
    {
        $unverified = 0;
        $skipped = [
            'already_unverified' => 0,
            'already_voted' => 0,
        ];

        Voter::query()
            ->orderBy('id')
            ->each(function (Voter $voter) use (&$unverified, &$skipped) {
                $reason = $this->unverifySkipReason($voter);

                if ($reason !== null) {
                    $skipped[$reason]++;

                    return;
                }

                $this->unverifyVoterRecord($voter);
                $unverified++;
            });

        if ($unverified === 0) {
            throw new InvalidArgumentException($this->formatBulkUnverifyFailure($skipped));
        }

        return [
            'unverified' => $unverified,
            'skipped' => $skipped,
            'skipped_summary' => $this->formatBulkUnverifySkipSummary($skipped),
        ];
    }

    /**
     * @param  array{already_verified: int, already_voted: int, missing_pin: int}  $skipped
     */
    private function formatBulkVerifyFailure(array $skipped): string
    {
        $total = array_sum($skipped);

        if ($skipped['already_verified'] === $total) {
            return $total === 1
                ? 'The selected token is already verified.'
                : 'The selected tokens are already verified.';
        }

        if ($skipped['already_voted'] === $total) {
            return $total === 1
                ? 'The selected token has already been used to vote.'
                : 'The selected tokens have already been used to vote.';
        }

        if ($skipped['missing_pin'] === $total) {
            return $total === 1
                ? 'The selected token does not have a PIN yet.'
                : 'The selected tokens do not have a PIN yet.';
        }

        return 'No tokens could be verified: '.$this->formatBulkVerifySkipSummary($skipped).'.';
    }

    /**
     * @param  array{already_verified: int, already_voted: int, missing_pin: int}  $skipped
     */
    private function formatBulkVerifySkipSummary(array $skipped): string
    {
        $parts = [];

        if ($skipped['already_verified'] > 0) {
            $count = $skipped['already_verified'];
            $parts[] = $count === 1 ? '1 already verified' : $count.' already verified';
        }

        if ($skipped['already_voted'] > 0) {
            $count = $skipped['already_voted'];
            $parts[] = $count === 1 ? '1 already used to vote' : $count.' already used to vote';
        }

        if ($skipped['missing_pin'] > 0) {
            $count = $skipped['missing_pin'];
            $parts[] = $count === 1 ? '1 missing a PIN' : $count.' missing a PIN';
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array{already_unverified: int, already_voted: int}  $skipped
     */
    private function formatBulkUnverifyFailure(array $skipped): string
    {
        $total = array_sum($skipped);

        if ($skipped['already_unverified'] === $total) {
            return $total === 1
                ? 'The selected token is not verified.'
                : 'The selected tokens are not verified.';
        }

        if ($skipped['already_voted'] === $total) {
            return $total === 1
                ? 'The selected token has already been used to vote.'
                : 'The selected tokens have already been used to vote.';
        }

        return 'No tokens could be unverified: '.$this->formatBulkUnverifySkipSummary($skipped).'.';
    }

    /**
     * @param  array{already_unverified: int, already_voted: int}  $skipped
     */
    private function formatBulkUnverifySkipSummary(array $skipped): string
    {
        $parts = [];

        if ($skipped['already_unverified'] > 0) {
            $count = $skipped['already_unverified'];
            $parts[] = $count === 1 ? '1 not verified' : $count.' not verified';
        }

        if ($skipped['already_voted'] > 0) {
            $count = $skipped['already_voted'];
            $parts[] = $count === 1 ? '1 already used to vote' : $count.' already used to vote';
        }

        return implode(', ', $parts);
    }

    /**
     * @return 'already_unverified'|'already_voted'|null
     */
    private function unverifySkipReason(Voter $voter): ?string
    {
        if ($voter->has_voted) {
            return 'already_voted';
        }

        if (! $voter->activated) {
            return 'already_unverified';
        }

        return null;
    }

    private function unverifyVoterRecord(Voter $voter): void
    {
        $voter->update([
            'activated' => false,
            'voting_session_id' => null,
        ]);
    }

    /**
     * @return 'already_verified'|'already_voted'|'missing_pin'|null
     */
    private function verifySkipReason(Voter $voter): ?string
    {
        if ($voter->has_voted) {
            return 'already_voted';
        }

        if ($voter->activated) {
            return 'already_verified';
        }

        if (! $voter->activation_code) {
            return 'missing_pin';
        }

        return null;
    }

    private function verifyVoter(Voter $voter): void
    {
        if ($voter->has_voted) {
            throw new InvalidArgumentException('This token has already been used to vote.');
        }

        if ($voter->activated) {
            throw new InvalidArgumentException('This token is already verified.');
        }

        if (! $voter->activation_code) {
            throw new InvalidArgumentException('This token does not have a PIN yet. Contact an administrator.');
        }

        $voter->update([
            'activated' => true,
        ]);
    }

    /**
     * @return array{voter: Voter, pin: string}
     */
    public function regeneratePin(Voter $voter): array
    {
        if ($voter->has_voted) {
            throw new InvalidArgumentException('This token has already been used to vote.');
        }

        $pin = $this->generatePin();
        $voter->update([
            'activation_code' => $pin,
        ]);

        return [
            'voter' => $voter->fresh(),
            'pin' => $pin,
        ];
    }
}
