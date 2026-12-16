<?php

namespace App\Http\Controllers;

use App\Services\NameCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NameCheckController extends Controller
{
    /**
     * Soft awareness check for the "Nama pembayar" field; never blocks submission.
     */
    public function __invoke(Request $request, NameCheckService $service): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);

        return response()->json(['plausible' => $service->looksLikeRealName($validated['name'])]);
    }
}
