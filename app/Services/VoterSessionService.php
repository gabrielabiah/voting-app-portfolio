<?php

namespace App\Services;

use App\Models\Voter;
use Illuminate\Support\Facades\DB;

class VoterSessionService
{
    public const BALLOT_COMPLETED_KEY = 'voter_ballot_completed';

    public const ALREADY_VOTED_MESSAGE = 'This token has already been used to vote. You cannot vote again.';

    public function markBallotCompleted(): void
    {
        session()->put(self::BALLOT_COMPLETED_KEY, true);
    }

    public function consumeBallotCompleted(): bool
    {
        return (bool) session()->pull(self::BALLOT_COMPLETED_KEY, false);
    }

    public function canClaimSession(Voter $voter, string $sessionId): bool
    {
        if ($voter->has_voted) {
            return false;
        }

        if (! $voter->voting_session_id || $voter->voting_session_id === $sessionId) {
            return true;
        }

        return ! $this->isSessionActive($voter->voting_session_id);
    }

    public function claimSession(Voter $voter, string $sessionId): void
    {
        $voter->update(['voting_session_id' => $sessionId]);
    }

    public function releaseSession(Voter $voter): void
    {
        if ($voter->voting_session_id !== null) {
            $voter->update(['voting_session_id' => null]);
        }
    }

    public function ownsSession(Voter $voter, string $sessionId): bool
    {
        return $voter->voting_session_id === $sessionId;
    }

    public function ensureActiveSession(Voter $voter, string $sessionId): bool
    {
        if ($voter->voting_session_id === null) {
            $this->claimSession($voter, $sessionId);

            return true;
        }

        if ($this->ownsSession($voter, $sessionId)) {
            return true;
        }

        if (! $this->isSessionActive($voter->voting_session_id)) {
            $this->claimSession($voter, $sessionId);

            return true;
        }

        return false;
    }

    public function isSessionActive(string $sessionId): bool
    {
        if ($sessionId === '') {
            return false;
        }

        $driver = config('session.driver');

        if ($driver === 'database') {
            return DB::table(config('session.table', 'sessions'))
                ->where('id', $sessionId)
                ->exists();
        }

        if ($driver === 'file') {
            return is_file(config('session.files').'/'.$sessionId);
        }

        if ($driver === 'array') {
            return $sessionId === session()->getId();
        }

        return true;
    }

    public function clearVoterSessionState(Voter $voter): void
    {
        $this->releaseSession($voter->fresh() ?? $voter);
    }
}
