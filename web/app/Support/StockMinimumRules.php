<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class StockMinimumRules
{
    public static function forUnit(string $unit): array
    {
        $isDecimalSchema = Schema::getColumnType('barang', 'stok_minimum') === 'decimal';
        if ($isDecimalSchema && in_array(mb_strtolower($unit), ['kg', 'liter'], true)) {
            return ['required', 'string', 'numeric', 'decimal:0,3', 'min:0', 'max:999999999.999'];
        }

        return ['required', 'string', 'integer', 'min:0', 'max:2147483647'];
    }
}
