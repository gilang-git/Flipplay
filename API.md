# Dokumentasi Endpoint API FlipPlay

Base URL lokal: `http://127.0.0.1:8000/api`

- **Auth**: `Ya (Bearer)` berarti request wajib membawa header `Authorization: Bearer <token>` dari respons login.
- **Role**: role yang diizinkan. Tanpa token membalas `401`, role yang tidak berhak membalas `403`.
- Semua respons berformat JSON. Error validasi membalas `422` dengan bentuk `{ "message": "...", "errors": { "field": ["pesan"] } }`.

## Autentikasi

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/auth/register` | Tidak | Publik | Mendaftarkan akun baru. Body JSON `name`, `email`, `password` (min. 8). Akun baru selalu ber-role `user`, field `role` diabaikan. |
| POST | `/auth/login` | Tidak | Publik | Login. Body JSON `email`, `password`. Mengembalikan `token`, `token_type`, `expires_in`, dan `user` (termasuk `role`). Kredensial salah membalas `401`. |
| GET | `/auth/me` | Ya (Bearer) | user, creator | Menampilkan profil pengguna yang sedang login. |
| POST | `/auth/logout` | Ya (Bearer) | user, creator | Mengakhiri sesi. Token dimasukkan ke blacklist sehingga tidak bisa dipakai lagi (`401`). |

## Katalog publik

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| GET | `/media?page={n}&search={judul}` | Tidak | Publik | Daftar konten FlipPlay, terbaru lebih dulu, 10 per halaman. `search` memfilter judul. Respons berisi `data` dan `meta` (`current_page`, `last_page`, `per_page`, `total`). |
| GET | `/media/{id}` | Tidak | Publik | Detail satu konten. `404` jika tidak ditemukan. |

## Creator Studio

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| GET | `/studio/media?page={n}` | Ya (Bearer) | creator | Daftar konten milik creator yang login, terbaru lebih dulu. |
| POST | `/studio/media` | Ya (Bearer) | creator | Menambah konten. Body `multipart/form-data`: `title` (unik), `type` (`movie`/`series`), `genre`, `release_year` (min. 1900), `description` (opsional), `thumbnail` (opsional, JPG/PNG/WEBP, maks. 2 MB). Membalas `201` dengan `thumbnail_url`. |
| GET | `/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Detail konten milik sendiri. Konten creator lain membalas `403`. |
| POST | `/studio/media/{id}` + field `_method=PATCH` | Ya (Bearer) | creator (pemilik) | Mengubah konten beserta thumbnail (method spoofing, karena PHP tidak membaca body multipart pada PATCH). Field yang dikirim tidak boleh kosong. Thumbnail lama dihapus saat diganti. |
| PATCH | `/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Mengubah konten tanpa file (body JSON). |
| DELETE | `/studio/media/{id}` | Ya (Bearer) | creator (pemilik) | Menghapus konten beserta file thumbnail-nya. |

## Pengguna & koleksi

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| GET | `/pengguna` | Ya (Bearer) | user, creator | Daftar profil pengguna beserta koleksinya (paginasi). |
| POST | `/pengguna` | Ya (Bearer) | user, creator | Menambah profil pengguna. |
| GET | `/pengguna/{id}` | Ya (Bearer) | user, creator | Detail profil pengguna dan koleksi media. |
| PATCH | `/pengguna/{id}` | Ya (Bearer) | user, creator | Mengubah profil pengguna. |
| DELETE | `/pengguna/{id}` | Ya (Bearer) | user, creator | Menghapus profil pengguna. |
| POST | `/pengguna/{id}/koleksi` | Ya (Bearer) | user, creator | Menambah media ke koleksi. Body `media_id`. Media yang sudah ada membalas `409`. |
| DELETE | `/pengguna/{id}/koleksi/{media_id}` | Ya (Bearer) | user, creator | Menghapus media dari koleksi. `404` jika media tidak ada di koleksi. |

## Tautan berbagi

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/media/{media}/links` | Ya (Bearer) | user, creator | Membuat tautan berbagi untuk satu media. Token acak 32 karakter dibuat backend, `expires_at` = sekarang + 24 jam. Membalas `201` dengan `token`, `share_url`, `media`, `expires_at`, `status`. |
| GET | `/media-links` | Ya (Bearer) | user, creator | Daftar tautan milik pengguna yang login, terbaru lebih dulu. Tautan kedaluwarsa dan dicabut tetap tampil. |
| DELETE | `/media-links/{id}` | Ya (Bearer) | user, creator (pemilik) | Mencabut tautan (mengisi `revoked_at`, bukan menghapus baris). Tautan milik pengguna lain membalas `403`. |
| GET | `/share/{token}` | Tidak | Publik | Membuka tautan tanpa login. Hanya memuat data media (`title`, `type`, `genre`, `release_year`, `description`, `thumbnail_url`), tanpa identitas pembuat. Token tidak ditemukan, kedaluwarsa, atau sudah dicabut membalas `404`. |

## File upload

File thumbnail disimpan di `storage/app/public/thumbnails` dan dapat dibuka lewat `thumbnail_url`, misalnya `http://127.0.0.1:8000/storage/thumbnails/<nama-file>.png`. URL ini membutuhkan `php artisan storage:link`.
