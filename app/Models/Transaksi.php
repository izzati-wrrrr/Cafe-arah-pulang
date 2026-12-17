<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    public $timestamps = false;

    protected $fillable = [
        'no_transaksi',
        'id_pesanan',
        'id_pengguna',
        'total_bayar',
        'metode_bayar',
        'jumlah_dibayar',
        'kembalian',
        'waktu_transaksi',
        'catatan_koreksi',
    ];

    protected function casts(): array
    {
        return [
            'id_transaksi' => 'integer',
            'id_pesanan' => 'integer',
            'id_pengguna' => 'integer',
            'total_bayar' => 'integer',
            'jumlah_dibayar' => 'integer',
            'kembalian' => 'integer',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
