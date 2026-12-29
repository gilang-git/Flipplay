<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MediaLink: tautan berbagi media.
 * Relasi: milik satu Pengguna, menunjuk satu Media.
 * Satu Media boleh punya banyak MediaLink (satu pengguna bisa buat banyak tautan).
 */
class MediaLink extends Model
{
    protected $fillable = ['token', 'pengguna_id', 'media_id', 'expires_at', 'revoked_at'];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    /**
     * Relasi: tautan ini milik satu Pengguna.
     */
    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class);
    }

    /**
     * Relasi: tautan ini menunjuk satu Media.
     */
    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    /**
     * Cek apakah tautan masih bisa dibuka (belum kedaluwarsa dan belum dicabut).
     * Taxuran bisnis: tautan berlaku 24 jam sejak dibuat, kecuali dicabut lebih awal.
     */
    public function isActive(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    /**
     * Scope: hanya tautan yang masih aktif.
     */
    public function scopeActive($query)
    {
        return $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }
}
