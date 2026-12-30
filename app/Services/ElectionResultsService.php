<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\ElectionSetting;
use App\Models\Position;
use App\Models\Vote;
use App\Models\Voter;

class ElectionResultsService
{
    public function build(): array
    {
        $totalVoters = Voter::count();
        $verifiedVoters = Voter::where('activated', true)->count();
        $votesCast = Voter::where('has_voted', true)->count();
        $totalVoteRows = Vote::count();
        $settings = ElectionSetting::current();
        $maxSelections = (int) ($settings->max_selections ?? 3);

        $turnout = $totalVoters > 0 ? ($votesCast / $totalVoters) * 100 : 0;
        $verificationProgress = $totalVoters > 0 ? ($verifiedVoters / $totalVoters) * 100 : 0;
        $qualifyingSeats = (int) (ElectionSetting::current()->qualifying_seats ?? ElectionSetting::current()->max_selections);

        $positions = [];

        foreach (Position::orderBy('id')->get() as $position) {
            $candidates = Candidate::query()
                ->where('position_id', $position->id)
                ->withCount(['votes as vote_count'])
                ->orderByDesc('vote_count')
                ->orderBy('name')
                ->get();

            $positionVoteTotal = (int) $candidates->sum('vote_count');
            $maxVotes = (int) ($candidates->max('vote_count') ?? 0);
            $tiedAtMax = $maxVotes > 0 ? $candidates->where('vote_count', $maxVotes)->count() : 0;
            $hasTieForFirst = $tiedAtMax > 1;
            $rank = 1;
            $candidateCount = $candidates->count();
            $effectiveQualifyingSeats = min($qualifyingSeats, $candidateCount);

            $candidateRows = $candidates->values()->map(function (Candidate $candidate, int $index) use ($votesCast, $hasTieForFirst, $maxVotes, $effectiveQualifyingSeats, $candidateCount, &$rank) {
                $voterSupport = $votesCast > 0
                    ? ($candidate->vote_count / $votesCast) * 100
                    : 0;
                $voteWord = (int) $candidate->vote_count === 1 ? 'vote' : 'votes';

                return [
                    'id' => $candidate->id,
                    'rank' => $rank++,
                    'name' => $candidate->name,
                    'picture_url' => $candidate->picture
                        ? asset('storage/uploads/'.$candidate->picture)
                        : null,
                    'vote_count' => (int) $candidate->vote_count,
                    'percentage' => round($voterSupport, 1),
                    'percentage_formatted' => number_format($voterSupport, 1).'%',
                    'vote_count_label' => number_format($candidate->vote_count).' '.$voteWord,
                    'support_label' => number_format($voterSupport, 1).'% of voters',
                    'votes_label' => number_format($candidate->vote_count).' '.$voteWord.' ('.number_format($voterSupport, 1).'% of voters)',
                    'is_tied' => $hasTieForFirst && (int) $candidate->vote_count === $maxVotes,
                    'is_qualifying_divider' => $index === $effectiveQualifyingSeats && $effectiveQualifyingSeats < $candidateCount,
                ];
            })->all();

            $positions[] = [
                'id' => $position->id,
                'name' => $position->name,
                'position_total' => $positionVoteTotal,
                'candidates' => $candidateRows,
            ];
        }

        $recentVotes = Voter::query()
            ->where('has_voted', true)
            ->whereNotNull('voted_at')
            ->orderByDesc('voted_at')
            ->limit(20)
            ->get(['ref_number', 'voted_at'])
            ->map(function (Voter $voter) {
                return [
                    'ref_number' => $voter->ref_number,
                    'voted_at' => $voter->voted_at?->format('F j, Y, g:i a') ?? '',
                    'voted_at_iso' => $voter->voted_at?->toIso8601String() ?? '',
                ];
            })
            ->values()
            ->all();

        return [
            'stats' => [
                'total_voters' => $totalVoters,
                'verified_voters' => $verifiedVoters,
                'votes_cast' => $votesCast,
                'total_vote_rows' => $totalVoteRows,
                'max_selections_per_voter' => $maxSelections,
                'turnout' => round($turnout, 2),
                'turnout_formatted' => number_format($turnout, 2).'%',
                'verification_progress' => round($verificationProgress, 2),
                'verification_progress_formatted' => number_format($verificationProgress, 2).'%',
                'verification_label' => number_format($verifiedVoters).' of '.number_format($totalVoters).' verified',
            ],
            'positions' => $positions,
            'recentVotes' => $recentVotes,
            'qualifying_seats' => $qualifyingSeats,
        ];
    }
}
