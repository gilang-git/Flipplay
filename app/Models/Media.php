<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = ['title', 'type', 'genre', 'release_year', 'description', 'thumbnail_path'];

    protected $casts = [
        'release_year' => 'integer',
    ];

    /**
     * Relasi: satu Media bisa dikoleksi oleh banyak Pengguna (belongsToMany)
     */
    public function pengguna()
    {
        return $this->belongsToMany(Pengguna::class, 'media_pengguna');
    }

    /**
     * Relasi: setiap Media dimiliki oleh satu creator (belongsTo)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * Relasi: satu Media bisa punya banyak tautan berbagi (hasMany).
     */
    public function mediaLinks()
    {
        return $this->hasMany(MediaLink::class);
    }
}
