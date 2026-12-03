<?php

return [
    // Must be explicitly enabled only after a separately approved production cutover.
    'stock_posting_enabled' => (bool) env('INVENTORY_STOCK_POSTING_ENABLED', false),
];
