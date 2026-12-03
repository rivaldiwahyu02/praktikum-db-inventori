<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailTransaksi extends Model
{
    protected $table = 'detail_transaksi';

    protected $primaryKey = 'id_detail';

    public $timestamps = false;

    protected $fillable = [
        'id_transaksi',
        'id_barang',
        'jumlah',
        'arah_stok',
        'id_detail_asal',
        'satuan_snapshot',
        'kode_barang_snapshot',
        'nama_barang_snapshot',
        'kondisi_barang',
    ];

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'id_barang', 'id_barang');
    }

    public function detailAsal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_detail_asal', 'id_detail');
    }
}
