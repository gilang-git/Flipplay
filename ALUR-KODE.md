# FlipPlay — Catatan Alur Kode (persiapan UAP)

Peta cepat: file mana yang mengerjakan apa, dan urutan eksekusinya.

## Struktur file

```
public/
  index.html          Katalog publik (halaman utama)
  login.html          Form login
  register.html       Form daftar
  studio.html         Creator Studio (CRUD konten)
  css/style.css       Semua style (satu file, token di :root)
  js/
    config.js         API_BASE_URL (satu baris)
    api.js            apiFetch() — semua request HTTP + sesi login/logout
    form.js           Helper form: showFieldErrors, setBusy, showMessage
    media.js          Helper render: thumbnail, type tag, meta, pagination
    nav.js            Navigasi desktop/mobile + toggle menu + logout button
    guard.js          Pengecekan akses Creator Studio (dipanggil dari <head>)
    catalog.js        Logika halaman katalog (fetch + render kartu)
    login.js          Logika form login
    register.js       Logika form register
    studio.js         Logika CRUD Creator Studio
routes/api.php        Definisi semua endpoint REST
app/Http/Controllers/
  AuthController      register, login, me, logout (JWT)
  MediaController     Katalog publik (index, show) — read-only
  StudioMediaController CRUD konten, khusus role creator
app/Models/Media.php  Model Media + relasi creator, pengguna
```

## Urutan load script (semua halaman)

```
config.js → api.js → form.js → [media.js] → <halaman>.js → nav.js
```

`nav.js` selalu paling akhir supaya elemen nav sudah ada di DOM.
Di `studio.html`, `config.js` + `api.js` + `guard.js` dimuat di `<head>`
supaya guard jalan sebelum halaman sempat render.

## Alur per fitur

### 1. Katalog (publik, tanpa login)
```
Buka index.html
  → catalog.js: getMedia()
  → apiFetch('/media?page=1', { auth: false })
  → GET /api/media?search=... (MediaController@index)
  → sukses: render kartu + pagination + stat total
  → kosong: tampil empty-state + tombol reset
  → gagal: tampil error-state + tombol retry
Pencarian: Enter di #search → getMedia(1, keyword)
Refresh: klik #btn-refresh → getMedia(halaman sekarang)
```

### 2. Login
```
Submit login.html
  → login.js: submitLogin()
  → apiFetch('/auth/login', { auth: false })
  → POST /api/auth/login (AuthController@login) → JWT token
  → saveSession(): token + role + name ke localStorage
  → redirect index.html
Sudah login? login.js: renderCurrentSession() tampilkan catatan.
```

### 3. Register
```
Submit register.html
  → register.js: submitRegister()
  → POST /api/auth/register (AuthController@register)
  → Backend memaksa role 'user' (role tidak dibaca dari request)
  → otomatis login() → redirect index.html
```

### 4. Creator Studio (CRUD)
```
Buka studio.html
  → guard.js: guardCreatorStudio()
      belum login            → redirect login.html
      login tapi bukan creator → redirect login.html
  → studio.js: loadStudio()
  → GET /api/studio/media (StudioMediaController@index, middleware role:creator)
  → render daftar konten milik creator ini saja

Tambah:  submit form → POST /api/studio/media (multipart, ada thumbnail?)
Edit:    klik Edit → startEdit() isi form + heading "Ubah Konten: X"
         submit → POST /api/studio/media/{id} + _method=PATCH
Batal:   klik Batal Edit → resetForm()
Hapus:   klik Hapus → confirm() → DELETE /api/studio/media/{id}
Sukses/gagal: showMessage() di #form-message atau #list-message
Error 422: showFieldErrors() → pesan per input + aria-invalid
Error 403: showAccessDenied() → form di-disable
```

### 5. Logout
```
Klik Logout (desktop atau mobile)
  → nav.js → logout() di api.js
  → POST /api/auth/logout (JWT di-blacklist di server)
  → clearSession() → redirect login.html + flash message
```

## Tautan berbagi (share link)

Backend: `MediaLinkController` (`store`, `index`, `destroy`, `show`) + model
`MediaLink` + resource `MediaLinkResource`, tabel `media_links`
(`token`, `pengguna_id`, `media_id`, `expires_at`, `revoked_at`).

- `POST /api/media/{media}/links` (auth): `Str::random(32)` + `now()->addDay()`.
  Token dan kedaluwarsa ditentukan backend, frontend tidak pernah mengirimnya.
- `GET /api/media-links` (auth): daftar milik sendiri via relasi `pengguna`
  (`firstOrCreate` dari `$request->user()`), termasuk yang kedaluwarsa/dicabut.
- `DELETE /api/media-links/{id}` (auth): mengisi `revoked_at`, bukan menghapus
  baris. Bukan pemilik → `403`.
- `GET /api/share/{token}` (publik): 404 kalau tidak ada / `expires_at` lewat /
  `revoked_at` terisi. Respons hanya data media, tanpa identitas pembuat.
- Status `active|expired|revoked` dihitung di `MediaLinkResource` (`isActive()`
  di model), bukan di frontend.

Frontend: `share.html` + `js/share.js` (buka token tanpa login),
`js/links.js` (daftar tautan + Salin + Cabut), tombol "Buat tautan" di
`js/catalog.js` untuk pengguna yang sudah login.

## Konsep kunci (yang biasa ditanya)

- **JWT auth**: token disimpan di localStorage, dikirim via header
  `Authorization: Bearer <token>` di setiap request (lihat `apiFetch`).
- **Role-based access**: middleware `role:creator` di `routes/api.php`
  membatasi `/api/studio/*` hanya untuk creator. Frontend guard di
  `guard.js` + `nav.js` (sembunyikan link Studio untuk user biasa).
- **State katalog**: 4 state eksklusif — loading / error / empty / cards.
  Diatur `getMedia()` di `catalog.js`.
- **Pagination**: `renderPagination()` di `media.js`, dipakai katalog & studio.
- **Error handling**: `apiFetch` lempar Error dengan `.status` dan `.body`,
  pemanggil bedain 422 (validasi) / 403 (akses) / 404 (hilang).
- **Anti double-submit**: `setBusy()` disable tombol saat request jalan.

## Perintah yang perlu dihafal

```bash
# nyalakan server (butuh MySQL XAMPP jalan)
/Applications/XAMPP/bin/php -S 127.0.0.1:8000 -t public server.php

# reset database + akun creator
/Applications/XAMPP/bin/php artisan migrate:fresh --seed

# jalankan test (SQLite :memory:, aman untuk data MySQL)
/Applications/XAMPP/bin/php vendor/bin/phpunit -c phpunit.xml --testdox

# build frontend
npm run build
```

Akun creator seeded: `creator@flipplay.com` / `creator123`
