<?php

namespace App\Exceptions;

use RuntimeException;

class InventorySchemaUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Metadata transaksi inventori belum tersedia untuk rekonsiliasi.');
    }
}
