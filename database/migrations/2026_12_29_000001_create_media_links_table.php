<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media_links', function (Blueprint $table) {
            $table->id();
            // Token acak minimal 20 karakter, dibuat backend (Str::random(32)).
            $table->string('token', 64)->unique();
            // Relasi ke pengguna pembuat tautan (wajib, tautan milik satu pengguna).
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            // Relasi ke media yang dibagikan. Satu media boleh punya banyak tautan.
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            // Waktu kedaluwarsa ditentukan backend saat create (now + 24 jam).
            $table->timestamp('expires_at');
            // Tautan yang dicabut tidak bisa dibuka lagi, tapi tetap tampil di daftar.
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['pengguna_id', 'media_id']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_links');
    }
};
