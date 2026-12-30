<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voter;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class VotedListController extends Controller
{
    public function index(): View
    {
        $rows = $this->votedTokensQuery()->get(['ref_number', 'activation_code', 'voted_at', 'voted_device']);

        return view('admin.voted-list', compact('rows'));
    }

    public function feed(): JsonResponse
    {
        $rows = $this->votedTokensQuery()->get(['ref_number', 'activation_code', 'voted_at', 'voted_device']);

        return response()->json([
            'rows' => $rows->map(function (Voter $row) {
                return [
                    'ref_number' => $row->ref_number,
                    'activation_code' => $row->activation_code,
                    'voted_at' => $row->voted_at?->format('F j, Y, g:i a') ?? '—',
                    'voted_device' => $row->voted_device ?? 'Unknown device',
                ];
            })->values(),
        ]);
    }

    private function votedTokensQuery()
    {
        return Voter::query()
            ->where('has_voted', true)
            ->orderByDesc('voted_at');
    }
}
