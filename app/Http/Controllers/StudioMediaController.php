<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Creator Studio: pengelolaan konten Media oleh role creator.
 * Setiap creator hanya dapat mengelola konten miliknya sendiri.
 */
class StudioMediaController extends Controller
{
    public function index(Request $request)
    {
        $media = $request->user()->media()->with('creator')->latest('id')->paginate(10);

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

    public function show(Request $request, Media $medium)
    {
        $this->ensureOwner($request, $medium);

        return new MediaResource($medium->load('creator', 'pengguna'));
    }

    public function store(StoreMediaRequest $request)
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = $request->user()->media()->create($data);

        return (new MediaResource($media->load('creator')))->response()->setStatusCode(201);
    }

    public function update(StoreMediaRequest $request, Media $medium)
    {
        $this->ensureOwner($request, $medium);

        $data = $request->safe()->except('thumbnail');
        $oldPath = $medium->thumbnail_path;

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $medium->update($data);

        if (isset($data['thumbnail_path']) && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return new MediaResource($medium->load('creator'));
    }

    public function destroy(Request $request, Media $medium)
    {
        $this->ensureOwner($request, $medium);

        $medium->delete();

        if ($medium->thumbnail_path) {
            Storage::disk('public')->delete($medium->thumbnail_path);
        }

        return response()->json(['message' => 'Konten berhasil dihapus']);
    }

    private function ensureOwner(Request $request, Media $medium): void
    {
        abort_unless($medium->creator_id === $request->user()->id, 403, 'Konten ini milik creator lain');
    }
}
