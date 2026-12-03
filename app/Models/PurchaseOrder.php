<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrder extends Model
{
    protected $table = 'purchase_order';

    public $timestamps = false;

    protected $fillable = [
        'no_po',
        'pemasok_id',
        'kode_barang',
        'jumlah_order',
        'tanggal',
        'status',
        'dibuat_oleh',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_order' => 'integer',
            'tanggal' => 'date',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class, 'pemasok_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }
}
