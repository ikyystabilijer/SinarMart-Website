<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    protected $table = 'retur';

    public $timestamps = false;

    protected $fillable = [
        'no_retur',
        'transaksi_id',
        'kode_barang',
        'jumlah',
        'alasan',
        'tindakan',
        'layak_jual',
        'status',
        'waktu_retur',
        'kerugian',
        'disetujui_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'layak_jual' => 'boolean',
            'waktu_retur' => 'datetime',
            'kerugian' => 'float',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }
}
