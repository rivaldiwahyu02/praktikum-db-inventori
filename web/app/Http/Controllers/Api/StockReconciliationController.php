<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StockReconciliationService;
use Illuminate\Http\JsonResponse;

class StockReconciliationController extends Controller
{
    public function __invoke(StockReconciliationService $service): JsonResponse
    {
        return response()->json($service->report());
    }
}
