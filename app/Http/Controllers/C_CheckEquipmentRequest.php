<?php

namespace App\Http\Controllers;

use App\Models\EquipmentRequest;
use Illuminate\Http\JsonResponse;

class C_CheckEquipmentRequest extends Controller
{
    /**
     * Return whether there are equipment requests awaiting government review.
     */
    public function check(): JsonResponse
    {
        $hasPendingRequests = EquipmentRequest::query()
            ->where('is_approved', 'process')
            ->exists();

        return response()->json($hasPendingRequests);
    }
}
