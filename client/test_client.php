
<?php
// ================================================================
// TEST CLIENT API TIKET EVENT
// Mata Kuliah: Teknologi Web Service
// ================================================================

// ================================================================
// 1. KONFIGURASI
// ================================================================

$base = $argv[1] ?? ($_GET['base'] ?? 'http://localhost:8001');
$base = rtrim($base, '/');

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

$lulus = 0;
$gagal = 0;


// ================================================================
// 2. FUNGSI REQUEST API
// ================================================================

function panggil($method, $path, $data = null, $token = null)
{
    global $base;

    $header = [];

    if ($data !== null) {
        $header[] = 'Content-Type: application/json';
    }

    if ($token !== null) {
        $header[] = 'Authorization: Bearer ' . $token;
    }

    $ch = curl_init($base . $path);

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => $header
    ]);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $isi = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    $json = json_decode($isi ?: '', true);

    return [$status, $json, null, $error, $isi];
}


// ================================================================
// 3. FUNGSI CEK DAN BANTUAN
// ================================================================

function cek($nama, $kondisi)
{
    global $lulus, $gagal;

    if ($kondisi) {
        $lulus++;
        echo "  [PASS] $nama\n";
    } else {
        $gagal++;
        echo "  [FAIL] $nama\n";
    }
}


function debugRespons($nama, $status, $json, $isi = null)
{
    echo "\n  DEBUG $nama:\n";
    echo "  HTTP: $status\n";
    echo "  JSON: " .
        json_encode($json, JSON_UNESCAPED_UNICODE) . "\n";

    if ($isi !== null) {
        echo "  Respons asli: $isi\n";
    }
}


// Mengambil data dari berbagai format respons API.
function isiData($json)
{
    if (!is_array($json)) {
        return [];
    }

    return $json['data'] ?? $json;
}


// Mencari ID secara rekursif pada respons API.
function ambilId($json)
{
    if (!is_array($json)) {
        return 0;
    }

    if (isset($json['id']) && is_numeric($json['id'])) {
        return (int) $json['id'];
    }

    foreach ($json as $nilai) {
        if (is_array($nilai)) {
            $id = ambilId($nilai);

            if ($id > 0) {
                return $id;
            }
        }
    }

    return 0;
}


// Mencari kode pemesanan secara rekursif.
function ambilKodePesanan($json)
{
    if (!is_array($json)) {
        return null;
    }

    if (!empty($json['kode_pemesanan'])) {
        return $json['kode_pemesanan'];
    }

    foreach ($json as $nilai) {
        if (is_array($nilai)) {
            $kode = ambilKodePesanan($nilai);

            if (!empty($kode)) {
                return $kode;
            }
        }
    }

    return null;
}


// Mengambil daftar data dari respons API.
function ambilDaftar($json)
{
    if (!is_array($json)) {
        return [];
    }

    if (array_is_list($json)) {
        return $json;
    }

    foreach (['data', 'items', 'tiket', 'pemesanan'] as $key) {
        if (isset($json[$key]) && is_array($json[$key])) {
            if (array_is_list($json[$key])) {
                return $json[$key];
            }

            $hasil = ambilDaftar($json[$key]);

            if (!empty($hasil)) {
                return $hasil;
            }
        }
    }

    return [];
}


// Login dan mengambil token JWT.
function login($username, $password)
{
    list($status, $json, $retryAfter, $error, $isi) =
        panggil('POST', '/login', [
            'username' => $username,
            'password' => $password
        ]);

    $token = null;

    if (is_array($json)) {
        $token = $json['token'] ??
            $json['data']['token'] ??
            null;
    }

    if ($status !== 200 || empty($token)) {
        debugRespons("LOGIN $username", $status, $json, $isi);
        echo "  Error cURL: $error\n";
        return null;
    }

    return $token;
}


// ================================================================
// 4. KONEKSI SERVER
// ================================================================

echo "================================================\n";
echo "TEST CLIENT API TIKET EVENT\n";
echo "================================================\n";
echo "Menguji server: $base\n\n";

list($status, $json, $retryAfter, $error) = panggil('GET', '/');

if ($status === 0) {
    echo "Server tidak dapat dihubungi.\n";
    echo "Keterangan: $error\n";
    echo "Pastikan server berjalan di localhost:8001.\n";
    exit(2);
}

if ($status === 429) {
    echo "Server menolak request karena rate limiting.\n";
    echo "Tunggu beberapa saat, kemudian jalankan kembali.\n";
    exit(3);
}


// ================================================================
// 5. DOKUMENTASI API
// ================================================================

echo "1. DOKUMENTASI API: Swagger dan OpenAPI\n";

list($status, $json, $retryAfter, $error, $isi) =
    panggil('GET', '/docs');

cek(
    'GET /docs tanpa token -> 200',
    $status === 200 &&
    is_string($isi) &&
    stripos($isi, 'swagger') !== false
);

list($status, $openapi, $retryAfter, $error, $isi) =
    panggil('GET', '/openapi.json');

cek(
    'GET /openapi.json tanpa token -> 200',
    $status === 200 && is_array($openapi)
);

$openapiValid = is_array($openapi);

cek(
    'Versi OpenAPI 3.0.3 tersedia',
    ($openapi['openapi'] ?? '') === '3.0.3'
);

cek(
    'Informasi API Tiket Event tersedia',
    ($openapi['info']['title'] ?? '') === 'API Tiket Event'
);

cek(
    'Versi dokumentasi API tersedia',
    ($openapi['info']['version'] ?? '') === '1.0.0'
);

$paths = $openapi['paths'] ?? [];

$endpointWajib = [
    '/login',
    '/auth/register',
    '/me',
    '/users',
    '/users/{id}/role',
    '/tiket',
    '/tiket/{id}',
    '/pemesanan',
    '/pemesanan/{id}',
    '/pemesanan/{id}/status',
    '/pemesanan/{id}/qr',
    '/logs'
];

foreach ($endpointWajib as $endpoint) {
    cek(
        "Dokumentasi endpoint $endpoint tersedia",
        isset($paths[$endpoint])
    );
}

cek(
    'Endpoint login menggunakan POST',
    isset($paths['/login']['post'])
);

cek(
    'Endpoint registrasi menggunakan POST',
    isset($paths['/auth/register']['post'])
);

cek(
    'Endpoint tiket menyediakan GET dan POST',
    isset($paths['/tiket']['get']) &&
    isset($paths['/tiket']['post'])
);

cek(
    'Endpoint pemesanan menyediakan GET dan POST',
    isset($paths['/pemesanan']['get']) &&
    isset($paths['/pemesanan']['post'])
);

cek(
    'Security JWT BearerAuth tersedia',
    isset($openapi['components']['securitySchemes']['BearerAuth'])
);

cek(
    'Login tidak membutuhkan token JWT',
    isset($paths['/login']['post']['security']) &&
    $paths['/login']['post']['security'] === []
);

cek(
    'Registrasi tidak membutuhkan token JWT',
    isset($paths['/auth/register']['post']['security']) &&
    $paths['/auth/register']['post']['security'] === []
);

$schemas = $openapi['components']['schemas'] ?? [];

$schemaWajib = [
    'LoginRequest',
    'RegisterRequest',
    'TiketRequest',
    'PemesananRequest',
    'StatusRequest',
    'RoleRequest'
];

foreach ($schemaWajib as $schema) {
    cek(
        "Schema $schema tersedia",
        isset($schemas[$schema])
    );
}


// ================================================================
// 6. AUTENTIKASI
// ================================================================

echo "\n2. AUTENTIKASI: pengujian login\n";

list($status, $json) = panggil('GET', '/tiket');
cek('GET /tiket tanpa token -> 401', $status === 401);

list($status, $json) = panggil('POST', '/login', [
    'username' => 'admin',
    'password' => 'salah'
]);
cek('Login dengan password salah -> 401', $status === 401);

list($status, $json) = panggil('POST', '/login', [
    'username' => 'tidak_ada',
    'password' => 'x'
]);
cek('Login username tidak terdaftar -> 401', $status === 401);

list($status, $json) = panggil('POST', '/login', [
    'username' => 'admin'
]);
cek('Login tanpa password -> 422', $status === 422);

list($status, $json) = panggil('POST', '/login', [
    'username' => "' OR '1'='1",
    'password' => "' OR '1'='1"
]);
cek('Login SQL Injection ditolak -> 401', $status === 401);


// Login tiga peran.
$tokenAdmin = login('admin', 'admin123');
cek('Login admin berhasil mendapatkan token', $tokenAdmin !== null);

$tokenPanitia = login('budi', 'budi123');
cek('Login panitia berhasil mendapatkan token', $tokenPanitia !== null);

$tokenUser = login('anatest99', 'password123');
cek('Login pembeli berhasil mendapatkan token', $tokenUser !== null);

if (
    $tokenAdmin === null ||
    $tokenPanitia === null ||
    $tokenUser === null
) {
    echo "\nLogin gagal. Periksa akun dan informasi DEBUG.\n";
    exit(1);
}

echo "   Contoh token: " . substr($tokenAdmin, 0, 30) . "...\n";

cek(
    'Token JWT terdiri dari 3 bagian',
    count(explode('.', $tokenAdmin)) === 3
);

list($status, $json) = panggil('GET', '/me', null, $tokenUser);

cek(
    'GET /me menggunakan token pembeli -> 200',
    $status === 200 &&
    ($json['data']['username'] ?? '') === 'anatest99'
);


// ================================================================
// 7. VALIDASI TOKEN
// ================================================================

echo "\n3. VALIDASI TOKEN: token palsu dan rusak\n";

list($status, $json) = panggil(
    'GET',
    '/tiket',
    null,
    'ini.bukan.token'
);

cek('Token palsu -> 401', $status === 401);

$rusak = substr($tokenUser, 0, -2) .
    (substr($tokenUser, -2) === 'AA' ? 'BB' : 'AA');

list($status, $json) = panggil('GET', '/tiket', null, $rusak);
cek('Tanda tangan token diubah -> 401', $status === 401);

list($h, $p, $t) = explode('.', $tokenUser);

$payloadPalsu = rtrim(
    strtr(
        base64_encode(json_encode([
            'sub' => 2,
            'username' => 'anatest99',
            'role' => 'admin',
            'exp' => time() + 3600
        ])),
        '+/',
        '-_'
    ),
    '='
);

list($status, $json) = panggil(
    'GET',
    '/tiket',
    null,
    "$h.$payloadPalsu.$t"
);

cek('Payload diubah menjadi admin tanpa kunci -> 401', $status === 401);


// ================================================================
// 8. OTORISASI USER DAN PANITIA
// ================================================================

echo "\n4. OTORISASI: pengujian hak akses pengguna\n";

list($status, $json) = panggil('GET', '/tiket', null, $tokenUser);
cek('Pembeli: GET /tiket -> 200', $status === 200);

list($status, $json) = panggil('GET', '/tiket', null, $tokenPanitia);
cek('Panitia: GET /tiket -> 200', $status === 200);


// Pembeli tidak boleh menambahkan tiket.
$kodeUji = 'UTS' . strtoupper(bin2hex(random_bytes(3)));

$baru = [
    'kode_tiket' => $kodeUji,
    'nama_event' => 'Event Pengujian API',
    'kategori' => 'Seminar',
    'tanggal' => '2026-12-30',
    'lokasi' => 'Semarang',
    'harga' => 25000,
    'kuota' => 30
];

list($status, $json, $retryAfter, $error, $isi) =
    panggil('POST', '/tiket', $baru, $tokenUser);

cek('Pembeli: POST /tiket -> 403', $status === 403);

list($status, $json) = panggil('DELETE', '/tiket/1', null, $tokenUser);
cek('Pembeli: DELETE /tiket/1 -> 403', $status === 403);

list($status, $json) = panggil('GET', '/log', null, $tokenUser);
cek('Pembeli: GET /log -> 403', $status === 403);


// ================================================================
// 9. CRUD TIKET ADMIN
// ================================================================

echo "\n5. CRUD TIKET: pengujian hak akses admin\n";

list($status, $json, $retryAfter, $error, $isi) =
    panggil('POST', '/tiket', $baru, $tokenAdmin);

if ($status !== 201) {
    debugRespons('POST TIKET ADMIN', $status, $json, $isi);
}

cek('Admin: POST /tiket -> 201', $status === 201);

$id = ambilId($json);

if ($id <= 0) {
    echo "   [INFO] ID tiket tidak ditemukan dalam respons.\n";
    echo "   Periksa format respons API sebelum pengujian lanjutan.\n";
}

cek('Data tiket baru mendapatkan ID', $id > 0);


// Tes duplikat hanya dilakukan jika tiket berhasil dibuat.
if ($id > 0) {
    list($status, $json) = panggil('POST', '/tiket', $baru, $tokenAdmin);
    cek('Admin: POST kode tiket duplikat -> 409', $status === 409);
} else {
    echo "  [INFO] Tes duplikat dilewati karena ID tiket tidak tersedia.\n";
}

list($status, $json) = panggil('POST', '/tiket', [
    'kode_tiket' => 'UTS999'
], $tokenAdmin);

cek('Admin: POST data tidak lengkap -> 422', $status === 422);


// Update dan hapus hanya jika ID tersedia.
if ($id > 0) {

    $baru['nama_event'] = 'Event Pengujian API Diubah';

    list($status, $json, $retryAfter, $error, $isi) =
        panggil('PUT', "/tiket/$id", $baru, $tokenAdmin);

    if ($status !== 200) {
        debugRespons('PUT TIKET ADMIN', $status, $json, $isi);
    }

    cek('Admin: PUT /tiket/{id} -> 200', $status === 200);

    list($status, $json) = panggil(
        'GET',
        '/tiket/1%20OR%201%3D1',
        null,
        $tokenAdmin
    );

    cek(
        'Admin: ID berisi SQL Injection ditolak',
        in_array($status, [400, 404], true)
    );

    list($status, $json, $retryAfter, $error, $isi) =
        panggil('DELETE', "/tiket/$id", null, $tokenAdmin);

    if ($status !== 200) {
        debugRespons('DELETE TIKET ADMIN', $status, $json, $isi);
    }

    cek('Admin: DELETE /tiket/{id} -> 200', $status === 200);

} else {
    echo "  [INFO] Tes PUT dan DELETE dilewati karena ID tidak tersedia.\n";
}


// ================================================================
// 10. RATE LIMITING
// ================================================================

echo "\n6. RATE LIMITING: pembatasan percobaan login\n";

$penyerang = 'penyerang' . rand(1000, 9999);
$kode = [];

for ($i = 1; $i <= 7; $i++) {
    list($status, $json) = panggil('POST', '/login', [
        'username' => $penyerang,
        'password' => 'tebak' . $i
    ]);

    $kode[] = $status;
}

echo "   Status 7 percobaan: " . implode(', ', $kode) . "\n";

cek(
    'Lima percobaan pertama ditolak -> 401',
    array_slice($kode, 0, 5) === [401, 401, 401, 401, 401]
);

cek(
    'Percobaan keenam dan ketujuh diblokir -> 429',
    isset($kode[6]) &&
    $kode[5] === 429 &&
    $kode[6] === 429
);

$tokenAdmin2 = login('admin', 'admin123');

cek(
    'Akun admin asli tidak ikut terkunci',
    $tokenAdmin2 !== null
);


// ================================================================
// 11. PEMESANAN TIKET
// ================================================================

echo "\n7. PEMESANAN TIKET: pengujian booking pembeli\n";

list($statusTiket, $jsonTiket) = panggil(
    'GET',
    '/tiket',
    null,
    $tokenAdmin
);

$daftarTiket = ambilDaftar($jsonTiket);

$tiketUji = null;

foreach ($daftarTiket as $item) {
    if (
        isset($item['id'], $item['kuota']) &&
        (int) $item['kuota'] > 0
    ) {
        $tiketUji = $item;
        break;
    }
}

$idTiketUji = (int) ($tiketUji['id'] ?? 0);
$kuotaAwal = (int) ($tiketUji['kuota'] ?? 0);

cek(
    'Mengambil tiket dengan kuota tersedia',
    $statusTiket === 200 && $idTiketUji > 0
);

$idPesanan = 0;

if ($idTiketUji > 0) {

    list($status, $json, $retryAfter, $error, $isi) =
        panggil(
            'POST',
            '/pemesanan',
            [
                'tiket_id' => $idTiketUji,
                'jumlah' => 1
            ],
            $tokenUser
        );

    if ($status !== 201) {
        debugRespons('POST PEMESANAN PEMBELI', $status, $json, $isi);
    }

    cek('Pembeli: POST /pemesanan -> 201', $status === 201);

    $idPesanan = ambilId($json);
    $kodePesanan = ambilKodePesanan($json);

    cek('Pemesanan mendapatkan ID', $idPesanan > 0);

    cek(
        'Pemesanan mendapatkan kode pemesanan',
        !empty($kodePesanan)
    );

    if ($idPesanan > 0) {

        // Memeriksa kuota setelah pemesanan.
        list($statusTiket, $jsonTiket) = panggil(
            'GET',
            "/tiket/$idTiketUji",
            null,
            $tokenAdmin
        );

        $dataTiket = isiData($jsonTiket);
        $kuotaSesudah = (int) ($dataTiket['kuota'] ?? -1);

        cek(
            'Kuota tiket berkurang setelah pemesanan',
            $statusTiket === 200 &&
            $kuotaSesudah === $kuotaAwal - 1
        );


        // Pembeli melihat riwayat pemesanan.
        list($status, $json) = panggil(
            'GET',
            '/pemesanan',
            null,
            $tokenUser
        );

        cek('Pembeli: GET /pemesanan -> 200', $status === 200);

        $daftarPesanan = ambilDaftar($json);
        $pesananDitemukan = false;

        foreach ($daftarPesanan as $pesanan) {
            if ((int) ($pesanan['id'] ?? 0) === $idPesanan) {
                $pesananDitemukan = true;
                break;
            }
        }

        cek(
            'Riwayat pembeli memuat pesanan miliknya',
            $pesananDitemukan
        );


        // Pembeli melihat detail pesanan.
        list($status, $json) = panggil(
            'GET',
            "/pemesanan/$idPesanan",
            null,
            $tokenUser
        );

        cek(
            'Pembeli: GET /pemesanan/{id} -> 200',
            $status === 200
        );


        // Pembeli tidak boleh mengubah status pesanan.
        list($status, $json) = panggil(
            'PUT',
            "/pemesanan/$idPesanan/status",
            ['status' => 'dibatalkan'],
            $tokenUser
        );

        cek(
            'Pembeli tidak boleh mengubah status pesanan -> 403',
            $status === 403
        );


        // Admin melihat seluruh pesanan.
        list($status, $json) = panggil(
            'GET',
            '/pemesanan',
            null,
            $tokenAdmin
        );

        cek(
            'Admin: GET /pemesanan -> 200',
            $status === 200
        );


        // Admin membatalkan pesanan uji.
        list($status, $json, $retryAfter, $error, $isi) =
            panggil(
                'PUT',
                "/pemesanan/$idPesanan/status",
                ['status' => 'dibatalkan'],
                $tokenAdmin
            );

        if ($status !== 200) {
            debugRespons('PEMBATALAN PESANAN', $status, $json, $isi);
        }

        cek(
            'Admin membatalkan pesanan -> 200',
            $status === 200
        );


        // Memeriksa kuota setelah pembatalan.
        list($statusTiket, $jsonTiket) = panggil(
            'GET',
            "/tiket/$idTiketUji",
            null,
            $tokenAdmin
        );

        $dataTiket = isiData($jsonTiket);
        $kuotaKembali = (int) ($dataTiket['kuota'] ?? -1);

        cek(
            'Kuota tiket kembali setelah pembatalan',
            $statusTiket === 200 &&
            $kuotaKembali === $kuotaAwal
        );

    } else {
        echo "  [INFO] Tes detail dan pembatalan dilewati karena ID pesanan tidak ditemukan.\n";
    }

} else {
    echo "  [INFO] Tidak ada tiket dengan kuota tersedia.\n";

    cek('Pembeli: POST /pemesanan -> 201', false);
    cek('Pemesanan mendapatkan ID', false);
    cek('Pemesanan mendapatkan kode pemesanan', false);
    cek('Kuota tiket berkurang setelah pemesanan', false);
}


// ================================================================
// 12. LOGGING
// ================================================================

echo "\n8. LOGGING: pemeriksaan catatan aktivitas API\n";

list($status, $json) = panggil('GET', '/log', null, $tokenAdmin);

cek('Admin: GET /log -> 200', $status === 200);

$dataLog = $json['data'] ?? [];

echo "   Sepuluh catatan log terakhir:\n";

$adaUser = false;
$ada401 = false;
$ada403 = false;
$ada429 = false;

foreach ($dataLog as $i => $log) {

    if ($i < 10) {
        printf(
            "   %s  %-6s %-25s -> %d  user=%s\n",
            $log['waktu'] ?? '-',
            $log['method'] ?? '-',
            substr($log['path'] ?? '-', 0, 25),
            $log['status'] ?? 0,
            $log['username'] ?? '-'
        );
    }

    if (($log['username'] ?? '') === 'admin') {
        $adaUser = true;
    }

    if ((int) ($log['status'] ?? 0) === 401) {
        $ada401 = true;
    }

    if ((int) ($log['status'] ?? 0) === 403) {
        $ada403 = true;
    }

    if ((int) ($log['status'] ?? 0) === 429) {
        $ada429 = true;
    }
}

cek('Log mencatat username pengguna', $adaUser);

cek(
    'Log mencatat request ditolak (401, 403, atau 429)',
    $ada401 || $ada403 || $ada429
);


// ================================================================
// 13. RINGKASAN HASIL
// ================================================================

$total = $lulus + $gagal;

echo "\n================================================\n";
echo "HASIL PENGUJIAN API TIKET EVENT\n";
echo "================================================\n";
echo "Total pengujian : $total\n";
echo "Berhasil (PASS) : $lulus\n";
echo "Gagal (FAIL)    : $gagal\n";

if ($gagal === 0) {
    echo "\nSEMUA PENGUJIAN BERHASIL.\n";
    exit(0);
}

echo "\nMASIH ADA PENGUJIAN YANG GAGAL.\n";
exit(1);
