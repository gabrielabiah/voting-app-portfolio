<?php

namespace App\Http\Controllers\Ec;

use App\Http\Controllers\Controller;
use App\Services\ElectionResultsService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ResultsController extends Controller
{
    public function index(ElectionResultsService $resultsService): View
    {
        return view('ec.results', [
            'results' => $resultsService->build(),
        ]);
    }

    public function feed(ElectionResultsService $resultsService): JsonResponse
    {
        return response()->json($resultsService->build());
    }
}
