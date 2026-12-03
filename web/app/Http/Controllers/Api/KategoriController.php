<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kategori\StoreKategoriRequest;
use App\Http\Requests\Kategori\UpdateKategoriRequest;
use App\Services\KategoriService;
use Illuminate\Http\JsonResponse;

class KategoriController extends Controller
{
    public function index(KategoriService $service): JsonResponse
    {
        return response()->json(['data' => $service->all()]);
    }

    public function store(StoreKategoriRequest $request, KategoriService $service): JsonResponse
    {
        return response()->json(['data' => $service->create($request->validated())], 201);
    }

    public function update(UpdateKategoriRequest $request, int $id, KategoriService $service): JsonResponse
    {
        return response()->json(['data' => $service->update($id, $request->validated())]);
    }
}
