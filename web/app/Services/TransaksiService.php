<?php

namespace App\Services;

use App\Models\Pengguna;

class TransaksiService
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    /**
     * Placeholder for the future atomic posting workflow. It performs no writes today.
     */
    public function create(array $validatedPayload, Pengguna $actor): never
    {
        // Keep actor/payload in the signature so the later transaction boundary is explicit.
        unset($validatedPayload, $actor);

        $this->stockService->assertPostingEnabled();
    }
}
