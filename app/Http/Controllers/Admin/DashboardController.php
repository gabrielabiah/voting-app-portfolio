<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\Vote;
use App\Models\Voter;
use App\Services\DashboardMetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetricsService $metricsService): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'total_voters' => Voter::count(),
                'tokens_verified' => Voter::where('activated', true)->count(),
                'total_votes' => Vote::count(),
                'total_candidates' => Candidate::count(),
            ],
            'metrics' => $metricsService->build(),
        ]);
    }
}
