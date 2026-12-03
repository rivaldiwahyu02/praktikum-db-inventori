<?php

namespace App\Services;

use App\Exceptions\StockPostingDisabled;

/**
 * Stock-writing is deliberately unavailable until the approved schema and trigger cutover.
 */
class StockService
{
    public function assertPostingEnabled(): never
    {
        throw new StockPostingDisabled();
    }
}
