<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Barang\StoreBarangRequest;
use App\Http\Requests\Barang\UpdateBarangRequest;
use App\Services\BarangService;
use Illuminate\Http\JsonResponse;

class BarangController extends Controller
{
    public function index(BarangService $service): JsonResponse
    {
        return response()->json(['data' => $service->all()]);
    }

    public function store(StoreBarangRequest $request, BarangService $service): JsonResponse
    {
        return response()->json(['data' => $service->create($request->validated())], 201);
    }

    public function update(UpdateBarangRequest $request, int $id, BarangService $service): JsonResponse
    {
        return response()->json(['data' => $service->update($id, $request->validated())]);
    }
}
