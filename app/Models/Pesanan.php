<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $timestamps = false;

    protected $fillable = [
        'no_pesanan',
        'nomor_meja_atau_nama',
        'id_pengguna',
        'status',
        'waktu_pesan',
    ];

    protected function casts(): array
    {
        return [
            'id_pesanan' => 'integer',
            'id_pengguna' => 'integer',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function transaksi(): HasOne
    {
        return $this->hasOne(Transaksi::class, 'id_pesanan', 'id_pesanan');
    }

    public function getTotalAttribute(): int
    {
        return (int) $this->details->sum(fn (DetailPesanan $d) => $d->jumlah * $d->harga_satuan);
    }
}
