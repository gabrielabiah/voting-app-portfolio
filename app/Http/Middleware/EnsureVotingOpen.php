<?php

namespace App\Http\Middleware;

use App\Models\ElectionSetting;
use App\Models\Voter;
use App\Services\VoterSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVotingOpen
{
    public function __construct(private VoterSessionService $voterSessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $settings = ElectionSetting::current();

        if ($settings->isVotingOpen()) {
            return $next($request);
        }

        if ($request->session()->has('voter_id')) {
            $voter = Voter::find($request->session()->get('voter_id'));

            if ($voter) {
                $this->voterSessions->releaseSession($voter);
            }

            $request->session()->forget(['voter_id', 'current_position_index']);
        }

        return response()->view('voting.session-status', [
            'votingStatus' => $settings->voting_status,
        ]);
    }
}
