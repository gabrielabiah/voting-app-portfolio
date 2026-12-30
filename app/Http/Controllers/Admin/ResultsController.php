<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ElectionResultsService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ResultsController extends Controller
{
    public function index(ElectionResultsService $resultsService): View
    {
        return view('admin.results', [
            'results' => $resultsService->build(),
        ]);
    }

    public function feed(ElectionResultsService $resultsService): JsonResponse
    {
        return response()->json($resultsService->build());
    }
}
