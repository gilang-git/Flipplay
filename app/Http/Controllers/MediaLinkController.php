<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaLinkResource;
use App\Models\Media;
use App\Models\MediaLink;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * MediaLinkController: tautan berbagi media.
 *
 * Fitur:
 * 1. Pengguna membuat tautan berbagi untuk media tertentu (butuh login).
 * 2. Pengguna melihat daftar tautan miliknya + judul media + waktu kedaluwarsa.
 *    Tautan yang sudah kedaluwarsa tetap tampil sampai dicabut.
 * 3. Siapa pun yang punya tautan bisa lihat info media tanpa login.
 * 4. Pengguna bisa mencabut tautan miliknya (tidak bisa dibuka lagi).
 *
 * Aturan bisnis:
 * - Token acak minimal 20 karakter, dibuat backend.
 * - Tautan berlaku 24 jam, kedaluwarsa dihitung backend.
 * - Tautan kedaluwarsa / dicabut / tidak ada -> 404, tanpa data media.
 * - Respons tautan publik hanya berisi data media (tanpa nama/email/id pembuat).
 * - Pengguna hanya bisa lihat & cabut tautan miliknya sendiri.
 */
class MediaLinkController extends Controller
{
    /**
     * Buat tautan berbagi untuk satu media. Butuh login.
     * POST /api/media/{media}/links
     */
    public function store(Request $request, Media $media)
    {
        // Pengguna yang login diambil dari JWT (auth:api), bukan dari request.
        // Tautan dimiliki User (pemilik akun), bukan profil Pengguna.
        $user = $request->user();

        // Token acak 32 karakter dibuat backend, bukan dikirim frontend.
        $link = MediaLink::create([
            'token' => Str::random(32),
            // Relasi ke pengguna diisi dari user yang sedang terautentikasi.
            'pengguna_id' => $user->pengguna()->firstOrCreate(['name' => $user->name])->id,
            'media_id' => $media->id,
            // Kedaluwarsa 24 jam sekarang, dihitung backend.
            'expires_at' => now()->addDay(),
        ]);

        return (new MediaLinkResource($link->load('media')))->response()->setStatusCode(201);
    }

    /**
     * Daftar tautan milik pengguna yang sedang login.
     * Termasuk yang sudah kedaluwarsa (tetap tampil sampai dicabut).
     * GET /api/media-links
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $pengguna = $user->pengguna()->firstOrCreate(['name' => $user->name]);

        // Hanya tautan milik sendiri (bukan tautan orang lain).
        $links = $pengguna->mediaLinks()->with('media')->latest('id')->get();

        return response()->json([
            'data' => MediaLinkResource::collection($links),
            'meta' => ['total' => $links->count()],
        ]);
    }

    /**
     * Buka tautan publik: siapa pun yang punya token bisa lihat info media.
     * Tidak butuh login (route di luar middleware auth:api).
     * GET /api/share/{token}
     */
    public function show(string $token)
    {
        // Cari berdasarkan token. Tidak ditemukan -> 404 tanpa detail.
        $link = MediaLink::with('media')->where('token', $token)->first();

        // Kedaluwarsa / dicabut / tidak ditemukan -> 404 yang sama,
        // tanpa membocorkan data media apa pun.
        if (! $link || ! $link->isActive()) {
            return response()->json([
                'message' => 'Tautan tidak tersedia atau sudah tidak berlaku.',
            ], 404);
        }

        // Respons hanya memuat data media (judul, jenis, cover), tanpa
        // nama/email/id pembuat tautan.
        return response()->json([
            'data' => [
                'title' => $link->media->title,
                'type' => $link->media->type,
                'genre' => $link->media->genre,
                'release_year' => $link->media->release_year,
                'description' => $link->media->description,
                'thumbnail_url' => $link->media->thumbnail_path
                    ? asset('storage/' . $link->media->thumbnail_path)
                    : null,
            ],
        ]);
    }

    /**
     * Cabut tautan milik sendiri. Setelah dicabut, tautan tidak bisa dibuka lagi
     * tapi tetap muncul di daftar (dengan status revoked).
     * DELETE /api/media-links/{link}
     */
    public function destroy(Request $request, MediaLink $link)
    {
        // Hanya pemilik tautan yang bisa mencabut.
        $user = $request->user();
        $pengguna = $user->pengguna()->firstOrCreate(['name' => $user->name]);

        if ($link->pengguna_id !== $pengguna->id) {
            return response()->json([
                'message' => 'Anda hanya dapat mencabut tautan milik sendiri.',
            ], 403);
        }

        // Idempoten: cabut kedua kalinya tetap sukses, tidak error.
        if ($link->revoked_at === null) {
            $link->update(['revoked_at' => now()]);
        }

        return response()->json(['message' => 'Tautan berhasil dicabut.']);
    }
}
