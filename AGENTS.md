# Catatan proyek (Demo Modul 6 - FlipPlay)

Satu project Laravel 12: REST API FlipPlay (salinan Demo Modul 5, lanjutan demo Modul 4) sekaligus frontend HTML/CSS/JS murni di `public/` (`index.html`, `login.html`, `register.html`, `studio.html`, `css/`, `js/`). Route `/` di `routes/web.php` mengembalikan `public/index.html`. Base URL API: `public/js/config.js` (`/api`, same-origin); semua request lewat `apiFetch()` di `public/js/api.js`. Database: MySQL XAMPP, database `flipplay_modul6` (root tanpa password). MySQL XAMPP harus menyala. Database `flipplay` (Modul 4) dan `flipplay_modul5` (Modul 5) jangan dipakai.

## Lingkungan

`php` di PATH adalah php-wasm. PHPUnit 11.5.58 crash di php-wasm (`memory access out of bounds`), jadi test dan server memakai PHP XAMPP: `/Applications/XAMPP/bin/php`.

## Perintah

```bash
/Applications/XAMPP/bin/php vendor/bin/phpunit -c phpunit.xml --testdox      # test
/Applications/XAMPP/bin/php artisan migrate:fresh --seed                     # reset DB + akun creator
/Applications/XAMPP/bin/php -S 127.0.0.1:8000 -t public server.php           # server
php -d sys_temp_dir=/private/tmp ~/.local/bin/composer <perintah>            # composer
```

Postman collection dapat dijalankan dari CLI (server harus jalan):

```bash
cd /private/tmp && npx --yes newman@6.2.1 run "<path proyek>/FlipPlay.postman_collection.json"
```

## Catatan

- Test memakai SQLite `:memory:` (lihat `phpunit.xml`), jadi tidak menghapus data MySQL.

- `paragonie/sodium_compat_ext_sodium` dibutuhkan karena PHP di mesin ini tidak punya ekstensi sodium.
- Disk `local` di `config/filesystems.php` memakai `'serve' => false`; jika `true`, URL `/storage/...` untuk file yang sudah dihapus mengembalikan 403, bukan 404.
- Akun creator: `creator@flipplay.com` / `creator123` dan `creator2@flipplay.com` / `creator123`.
- Jika MySQL XAMPP mati (butuh sudo untuk menyalakan), server bisa dijalankan dengan SQLite sementara: set env `DB_CONNECTION=sqlite DB_DATABASE=/tmp/flipplay6.sqlite` (env proses menimpa `.env`), lalu `migrate:fresh --seed`.
- Frontend dan API satu origin, jadi CORS tidak dipakai saat dibuka dari server Laravel. `allowed_origins` (port 5500) hanya untuk jika frontend dijalankan terpisah.
- Tes E2E alur demo dengan Playwright memakai Google Chrome terpasang via `playwright-core` (dipasang di `/tmp/e2e`, bukan di repo).
