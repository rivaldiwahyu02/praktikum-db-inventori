<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $hidden = ['payload_hash'];
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    public $timestamps = false;

    protected $fillable = [
        'nomor_transaksi',
        'tanggal',
        'jenis',
        'id_user',
        'keterangan',
        'alasan',
        'id_transaksi_asal',
        'status_posting',
        'posted_at',
        'posted_by',
        'payload_hash',
        'created_at',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    public function transaksiAsal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'id_transaksi_asal', 'id_transaksi');
    }

    public function stockOpnameDetails(): HasMany
    {
        return $this->hasMany(StockOpnameDetail::class, 'id_transaksi', 'id_transaksi');
    }
}
