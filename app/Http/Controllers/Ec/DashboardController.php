<?php

namespace App\Http\Controllers\Ec;

use App\Http\Controllers\Controller;
use App\Models\Vote;
use App\Models\Voter;
use App\Services\DashboardMetricsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardMetricsService $metricsService): View
    {
        return view('ec.dashboard', [
            'stats' => [
                'total_voters' => Voter::count(),
                'total_votes' => Vote::count(),
                'total_voted_tokens' => Voter::where('has_voted', true)->count(),
                'total_activated_tokens' => Voter::where('activated', true)->count(),
                'total_remaining_tokens' => Voter::where('activated', false)->count(),
            ],
            'metrics' => $metricsService->build(),
        ]);
    }
}
