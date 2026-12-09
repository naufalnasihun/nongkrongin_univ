<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    public const TIPE_NOMINAL = 'nominal';

    public const TIPE_PERSEN = 'persen';

    public const TIPES = [self::TIPE_NOMINAL, self::TIPE_PERSEN];

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'nilai',
        'min_belanja',
        'maks_diskon',
        'kuota',
        'aktif',
        'mulai_at',
        'berakhir_at',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'min_belanja' => 'decimal:2',
        'maks_diskon' => 'decimal:2',
        'aktif' => 'boolean',
        'mulai_at' => 'datetime',
        'berakhir_at' => 'datetime',
    ];

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    /** Voucher yang sedang bisa dipakai (aktif + dalam periode). */
    public function scopeTersedia(Builder $query): Builder
    {
        $now = now();

        return $query->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('mulai_at')->orWhere('mulai_at', '<=', $now))
            ->where(fn ($q) => $q->whereNull('berakhir_at')->orWhere('berakhir_at', '>=', $now));
    }

    public function scopeKode(Builder $query, string $kode): Builder
    {
        return $query->where('kode', strtoupper(trim($kode)));
    }

    public function masihAdaKuota(): bool
    {
        if ($this->kuota === null) {
            return true;
        }

        return $this->usages()->count() < $this->kuota;
    }

    /** Hitung nominal diskon untuk subtotal tertentu. */
    public function hitungDiskon(float $subtotal): float
    {
        $diskon = $this->tipe === self::TIPE_PERSEN
            ? $subtotal * ((float) $this->nilai / 100)
            : (float) $this->nilai;

        if ($this->maks_diskon !== null) {
            $diskon = min($diskon, (float) $this->maks_diskon);
        }

        return max(0, min($diskon, $subtotal));
    }
}
