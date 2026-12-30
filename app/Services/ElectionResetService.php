<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Vote;
use App\Models\Voter;
use App\Models\ElectionSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ElectionResetService
{
    public function resetVotesAndActivations(): void
    {
        DB::transaction(function () {
            Vote::query()->delete();

            Voter::query()->update([
                'activated' => false,
                'has_voted' => false,
                'voted_at' => null,
                'voted_device' => null,
                'voting_session_id' => null,
            ]);

            ElectionSetting::current()->update([
                'voting_status' => ElectionSetting::VOTING_INACTIVE,
            ]);
        });
    }

    public function resetAllElectionData(): void
    {
        DB::transaction(function () {
            Vote::query()->delete();

            Candidate::query()->each(function (Candidate $candidate) {
                if ($candidate->picture && Storage::disk('public')->exists('uploads/'.$candidate->picture)) {
                    Storage::disk('public')->delete('uploads/'.$candidate->picture);
                }
            });

            Candidate::query()->delete();
            Voter::query()->delete();
            Position::query()->delete();
        });
    }
}
