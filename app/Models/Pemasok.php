<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'kontak',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'pemasok_id');
    }

    public function penerimaans(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'pemasok_id');
    }
}
