<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JejakPerubahan extends Model
{
    protected $table = 'jejak_perubahan';

    public $timestamps = false;

    protected $fillable = [
        'waktu',
        'pengguna_id',
        'tabel',
        'aksi',
        'nilai_lama',
        'nilai_baru',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }
}
