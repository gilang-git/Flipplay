<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            // Creator pemilik konten. Nullable agar media lama dari Modul 4 tetap valid.
            $table->foreignId('creator_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            $table->string('thumbnail_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('creator_id');
            $table->dropColumn('thumbnail_path');
        });
    }
};
