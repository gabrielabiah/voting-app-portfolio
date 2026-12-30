<?php

namespace App\Http\Controllers\Voting;

use App\Http\Controllers\Controller;
use App\Models\Voter;
use App\Services\VoterSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoterAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('welcome', [
            'alreadyVotedMessage' => VoterSessionService::ALREADY_VOTED_MESSAGE,
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $voterSessions = app(VoterSessionService::class);
        $data = $request->validate([
            'ref_number' => ['required', 'string'],
            'pin' => ['required', 'string'],
        ]);

        $voter = Voter::where('ref_number', $data['ref_number'])->first();

        if (! $voter) {
            return back()->withErrors(['auth' => 'Invalid token number or PIN.'])->withInput();
        }

        if (! $voter->activated) {
            return back()
                ->withErrors(['auth' => 'This token has not been verified yet.'])
                ->withInput();
        }

        if ($voter->activation_code !== $data['pin']) {
            return back()->withErrors(['auth' => 'Invalid token number or PIN.'])->withInput();
        }

        if ($voter->has_voted) {
            return redirect()
                ->route('vote.login')
                ->with('already_voted', true);
        }

        $sessionId = $request->session()->getId();

        if (! $voterSessions->canClaimSession($voter, $sessionId)) {
            return back()
                ->withErrors(['auth' => 'This token is already open on another device or browser tab. Finish or close that session before trying again.'])
                ->withInput();
        }

        $voterSessions->claimSession($voter, $sessionId);
        $request->session()->put('voter_id', $voter->id);
        $request->session()->put('current_position_index', 0);

        return redirect()->route('vote.portal');
    }

    public function logout(Request $request): RedirectResponse
    {
        $voterSessions = app(VoterSessionService::class);
        $voterId = $request->session()->get('voter_id');

        if ($voterId) {
            $voter = Voter::find($voterId);

            if ($voter) {
                $voterSessions->releaseSession($voter);
            }
        }

        $request->session()->forget(['voter_id', 'current_position_index']);

        return redirect()->route('vote.login');
    }

    public function alreadyCompleted(Request $request): RedirectResponse
    {
        $request->session()->forget([
            'voter_id',
            'current_position_index',
            VoterSessionService::BALLOT_COMPLETED_KEY,
        ]);

        return redirect()
            ->route('vote.login')
            ->with('already_voted', true);
    }
}
