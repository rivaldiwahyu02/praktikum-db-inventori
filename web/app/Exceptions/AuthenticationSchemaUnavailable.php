<?php

namespace App\Exceptions;

use RuntimeException;

class AuthenticationSchemaUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Autentikasi belum tersedia karena skema akun belum disiapkan.');
    }
}
