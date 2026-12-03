<?php

namespace App\Exceptions;

use RuntimeException;

class StockPostingDisabled extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pencatatan transaksi stok belum diaktifkan.');
    }
}
