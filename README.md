# FlipPlay: Frontend, Dokumentasi & Deployment

Demo Modul 6 Pemrograman Web, Laboratorium Informatika UMM.

FlipPlay adalah platform hiburan digital berisi film dan serial. Project ini melanjutkan API FlipPlay dari Demo Modul 5 (autentikasi JWT, role `user` dan `creator`, Creator Studio, upload thumbnail, CORS) dan menghubungkannya dengan frontend JavaScript murni:

- Pengunjung dan user melihat katalog konten di halaman utama.
- User mendaftar dan login. Menu Creator Studio tidak ditampilkan untuk role user.
- Creator menambah, mengubah, dan menghapus konten miliknya, termasuk mengunggah thumbnail.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2+, MySQL (XAMPP), JWT (`php-open-source-saver/jwt-auth`) |
| Frontend | HTML, CSS, JavaScript murni di folder `public/` (tanpa framework dan tanpa build) |
| Pengujian | Postman/Newman, PHPUnit |

## Struktur folder

Backend dan frontend berada dalam satu project Laravel. Frontend berupa file statis di `public/`, sehingga dilayani oleh server Laravel yang sama dengan API (satu alamat, tanpa CORS).

```
app/Http/Controllers/          AuthController, MediaController (katalog), StudioMediaController (Creator Studio)
app/Http/Middleware/           CheckRole (middleware role:creator)
app/Http/Requests/             Validasi register, login, dan konten
config/cors.php                allowed_origins, hanya dipakai jika frontend di-hosting terpisah
database/seeders/              Akun demo user dan creator
routes/api.php                 Endpoint REST API (/api/...)
routes/web.php                 Route / mengembalikan public/index.html
public/                        Frontend
  index.html                   Katalog FlipPlay (halaman utama)
  login.html, register.html    Login dan daftar akun
  studio.html                  Creator Studio (khusus creator, dijaga route guard)
  css/style.css
  js/config.js                 API_BASE_URL, satu-satunya tempat base URL API
  js/api.js                    apiFetch(), login(), logout(), handleExpiredSession(), helper sesi
  js/guard.js                  Route guard Creator Studio
  js/nav.js                    Menu sesuai status login dan role
  js/form.js                   Error per field dan loading state tombol
  js/media.js                  Komponen thumbnail, label jenis, paginasi
  js/catalog.js                GET katalog, pencarian, paginasi
  js/studio.js                 Tambah, ubah, hapus konten dengan FormData
  js/login.js, js/register.js
postman/                       File gambar untuk request upload di Postman
FlipPlay.postman_collection.json
.env.example
API.md                         Dokumentasi endpoint API
```

## Instalasi

Kebutuhan: PHP 8.2+, Composer, MySQL (XAMPP).

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Nyalakan MySQL di XAMPP, buat database `flipplay_modul6` (phpMyAdmin atau `CREATE DATABASE flipplay_modul6;`), lalu:

```bash
php artisan migrate --seed
php artisan storage:link
```

## Menjalankan

Cukup satu server untuk frontend dan API:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Buka http://127.0.0.1:8000. API tersedia di http://127.0.0.1:8000/api.

## Akun demo

Dibuat oleh `php artisan migrate --seed`:

| Role | Email | Password |
|---|---|---|
| user | `test@example.com` | `password` |
| creator | `creator@flipplay.com` | `creator123` |
| creator | `creator2@flipplay.com` | `creator123` |

Akun dari halaman Daftar selalu ber-role user. Akun creator hanya dibuat lewat seeder.

## Konfigurasi

| Yang diatur | Lokasi |
|---|---|
| Base URL API frontend | `public/js/config.js` (`API_BASE_URL = '/api'`). Karena frontend dan API satu alamat, cukup path relatif. Jika frontend di-hosting terpisah, isi dengan URL lengkap backend, misalnya `https://flipplay.up.railway.app/api`. |
| Environment | `.env`, disalin dari `.env.example`. File `.env` tidak ikut di-commit (`.gitignore`). |
| CORS | Tidak diperlukan selama frontend dibuka dari server Laravel. Jika frontend dijalankan terpisah (Live Server port 5500 atau Vercel), alamatnya harus ada di `allowed_origins` pada `config/cors.php`, lalu jalankan `php artisan config:clear`. |

Error "Tidak dapat terhubung ke server" di frontend berarti server Laravel belum berjalan.

## Fitur frontend

| Ketentuan | Implementasi |
|---|---|
| Register dan login | `register.html` dan `login.html`. Setelah daftar, akun langsung login. |
| Menyimpan token dan role | `saveSession()` di `js/api.js` menyimpan `token`, `userRole`, `userName` ke `localStorage`. |
| Token di protected route | `apiFetch()` menambahkan `Authorization: Bearer <token>` di setiap request. |
| Logout | `logout()` memanggil `POST /auth/logout`, lalu menghapus token di blok `finally` meskipun request gagal. |
| Menu sesuai role | `js/nav.js` menampilkan link Creator Studio hanya untuk role creator. |
| Route guard | `js/guard.js` dimuat di `<head>` `studio.html`. Tanpa login atau dengan role user, pengguna dialihkan ke `login.html` dengan pesan. Guard juga berjalan saat halaman dibuka lewat tombol Back. |
| 401 | `apiFetch()` memanggil `handleExpiredSession()`: sesi lokal dihapus, pengguna dikembalikan ke login dengan pesan sesi berakhir. |
| 403 | Creator Studio menampilkan pesan "Akses ditolak (403)" dan menonaktifkan form, tanpa crash. |
| Katalog | `index.html` mengambil `GET /media` dengan pencarian dan paginasi. Konten terbaru tampil paling atas. |
| Tambah, ubah, hapus | `studio.html`. Ubah memakai `POST` + `_method=PATCH`, hapus memakai konfirmasi. |
| Upload FormData | Form dikirim sebagai `FormData` tanpa header `Content-Type` manual. Pratinjau gambar tampil sebelum upload. |
| URL file | Thumbnail di katalog dan Studio memakai `thumbnail_url` dari API. Studio juga menampilkan link "Buka file thumbnail". |
| Loading dan error | Setiap fetch menampilkan status memuat, tombol submit dinonaktifkan selama request, error validasi 422 tampil per field, error jaringan tampil dengan tombol Coba lagi. |
| Tautan berbagi | Katalog (login) menampilkan tombol "Buat tautan" per media. Token acak 32 karakter dan kedaluwarsa 24 jam dibuat backend. Daftar tautan milik sendiri tampil di bagian "Tautan berbagi" di `index.html` (termasuk yang kedaluwarsa, sampai dicabut). Buka tautan publik tanpa login lewat `share.html` atau `GET /api/share/{token}`. Cabut lewat tombol "Cabut" di daftar. |

## Alur demo

1. Daftar akun baru di halaman Daftar. Halaman utama menampilkan katalog, menu Creator Studio tidak ada.
2. Buka http://127.0.0.1:8000/studio.html langsung: dialihkan ke login dengan pesan role user.
3. Login sebagai `creator@flipplay.com`. Menu Creator Studio muncul.
4. Di Creator Studio klik Simpan Konten dengan form kosong: error tampil per field.
5. Isi form, pilih thumbnail (contoh: `postman/thumbnail.png`), simpan. Konten tampil di daftar Studio dan paling atas di katalog. Klik "Buka file thumbnail" untuk membuka URL file dari API.
6. Edit atau hapus konten.
7. DevTools > Application > Local Storage: hapus `token`, lalu simpan konten. Pengguna dikembalikan ke login dengan pesan sesi berakhir.
8. Login lagi, lalu Logout. Membuka Creator Studio dialihkan ke login, dan token lama ditolak server (`401`).

## Dokumentasi API dan Postman

- Daftar endpoint lengkap (method, endpoint, auth, role, deskripsi): [API.md](API.md).
- Postman: import `FlipPlay.postman_collection.json`, lalu jalankan dengan Collection Runner secara berurutan setelah `php artisan migrate:fresh --seed` (70 request, skenario berhasil dan gagal, termasuk tautan berbagi dan preflight CORS untuk frontend terpisah). Token dan ID disimpan otomatis ke collection variables. Request upload memakai file di `postman/`; jika Postman tidak menemukan file, pilih ulang di tab Body.
- Feature test: `php vendor/bin/phpunit`.
