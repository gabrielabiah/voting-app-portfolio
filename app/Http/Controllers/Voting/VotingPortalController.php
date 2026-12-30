<?php

namespace App\Http\Controllers\Voting;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\ElectionSetting;
use App\Models\Position;
use App\Models\Vote;
use App\Models\Voter;
use App\Services\VoterSessionService;
use App\Support\DeviceLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VotingPortalController extends Controller
{
    public function __construct(private VoterSessionService $voterSessions) {}

    public function show(Request $request): View|RedirectResponse
    {
        $voterId = (int) $request->session()->get('voter_id');
        $voter = Voter::findOrFail($voterId);

        if ($voter->has_voted) {
            return $this->redirectAlreadyCompleted($request, $voter);
        }

        $settings = ElectionSetting::current();

        $positions = Position::query()->orderBy('id')->get();
        $index = (int) $request->session()->get('current_position_index', 0);

        if ($positions->isEmpty()) {
            $this->voterSessions->releaseSession($voter);
            $request->session()->forget(['voter_id', 'current_position_index']);

            return view('voting.ballot-unavailable');
        }

        if ($index >= $positions->count()) {
            Voter::whereKey($voterId)->where('has_voted', false)->update([
                'has_voted' => true,
                'voted_at' => now(),
                'voted_device' => DeviceLabel::fromUserAgent($request->userAgent()),
            ]);

            $this->voterSessions->releaseSession($voter->fresh());
            $this->voterSessions->markBallotCompleted();
            $request->session()->forget(['voter_id', 'current_position_index']);

            return view('voting.thank-you');
        }

        $currentPosition = $positions[$index];
        $candidates = Candidate::query()
            ->where('position_id', $currentPosition->id)
            ->orderBy('ballot_position')
            ->get();

        return view('voting.portal', [
            'voter' => $voter,
            'currentPosition' => $currentPosition,
            'candidates' => $candidates,
            'settings' => $settings,
        ]);
    }

    public function store(Request $request): RedirectResponse|View
    {
        $voterId = (int) $request->session()->get('voter_id');
        $voter = Voter::findOrFail($voterId);

        if ($voter->has_voted) {
            return $this->redirectAlreadyCompleted($request, $voter);
        }

        $settings = ElectionSetting::current();

        $positions = Position::query()->orderBy('id')->get();
        $index = (int) $request->session()->get('current_position_index', 0);

        if ($positions->isEmpty()) {
            $this->voterSessions->releaseSession($voter);
            $request->session()->forget(['voter_id', 'current_position_index']);

            return redirect()->route('vote.login');
        }

        if ($index >= $positions->count()) {
            return redirect()->route('vote.portal');
        }

        $currentPosition = $positions[$index];

        $request->validate([
            'candidates' => [
                'required',
                'array',
                'min:'.$settings->min_selections,
                'max:'.$settings->max_selections,
            ],
            'candidates.*' => ['integer', 'distinct', 'exists:candidates,id'],
        ], [
            'candidates.min' => 'Select at least '.$settings->min_selections.' nominee(s).',
            'candidates.max' => 'You may select at most '.$settings->max_selections.' nominee(s).',
        ]);

        $candidateIds = collect($request->input('candidates', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $exists = Vote::where('voter_id', $voterId)
            ->where('position_id', $currentPosition->id)
            ->exists();

        if ($exists) {
            return view('voting.already-voted', ['positionName' => $currentPosition->name]);
        }

        $validCount = Candidate::query()
            ->where('position_id', $currentPosition->id)
            ->whereIn('id', $candidateIds)
            ->count();

        if ($validCount !== $candidateIds->count()) {
            return view('voting.invalid-selection');
        }

        DB::transaction(function () use ($voterId, $currentPosition, $candidateIds) {
            foreach ($candidateIds as $candidateId) {
                Vote::create([
                    'voter_id' => $voterId,
                    'candidate_id' => $candidateId,
                    'position_id' => $currentPosition->id,
                ]);
            }
        });

        $request->session()->put('current_position_index', $index + 1);

        return redirect()->route('vote.portal');
    }

    private function redirectAlreadyCompleted(Request $request, Voter $voter): RedirectResponse
    {
        $this->voterSessions->releaseSession($voter);
        $request->session()->forget(['voter_id', 'current_position_index']);

        return redirect()
            ->route('vote.login')
            ->with('already_voted', true);
    }
}
