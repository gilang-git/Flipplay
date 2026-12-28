<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CreatorSeeder extends Seeder
{
    /**
     * Akun creator tidak bisa dibuat lewat register, sehingga dibuat di sini.
     * forceFill dipakai karena kolom role tidak ada di $fillable.
     */
    public function run(): void
    {
        $creators = [
            ['name' => 'Creator FlipPlay', 'email' => 'creator@flipplay.com'],
            ['name' => 'Creator Kedua', 'email' => 'creator2@flipplay.com'],
        ];

        foreach ($creators as $creator) {
            User::firstOrNew(['email' => $creator['email']])->forceFill([
                'name' => $creator['name'],
                'password' => 'creator123',
                'role' => 'creator',
            ])->save();
        }
    }
}
