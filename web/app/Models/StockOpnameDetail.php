<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameDetail extends Model
{
    protected $table = 'stock_opname_detail';
    protected $primaryKey = 'id_opname_detail';
    public $timestamps = false;

    protected $fillable = [
        'id_transaksi', 'id_barang', 'id_detail_transaksi', 'saldo_sistem', 'jumlah_fisik',
        'satuan_snapshot', 'counted_by', 'counted_at', 'alasan',
    ];

    protected function casts(): array
    {
        return ['saldo_sistem' => 'decimal:3', 'jumlah_fisik' => 'decimal:3', 'counted_at' => 'datetime'];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function dihitungOleh(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'counted_by', 'id_user');
    }
}
