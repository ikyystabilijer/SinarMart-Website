<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shift';

    public $timestamps = false;

    protected $fillable = [
        'kasir_id',
        'nama_shift',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'pengeluaran_laci',
        'keterangan_pengeluaran',
        'uang_fisik',
        'selisih',
        'terkunci',
        'catatan_klarifikasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'modal_awal' => 'float',
            'pengeluaran_laci' => 'float',
            'uang_fisik' => 'float',
            'selisih' => 'float',
            'terkunci' => 'boolean',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksis(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    public function isTerbuka(): bool
    {
        return $this->waktu_tutup === null && ! $this->terkunci;
    }
}
