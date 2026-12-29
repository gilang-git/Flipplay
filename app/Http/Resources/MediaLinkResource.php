<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * MediaLinkResource: bentuk respons untuk daftar tautan milik pengguna.
 * Termasuk judul media, status aktif/kedaluwarsa/dicabut, dan waktu kedaluwarsa.
 */
class MediaLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'token' => $this->token,
            'share_url' => url('/share/' . $this->token),
            'media' => $this->whenLoaded('media', fn () => [
                'id' => $this->media->id,
                'title' => $this->media->title,
                'type' => $this->media->type,
                'thumbnail_url' => $this->media->thumbnail_path
                    ? asset('storage/' . $this->media->thumbnail_path)
                    : null,
            ]),
            'expires_at' => $this->expires_at->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
            // Status yang dipakai frontend: active / expired / revoked.
            'status' => $this->revoked_at !== null
                ? 'revoked'
                : ($this->expires_at->isFuture() ? 'active' : 'expired'),
        ];
    }
}
