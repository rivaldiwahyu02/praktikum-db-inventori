<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\StoreTransaksiRequest;
use App\Http\Requests\Transaksi\StartStocktakeRequest;
use App\Http\Requests\Transaksi\SubmitStocktakeCountsRequest;
use App\Services\TransaksiService;
use App\Services\StocktakeService;
use Illuminate\Http\JsonResponse;

class TransaksiController extends Controller
{
    public function index(\Illuminate\Http\Request $request, TransaksiService $service): JsonResponse
    {
        return response()->json($service->paginate($request->only(['jenis', 'status_posting', 'search', 'from', 'to', 'per_page'])));
    }

    public function show(int $id, TransaksiService $service): JsonResponse
    {
        return response()->json(['data' => $service->find($id)]);
    }

    public function store(StoreTransaksiRequest $request, TransaksiService $service): JsonResponse
    {
        $result = $service->create($request->validated(), $request->user());
        return response()->json(['data' => $result], 201);
    }

    public function post(int $id, \Illuminate\Http\Request $request, TransaksiService $service, StocktakeService $stocktake): JsonResponse
    {
        if ($service->find($id)->jenis === 'PENYESUAIAN') {
            return response()->json(['data' => $stocktake->post($id, $request->user())]);
        }
        return response()->json(['data' => $service->post($id, $request->user())]);
    }

    public function startStocktake(StartStocktakeRequest $request, StocktakeService $service): JsonResponse
    {
        return response()->json(['data' => $service->start($request->validated(), $request->user())], 201);
    }

    public function submitStocktakeCounts(int $id, SubmitStocktakeCountsRequest $request, StocktakeService $service): JsonResponse
    {
        return response()->json(['data' => $service->submitCounts($id, $request->validated(), $request->user())]);
    }

    public function cancelDraft(int $id, \Illuminate\Http\Request $request, TransaksiService $service): JsonResponse
    {
        return response()->json(['data' => $service->cancelDraft($id, $request->user())]);
    }
}
