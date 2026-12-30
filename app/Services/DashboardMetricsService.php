<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Position;
use App\Models\Voter;
use Illuminate\Support\Collection;

class DashboardMetricsService
{
    public function build(): array
    {
        $totalTokens = Voter::count();
        $verifiedTokens = Voter::where('activated', true)->count();
        $votedTokens = Voter::where('has_voted', true)->count();
        $readyToVote = Voter::where('activated', true)->where('has_voted', false)->count();
        $remainingTokens = max($totalTokens - $verifiedTokens, 0);

        $verificationPercent = $totalTokens > 0 ? round(($verifiedTokens / $totalTokens) * 100, 2) : 0;
        $turnoutPercent = $totalTokens > 0 ? round(($votedTokens / $totalTokens) * 100, 2) : 0;

        $tokenSegments = $this->tokenSegments($totalTokens, $remainingTokens, $readyToVote, $votedTokens);

        return [
            'token_status' => [
                'remaining' => $remainingTokens,
                'ready_to_vote' => $readyToVote,
                'voted' => $votedTokens,
                'segments' => $tokenSegments,
            ],
            'participation' => [
                'verification_percent' => $verificationPercent,
                'verification_label' => number_format($verificationPercent, 2).'%',
                'turnout_percent' => $turnoutPercent,
                'turnout_label' => number_format($turnoutPercent, 2).'%',
                'verified_summary' => number_format($verifiedTokens).' of '.number_format($totalTokens).' verified',
                'voted_summary' => number_format($votedTokens).' of '.number_format($totalTokens).' voted',
            ],
            'voting_activity' => $this->votingActivity(),
            'top_candidates' => $this->topCandidates(),
            'votes_by_position' => $this->votesByPosition(),
        ];
    }

    private function tokenSegments(int $total, int $remaining, int $readyToVote, int $voted): array
    {
        if ($total === 0) {
            return [
                ['key' => 'remaining', 'label' => 'Not verified', 'count' => 0, 'percent' => 0, 'color' => 'remaining'],
                ['key' => 'ready', 'label' => 'Ready to vote', 'count' => 0, 'percent' => 0, 'color' => 'ready'],
                ['key' => 'voted', 'label' => 'Voted', 'count' => 0, 'percent' => 0, 'color' => 'voted'],
            ];
        }

        return [
            [
                'key' => 'remaining',
                'label' => 'Not verified',
                'count' => $remaining,
                'percent' => round(($remaining / $total) * 100, 2),
                'color' => 'remaining',
            ],
            [
                'key' => 'ready',
                'label' => 'Ready to vote',
                'count' => $readyToVote,
                'percent' => round(($readyToVote / $total) * 100, 2),
                'color' => 'ready',
            ],
            [
                'key' => 'voted',
                'label' => 'Voted',
                'count' => $voted,
                'percent' => round(($voted / $total) * 100, 2),
                'color' => 'voted',
            ],
        ];
    }

    private function votingActivity(): array
    {
        $votes = Voter::query()
            ->where('has_voted', true)
            ->whereNotNull('voted_at')
            ->orderBy('voted_at')
            ->get(['voted_at']);

        if ($votes->isEmpty()) {
            return [
                'buckets' => [],
                'max_count' => 0,
            ];
        }

        $grouped = $votes->groupBy(function (Voter $voter) {
            return $voter->voted_at->format('Y-m-d H:00');
        });

        $buckets = $grouped->map(function (Collection $items, string $hourKey) {
            return [
                'label' => \Carbon\Carbon::parse($hourKey)->format('g A'),
                'count' => $items->count(),
            ];
        })->values();

        $maxCount = (int) $buckets->max('count');

        return [
            'buckets' => $buckets->map(function (array $bucket) use ($maxCount) {
                $height = $maxCount > 0 ? round(($bucket['count'] / $maxCount) * 100, 2) : 0;

                return [
                    'label' => $bucket['label'],
                    'count' => $bucket['count'],
                    'height_percent' => max($height, $bucket['count'] > 0 ? 8 : 0),
                ];
            })->all(),
            'max_count' => $maxCount,
        ];
    }

    private function topCandidates(): array
    {
        $candidates = Candidate::query()
            ->with('position:id,name')
            ->withCount('votes')
            ->orderByDesc('votes_count')
            ->limit(5)
            ->get();

        $maxVotes = (int) ($candidates->max('votes_count') ?? 0);

        return $candidates->map(function (Candidate $candidate) use ($maxVotes) {
            $width = $maxVotes > 0 ? round(($candidate->votes_count / $maxVotes) * 100, 2) : 0;

            return [
                'name' => $candidate->name,
                'position' => $candidate->position?->name ?? '—',
                'votes' => (int) $candidate->votes_count,
                'width_percent' => max($width, $candidate->votes_count > 0 ? 6 : 0),
            ];
        })->all();
    }

    private function votesByPosition(): array
    {
        $positions = Position::query()
            ->withCount('votes')
            ->orderByDesc('votes_count')
            ->get();

        $maxVotes = (int) ($positions->max('votes_count') ?? 0);

        return $positions->map(function (Position $position) use ($maxVotes) {
            $width = $maxVotes > 0 ? round(($position->votes_count / $maxVotes) * 100, 2) : 0;

            return [
                'name' => $position->name,
                'votes' => (int) $position->votes_count,
                'width_percent' => max($width, $position->votes_count > 0 ? 6 : 0),
            ];
        })->all();
    }
}
