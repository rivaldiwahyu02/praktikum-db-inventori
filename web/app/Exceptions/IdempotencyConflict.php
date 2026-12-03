<?php

namespace App\Exceptions;

use RuntimeException;

class IdempotencyConflict extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Nomor transaksi sudah dipakai untuk payload yang berbeda.');
    }
}
