<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ElectionResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ResetController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.configuration.index');
    }

    public function store(Request $request, ElectionResetService $resetService): RedirectResponse
    {
        $data = $request->validate([
            'reset_type' => ['required', 'in:votes,full'],
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()
                ->withErrors(['password' => 'Incorrect admin password. The reset was not performed.'])
                ->withInput($request->except('password'));
        }

        if ($data['reset_type'] === 'votes') {
            $resetService->resetVotesAndActivations();

            return redirect()
                ->route('admin.configuration.index')
                ->with('status', 'All votes and voter activation codes have been cleared. Voters, candidates, and positions were kept.');
        }

        $resetService->resetAllElectionData();

        return redirect()
            ->route('admin.configuration.index')
            ->with('status', 'All election data has been cleared. Staff accounts were not affected.');
    }
}
