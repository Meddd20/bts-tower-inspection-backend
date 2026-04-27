<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Inspection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function last(Request $request): JsonResponse
    {
        $lastUpdated = Inspection::where('assigned_to', $request->user()->id)
            ->max('updated_at');

        return response()->json([
            'data' => [
                'last_updated_at' => $lastUpdated
                    ? \Carbon\Carbon::parse($lastUpdated)->toIso8601String()
                    : null,
            ],
        ]);
    }
}
