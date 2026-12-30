<?php

namespace App\Http\Controllers\Voting;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class VoterSessionKeepaliveController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }
}
