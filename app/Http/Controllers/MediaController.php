<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Http\Resources\MediaResource;
use Illuminate\Http\Request;

/**
 * Katalog publik FlipPlay (read-only). Operasi tulis dipindah ke Creator Studio
 * (StudioMediaController) yang hanya dapat diakses role creator.
 */
class MediaController extends Controller
{
    /**
     * Menampilkan seluruh media, dengan opsi pencarian berdasarkan judul.
     * Contoh: GET /api/media?search=batman
     */
    public function index(Request $request)
    {
        $media = Media::with('pengguna', 'creator')
            ->when($request->query('search'), function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate(10);

        return response()->json([
            'data' => MediaResource::collection($media->items()),
            'meta' => [
                'current_page' => $media->currentPage(),
                'last_page' => $media->lastPage(),
                'per_page' => $media->perPage(),
                'total' => $media->total(),
            ],
        ]);
    }

    // Route Model Binding: Laravel otomatis mencari Media berdasarkan ID di URL
    public function show(Media $medium)
    {
        return new MediaResource($medium->load('pengguna', 'creator'));
    }
}
