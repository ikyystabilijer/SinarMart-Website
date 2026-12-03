<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    public $timestamps = false;

    protected $fillable = [
        'no_transaksi',
        'kunci_idempoten',
        'shift_id',
        'waktu',
        'subtotal',
        'diskon',
        'total',
        'metode_bayar',
        'no_referensi',
        'nominal_bayar',
        'kembalian',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'subtotal' => 'float',
            'diskon' => 'float',
            'total' => 'float',
            'nominal_bayar' => 'float',
            'kembalian' => 'float',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id');
    }

    public function returs(): HasMany
    {
        return $this->hasMany(Retur::class, 'transaksi_id');
    }
}
