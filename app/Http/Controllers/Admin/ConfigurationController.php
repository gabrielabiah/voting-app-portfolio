<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\ElectionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfigurationController extends Controller
{
    public function index(): View
    {
        return view('admin.configuration.index', [
            'settings' => ElectionSetting::current(),
            'themes' => config('themes.options'),
            'maxCandidatesPerPosition' => $this->maxCandidatesPerPosition(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxCandidates = $this->maxCandidatesPerPosition();
        $maxQualifyingSeats = $maxCandidates > 0 ? min(50, $maxCandidates) : 50;

        $data = $request->validate([
            'min_selections' => ['required', 'integer', 'min:1', 'max:50'],
            'max_selections' => ['required', 'integer', 'min:1', 'max:50', 'gte:min_selections'],
            'qualifying_seats' => [
                'required',
                'integer',
                'min:1',
                'max:'.$maxQualifyingSeats,
            ],
            'candidates_per_screen' => ['required', 'integer', 'min:1', 'max:50'],
            'candidate_name_font_size' => ['required', 'numeric', 'min:0.75', 'max:3'],
        ], [
            'qualifying_seats.max' => $maxCandidates > 0
                ? 'Qualifying seats cannot exceed the number of candidates on a position ('.$maxCandidates.').'
                : 'Qualifying seats cannot exceed 50.',
        ]);

        ElectionSetting::current()->update($data);

        return redirect()
            ->to(route('admin.configuration.index').'#ballot')
            ->with('status', 'Ballot configuration saved.');
    }

    public function storeTokens(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token_length' => ['required', 'integer', 'min:4', 'max:20'],
            'pin_length' => ['required', 'integer', 'min:4', 'max:10'],
            'token_card_pdf_columns' => ['required', 'integer', 'min:2', 'max:5'],
            'token_card_pdf_rows' => ['required', 'integer', 'min:3', 'max:10'],
        ]);

        ElectionSetting::current()->update($data);

        return redirect()
            ->to(route('admin.configuration.index').'#tokens')
            ->with('status', 'Token and PDF card settings saved.');
    }

    public function storeTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', 'string', Rule::in(array_keys(config('themes.options')))],
        ]);

        ElectionSetting::current()->update(['theme' => $data['theme']]);

        return redirect()
            ->to(route('admin.configuration.index').'#theme')
            ->with('status', 'System theme updated. Browse the app to preview the new colors.');
    }

    public function updateVotingSession(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['open', 'close'])],
        ]);

        $settings = ElectionSetting::current();

        if ($data['action'] === 'open') {
            $settings->update(['voting_status' => ElectionSetting::VOTING_ACTIVE]);

            return redirect()
                ->to(route('admin.configuration.index').'#voting-session')
                ->with('status', 'Voting session is now open. Voters can log in and cast their votes.');
        }

        if ($settings->voting_status !== ElectionSetting::VOTING_ACTIVE) {
            return redirect()
                ->to(route('admin.configuration.index').'#voting-session')
                ->withErrors(['voting_session' => 'Voting is not currently open, so it cannot be closed.']);
        }

        $settings->update(['voting_status' => ElectionSetting::VOTING_CLOSED]);

        return redirect()
            ->to(route('admin.configuration.index').'#voting-session')
            ->with('status', 'Voting session has been closed. Voters can no longer log in or submit votes.');
    }

    private function maxCandidatesPerPosition(): int
    {
        $max = Candidate::query()
            ->select('position_id', DB::raw('count(*) as candidate_count'))
            ->groupBy('position_id')
            ->orderByDesc('candidate_count')
            ->value('candidate_count');

        return (int) ($max ?? 0);
    }
}
