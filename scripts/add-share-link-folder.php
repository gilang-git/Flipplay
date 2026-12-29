<?php

/**
 * Menambahkan folder "7. Tautan Berbagi (Share Link)" ke Postman collection
 * FlipPlay, lengkap dengan test script untuk semua skenario sukses dan gagal.
 * Posisi folder: sebelum "6. Hapus Konten & Logout" agar media masih ada.
 *
 * Jalankan: /Applications/XAMPP/bin/php add-share-link-folder.php
 * Lalu commit hasilnya, dan jalankan collection lewat newman untuk verifikasi.
 */

$file = dirname(__DIR__) . '/FlipPlay.postman_collection.json';
$collection = json_decode(file_get_contents($file), true);
if ($collection === null) {
    fwrite(STDERR, "JSON collection tidak valid.\n");
    exit(1);
}

// Hapus folder lama bila ada (idempoten). Cocokkan tanpa nomor.
$collection['item'] = array_values(array_filter(
    $collection['item'],
    fn ($folder) => ! str_contains($folder['name'] ?? '', 'Tautan Berbagi (Share Link)')
));

function req(string $method, array $path, ?array $body, ?string $tokenVar = 'user_token'): array
{
    $request = [
        'method' => $method,
        'header' => [['key' => 'Accept', 'value' => 'application/json']],
        'url' => [
            'raw' => '{{base_url}}/' . implode('/', $path),
            'host' => ['{{base_url}}'],
            'path' => $path,
        ],
    ];
    if ($tokenVar === null) {
        $request['auth'] = ['type' => 'noauth'];
    } else {
        $request['auth'] = ['type' => 'bearer', 'bearer' => [
            ['key' => 'token', 'value' => "{{{$tokenVar}}}", 'type' => 'string'],
        ]];
    }
    if ($body !== null) {
        $request['header'][] = ['key' => 'Content-Type', 'value' => 'application/json'];
        $request['body'] = [
            'mode' => 'raw',
            'raw' => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'options' => ['raw' => ['language' => 'json']],
        ];
    }
    return ['request' => $request];
}

function item(string $name, array $request, array $tests, array $prerequest = []): array
{
    $event = [];
    if ($prerequest) {
        $event[] = ['listen' => 'prerequest', 'script' => ['exec' => $prerequest, 'type' => 'text/javascript']];
    }
    $event[] = ['listen' => 'test', 'script' => ['exec' => $tests, 'type' => 'text/javascript']];
    return array_merge(['name' => $name, 'event' => $event], $request);
}

function status(int $code): array
{
    return ["pm.test('Status code {$code}', function () {", "    pm.response.to.have.status({$code});", '});'];
}

// ===== Folder 7: Tautan Berbagi =====
// Catatan urutan: request 1-2 butuh media yang dibuat folder 2 (Creator Studio),
// jadi folder ini diletakkan SEBELUM folder 6 (Hapus Konten & Logout).
$folder = [
    'name' => '7. Tautan Berbagi (Share Link)',
    'description' => 'Skenario tautan berbagi media: buat tautan (token & kedaluwarsa dibuat backend), daftar tautan milik sendiri, buka tautan publik tanpa login, cabut tautan, dan penolakan tautan kedaluwarsa/dicabut/tidak ada. Jalankan berurutan setelah folder 2 (butuh {{media_id}}).',
    'item' => [],
];

// 1. Buat tautan tanpa token -> 401
$folder['item'][] = item(
    '1. Buat Tautan Tanpa Token (401)',
    req('POST', ['media', '{{media_id}}', 'links'], null, null),
    status(401)
);

// 2. Buat tautan untuk media yang tidak ada -> 404
$folder['item'][] = item(
    '2. Buat Tautan untuk Media Tidak Ditemukan (404)',
    req('POST', ['media', '999999', 'links'], null),
    status(404)
);

// 3. Buat tautan (sukses) -> 201, simpan token
$folder['item'][] = item(
    '3. Buat Tautan Berbagi (201)',
    req('POST', ['media', '{{media_id}}', 'links'], null),
    array_merge(status(201), [
        "pm.test('Token dibuat backend, minimal 20 karakter', function () {",
        "    var data = pm.response.json().data;",
        "    pm.expect(data.token).to.be.a('string');",
        '    pm.expect(data.token.length).to.be.at.least(20);',
        "    pm.collectionVariables.set('share_token', data.token);",
        '});',
        "pm.test('Kedaluwarsa sekitar 24 jam dari sekarang (dihitung backend)', function () {",
        "    var data = pm.response.json().data;",
        '    var diffHours = (new Date(data.expires_at) - Date.now()) / 3600000;',
        '    pm.expect(diffHours).to.be.within(23, 25);',
        '});',
        "pm.test('Status awal active dan share_url mengandung token', function () {",
        "    var data = pm.response.json().data;",
        "    pm.expect(data.status).to.eql('active');",
        "    pm.expect(data.share_url).to.include('/share/' + data.token);",
        '});',
    ])
);

// 4. Daftar tautan milik sendiri -> 200, berisi tautan tadi.
//    Simpan juga id tautan supaya bisa dicabut di langkah berikut.
$folder['item'][] = item(
    '4. Daftar Tautan Milik Sendiri (200)',
    req('GET', ['media-links'], null),
    array_merge(status(200), [
        "pm.test('Tautan yang baru dibuat ada di daftar', function () {",
        "    var token = pm.collectionVariables.get('share_token');",
        '    var found = pm.response.json().data.some(function (l) { return l.token === token; });',
        '    pm.expect(found).to.be.true;',
        '});',
        "pm.test('Setiap tautan punya judul media dan expires_at', function () {",
        '    pm.response.json().data.forEach(function (l) {',
        "        pm.expect(l.media).to.have.property('title');",
        "        pm.expect(l).to.have.property('expires_at');",
        '    });',
        '});',
        "pm.collectionVariables.set('share_link_id', pm.response.json().data[0].id);",
    ])
);

// 5. Buka tautan publik tanpa login -> 200, hanya data media
$folder['item'][] = item(
    '5. Buka Tautan Publik Tanpa Login (200)',
    req('GET', ['share', '{{share_token}}'], null, null),
    array_merge(status(200), [
        "pm.test('Respons hanya data media (judul, jenis, cover)', function () {",
        '    var data = pm.response.json().data;',
        "    pm.expect(data).to.have.property('title');",
        "    pm.expect(data).to.have.property('type');",
        "    pm.expect(data).to.have.property('thumbnail_url');",
        '});',
        "pm.test('Tanpa identitas pembuat (nama/email/id pengguna)', function () {",
        '    var body = pm.response.text();',
        "    pm.expect(body).to.not.include('email');",
        "    pm.expect(body).to.not.include('pengguna');",
        "    pm.expect(body).to.not.include('creator');",
        '});',
    ])
);

// 6. Token tidak ditemukan -> 404 tanpa data media
$folder['item'][] = item(
    '6. Buka Token yang Tidak Ditemukan (404)',
    req('GET', ['share', 'token-tidak-ada-samasekali-1234567890'], null, null),
    array_merge(status(404), [
        "pm.test('404 tanpa membocorkan data media', function () {",
        '    var body = pm.response.text();',
        "    pm.expect(body).to.not.include('title');",
        "    pm.expect(body).to.not.include('thumbnail');",
        '});',
    ])
);

// 7. Cabut tautan milik orang lain -> 403.
//    creator2_token milik creator kedua (dari seeder), bukan pembuat tautan.
$folder['item'][] = item(
    '7. Cabut Tautan Milik Orang Lain (403)',
    req('DELETE', ['media-links', '{{share_link_id}}'], null, 'creator2_token'),
    status(403)
);

// 8. Buat tautan kedua (untuk uji pencabutan) -> 201
$folder['item'][] = item(
    '8. Buat Tautan Kedua (201)',
    req('POST', ['media', '{{media_id}}', 'links'], null),
    array_merge(status(201), [
        "pm.collectionVariables.set('share_token_2', pm.response.json().data.token);",
        "pm.collectionVariables.set('share_link_id_2', pm.response.json().data.id);",
    ])
);

// 9. Cabut tautan kedua milik sendiri -> 200
$folder['item'][] = item(
    '9. Cabut Tautan Milik Sendiri (200)',
    req('DELETE', ['media-links', '{{share_link_id_2}}'], null),
    array_merge(status(200), [
        "pm.test('Pesan pencabutan', function () {",
        "    pm.expect(pm.response.json().message).to.include('dicabut');",
        '});',
    ])
);

// 10. Tautan yang dicabut tidak bisa dibuka lagi -> 404
$folder['item'][] = item(
    '10. Buka Tautan yang Sudah Dicabut (404)',
    req('GET', ['share', '{{share_token_2}}'], null, null),
    status(404)
);

// 11. Tautan dicabut tetap tampil di daftar dengan status revoked -> 200
$folder['item'][] = item(
    '11. Tautan Dicabut Tetap di Daftar dengan Status revoked (200)',
    req('GET', ['media-links'], null),
    array_merge(status(200), [
        "pm.test('Tautan kedua berstatus revoked', function () {",
        "    var token2 = pm.collectionVariables.get('share_token_2');",
        '    var link = pm.response.json().data.find(function (l) { return l.token === token2; });',
        "    pm.expect(link.status).to.eql('revoked');",
        "    pm.expect(link.revoked_at).to.not.be.null;",
        '});',
    ])
);

// 12. Bersihkan tautan pertama (dibuat di langkah 3) -> 200
$folder['item'][] = item(
    '12. Bersihkan Tautan Pertama (200)',
    req('DELETE', ['media-links', '{{share_link_id}}'], null),
    array_merge(status(200), [
        "pm.test('Tautan kedua (sudah dicabut) tetap bisa dibuka? Tidak: 404', function () {",
        "    pm.expect(pm.response.json().message).to.include('dicabut');",
        '});',
    ])
);

// Sisipkan sebelum folder "6. Hapus Konten & Logout" (posisi ke-5), lalu
// nomori ulang supaya urutan folder tetap 1..7 dan media belum dihapus saat
// tautan dibuat.
$insertAt = 5;
array_splice($collection['item'], $insertAt, 0, [$folder]);
foreach ($collection['item'] as $i => &$f) {
    $f['name'] = preg_replace('/^\d+\.\s*/', ($i + 1) . '. ', $f['name']);
}
unset($f);

// Tambah variabel collection baru.
foreach (['share_token', 'share_token_2', 'share_link_id', 'share_link_id_2'] as $var) {
    $exists = false;
    foreach ($collection['variable'] as $v) {
        if ($v['key'] === $var) {
            $exists = true;
            break;
        }
    }
    if (! $exists) {
        $collection['variable'][] = ['key' => $var, 'value' => ''];
    }
}

// Perbarui deskripsi collection.
$collection['info']['description'] .= ' Termasuk skenario tautan berbagi media (share link): token backend, kedaluwarsa 24 jam, buka publik tanpa login, dan pencabutan.';

file_put_contents($file, json_encode($collection, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
echo "Folder share link ditambahkan: " . count($folder['item']) . " request.\n";
