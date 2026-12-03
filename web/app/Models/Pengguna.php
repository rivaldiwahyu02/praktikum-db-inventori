<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $primaryKey = 'id_user';

    public $timestamps = false;

    protected $hidden = [
        'password_hash',
        'activation_token_hash',
    ];

    protected $fillable = [
        'nama_lengkap',
        'username',
        'role',
    ];

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_user', 'id_user');
    }
}
