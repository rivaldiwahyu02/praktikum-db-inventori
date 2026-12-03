<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaksi\StoreTransaksiRequest;
use App\Services\TransaksiService;
use Illuminate\Http\JsonResponse;

class TransaksiController extends Controller
{
    public function store(StoreTransaksiRequest $request, TransaksiService $service): JsonResponse
    {
        $service->create($request->validated(), $request->user());

        // TransactionService deliberately throws until a reviewed trigger cutover is complete.
        return response()->json(['message' => 'Tidak dapat membuat transaksi.'], 503);
    }
}
