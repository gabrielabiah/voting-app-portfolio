<?php

namespace App\Http\Middleware;

use App\Models\Voter;
use App\Services\VoterSessionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVoter
{
    public function __construct(private VoterSessionService $voterSessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('voter_id')) {
            if ($this->voterSessions->consumeBallotCompleted()) {
                return redirect()
                    ->route('vote.login')
                    ->with('already_voted', true);
            }

            return redirect()
                ->route('vote.login')
                ->withErrors(['auth' => 'Your voting session has ended. Please log in again.']);
        }

        $voter = Voter::find($request->session()->get('voter_id'));

        if (! $voter) {
            $request->session()->forget(['voter_id', 'current_position_index']);

            return redirect()
                ->route('vote.login')
                ->withErrors(['auth' => 'Your voting session has ended. Please log in again.']);
        }

        if ($voter->has_voted) {
            $this->voterSessions->releaseSession($voter);
            $request->session()->forget(['voter_id', 'current_position_index']);

            return redirect()
                ->route('vote.login')
                ->with('already_voted', true);
        }

        if (! $this->voterSessions->ensureActiveSession($voter, $request->session()->getId())) {
            $request->session()->forget(['voter_id', 'current_position_index']);

            return redirect()
                ->route('vote.login')
                ->withErrors(['auth' => 'This token is already open on another device or browser tab.']);
        }

        return $next($request);
    }
}
