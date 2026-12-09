<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesananMessage extends Model
{
    public const PERAN_CUSTOMER = 'customer';

    public const PERAN_KASIR = 'kasir';

    public const PERAN_ADMIN = 'admin';

    protected $fillable = [
        'pesanan_id',
        'user_id',
        'peran',
        'pesan',
        'dibaca_at',
    ];

    protected $casts = [
        'dibaca_at' => 'datetime',
    ];

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getNamaPengirimAttribute(): string
    {
        return $this->user?->name ?? ucfirst($this->peran);
    }
}
