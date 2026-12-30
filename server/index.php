<?php
// =====================================================================
// index.php - API Tiket Event
// REST API Tiket Event + Registrasi + Pemesanan
// Role: admin, panitia, pembeli
// Integrasi: QR Server dan Open-Meteo
// =====================================================================

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/jwt.php';
require_once __DIR__ . '/fungsi.php';

// ---------------------------------------------------------------------
// 1. CORS
// ---------------------------------------------------------------------

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// ---------------------------------------------------------------------
// 2. MEMBACA REQUEST
// ---------------------------------------------------------------------

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$folder = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

if ($folder !== '' && $folder !== '/' && strpos($path, $folder) === 0) {
    $path = substr($path, strlen($folder));
}

$bagian = explode('/', trim($path, '/'));

$resource = $bagian[0] ?? '';
$id       = $bagian[1] ?? null;
$aksi     = $bagian[2] ?? null;
$method   = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$input = json_decode(file_get_contents('php://input'), true);

// ---------------------------------------------------------------------
// 3. FUNGSI BANTU
// ---------------------------------------------------------------------

function parameter_int($nama, $default, $minimum = 1, $maksimum = 100)
{
    $nilai = filter_input(INPUT_GET, $nama, FILTER_VALIDATE_INT);

    if ($nilai === null || $nilai === false) {
        return $default;
    }

    return max($minimum, min($maksimum, $nilai));
}

function respons_paginasi($data, $total, $page, $limit)
{
    kirim([
        'status' => 'sukses',
        'data' => $data,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => (int) $total,
            'total_pages' => (int) ceil($total / $limit)
        ]
    ]);
}

function wajib_role_salah_satu($pengguna, $roles)
{
    if (!in_array($pengguna['role'] ?? '', $roles, true)) {
        kirim([
            'status' => 'error',
            'pesan' => 'Anda tidak memiliki hak akses'
        ], 403);
    }
}

function ambil_data_tiket($db, $id)
{
    $stmt = $db->prepare("SELECT * FROM tiket WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function cek_kepemilikan_tiket($db, $pengguna, $tiket_id)
{
    if (($pengguna['role'] ?? '') === 'admin') {
        return;
    }

    $stmt = $db->prepare(
        "SELECT id FROM tiket WHERE id = ? AND panitia_id = ?"
    );
    $stmt->execute([$tiket_id, $pengguna['sub']]);

    if (!$stmt->fetch()) {
        kirim([
            'status' => 'error',
            'pesan' => 'Anda tidak memiliki akses ke tiket ini'
        ], 403);
    }
}

// ---------------------------------------------------------------------
// 4. ROUTING
// ---------------------------------------------------------------------

try {

    batasi_request();

    // GET /
    if ($resource === '' && $method === 'GET') {
        kirim([
            'status' => 'sukses',
            'pesan' => 'API Tiket Event aktif'
        ]);
    }

    // ================================================================
    // AUTHENTICATION
    // ================================================================

    // POST /auth/register
    if (
        $resource === 'auth' &&
        $id === 'register' &&
        $aksi === null
    ) {

        if ($method !== 'POST') {
            kirim(['status' => 'error', 'pesan' => 'Method tidak diizinkan'], 405);
        }

        if (
            !is_array($input) ||
            !isset($input['nama'], $input['username'], $input['email'], $input['password']) ||
            !is_string($input['nama']) ||
            !is_string($input['username']) ||
            !is_string($input['email']) ||
            !is_string($input['password'])
        ) {
            kirim([
                'status' => 'error',
                'pesan' => 'Nama, username, email, dan password wajib diisi'
            ], 422);
        }

        $nama = trim($input['nama']);
        $username = trim($input['username']);
        $email = strtolower(trim($input['email']));
        $password = $input['password'];

        if ($nama === '' || strlen($nama) > 100) {
            kirim(['status' => 'error', 'pesan' => 'Nama wajib diisi, maksimal 100 karakter'], 422);
        }

        if (!preg_match('/^[a-zA-Z0-9]{4,30}$/', $username)) {
            kirim(['status' => 'error', 'pesan' => 'Username harus 4-30 karakter alfanumerik'], 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            kirim(['status' => 'error', 'pesan' => 'Format email tidak valid'], 422);
        }

        if (strlen($password) < 8) {
            kirim(['status' => 'error', 'pesan' => 'Password minimal 8 karakter'], 422);
        }

        $stmt = $db->prepare(
            "SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1"
        );
        $stmt->execute([$username, $email]);

        if ($stmt->fetch()) {
            kirim(['status' => 'error', 'pesan' => 'Username atau email sudah terdaftar'], 409);
        }

        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare(
            "INSERT INTO users (nama, username, email, password, role)
             VALUES (?, ?, ?, ?, 'pembeli')"
        );
        $stmt->execute([$nama, $username, $email, $password_hash]);

        kirim([
            'status' => 'sukses',
            'pesan' => 'Registrasi berhasil',
            'data' => [
                'id' => (int) $db->lastInsertId(),
                'nama' => $nama,
                'username' => $username,
                'email' => $email,
                'role' => 'pembeli'
            ]
        ], 201);
    }

    // POST /login atau POST /auth/login
    elseif (
        ($resource === 'login' && $id === null) ||
        ($resource === 'auth' && $id === 'login' && $aksi === null)
    ) {

        if ($method !== 'POST') {
            kirim(['status' => 'error', 'pesan' => 'Method tidak diizinkan'], 405);
        }

        if (
            !is_array($input) ||
            !isset($input['username'], $input['password']) ||
            !is_string($input['username']) ||
            !is_string($input['password']) ||
            trim($input['username']) === '' ||
            $input['password'] === ''
        ) {
            kirim(['status' => 'error', 'pesan' => 'Username dan password wajib diisi'], 422);
        }

        $username = trim($input['username']);

        global $username_log;
        $username_log = $username;

        $semenit_lalu = date('Y-m-d H:i:s', time() - 60);

        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM log_api
             WHERE ip = ? AND username = ? AND status = 401
             AND waktu >= ? AND path LIKE '%login%'"
        );
        $stmt->execute([
            $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
            $username,
            $semenit_lalu
        ]);

        if ((int) $stmt->fetchColumn() >= $batas_login) {
            header('Retry-After: 60');
            kirim(['status' => 'error', 'pesan' => 'Terlalu banyak percobaan login. Coba lagi 1 menit lagi'], 429);
        }

        $stmt = $db->prepare(
            "SELECT id, username, nama, email, password, role
             FROM users WHERE username = ?"
        );
        $stmt->execute([$username]);
        $akun = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$akun || !password_verify($input['password'], $akun['password'])) {
            kirim(['status' => 'error', 'pesan' => 'Username atau password salah'], 401);
        }

        $token = buat_token([
            'sub' => (int) $akun['id'],
            'username' => $akun['username'],
            'role' => $akun['role']
        ], $jwt_secret, $jwt_berlaku);

        kirim([
            'status' => 'sukses',
            'pesan' => 'Login berhasil',
            'token' => $token,
            'tipe' => 'Bearer',
            'berlaku_detik' => $jwt_berlaku,
            'user' => [
                'id' => (int) $akun['id'],
                'nama' => $akun['nama'],
                'username' => $akun['username'],
                'email' => $akun['email'],
                'role' => $akun['role']
            ]
        ]);
    }

    // ================================================================
    // DOKUMENTASI API - TANPA LOGIN
    // ================================================================

    // GET /docs
    elseif (
        $resource === 'docs' &&
        $method === 'GET' &&
        $id === null
    ) {
        header('Content-Type: text/html; charset=utf-8');

        require __DIR__ . '/docs.php';
        exit;
    }

    // GET /openapi.json
    elseif (
        $resource === 'openapi.json' &&
        $method === 'GET' &&
        $id === null
    ) {
        header('Content-Type: application/json; charset=utf-8');

        require __DIR__ . '/openapi.php';
        exit;
    }

    // ================================================================
    // INTEGRASI OPEN-METEO - TANPA LOGIN
    // GET /weather?city=Semarang
    // ================================================================

    elseif (
        $resource === 'weather' &&
        $method === 'GET' &&
        $id === null
    ) {

        $kota = trim($_GET['city'] ?? 'Semarang');

        if ($kota === '' || strlen($kota) > 100) {
            kirim([
                'status' => 'error',
                'pesan' => 'Nama kota wajib diisi dan maksimal 100 karakter'
            ], 422);
        }

        // ------------------------------------------------------------
        // 1. GEOCODING: MENCARI KOORDINAT KOTA
        // ------------------------------------------------------------

        $url_geocoding = 'https://geocoding-api.open-meteo.com/v1/search?' .
            http_build_query([
                'name' => $kota,
                'count' => 1,
                'language' => 'id',
                'format' => 'json'
            ]);

        $ch = curl_init($url_geocoding);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        $hasil_geocoding = curl_exec($ch);
        $kode_geocoding = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error_geocoding = curl_error($ch);

        curl_close($ch);

        if (
            $hasil_geocoding === false ||
            $kode_geocoding < 200 ||
            $kode_geocoding >= 300
        ) {
            error_log('Open-Meteo Geocoding: ' . $error_geocoding);

            kirim([
                'status' => 'error',
                'pesan' => 'Layanan pencarian lokasi sedang tidak tersedia'
            ], 503);
        }

        $data_geocoding = json_decode($hasil_geocoding, true);

        if (!is_array($data_geocoding)) {
            kirim([
                'status' => 'error',
                'pesan' => 'Respons pencarian lokasi tidak valid'
            ], 503);
        }

        $lokasi = $data_geocoding['results'][0] ?? null;

        if (!$lokasi) {
            kirim([
                'status' => 'error',
                'pesan' => 'Kota atau lokasi tidak ditemukan'
            ], 404);
        }

        // ------------------------------------------------------------
        // 2. FORECAST: MENGAMBIL DATA CUACA
        // ------------------------------------------------------------

        $url_cuaca = 'https://api.open-meteo.com/v1/forecast?' .
            http_build_query([
                'latitude' => $lokasi['latitude'],
                'longitude' => $lokasi['longitude'],
                'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,wind_speed_10m',
                'timezone' => 'auto',
                'forecast_days' => 1
            ]);

        $ch = curl_init($url_cuaca);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        $hasil_cuaca = curl_exec($ch);
        $kode_cuaca = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error_cuaca = curl_error($ch);

        curl_close($ch);

        if (
            $hasil_cuaca === false ||
            $kode_cuaca < 200 ||
            $kode_cuaca >= 300
        ) {
            error_log('Open-Meteo Forecast: ' . $error_cuaca);

            kirim([
                'status' => 'error',
                'pesan' => 'Layanan data cuaca sedang tidak tersedia'
            ], 503);
        }

        $data_cuaca = json_decode($hasil_cuaca, true);

        if (!is_array($data_cuaca) || !isset($data_cuaca['current'])) {
            kirim([
                'status' => 'error',
                'pesan' => 'Respons data cuaca tidak valid'
            ], 503);
        }

        // ------------------------------------------------------------
        // 3. MENGIRIM HASIL DATA CUACA
        // ------------------------------------------------------------

        kirim([
            'status' => 'sukses',
            'pesan' => 'Data cuaca berhasil diambil',
            'data' => [
                'lokasi' => [
                    'kota' => $lokasi['name'] ?? $kota,
                    'wilayah' => $lokasi['admin1'] ?? null,
                    'negara' => $lokasi['country'] ?? null,
                    'latitude' => $lokasi['latitude'],
                    'longitude' => $lokasi['longitude'],
                    'zona_waktu' => $data_cuaca['timezone'] ?? null
                ],
                'cuaca_sekarang' => $data_cuaca['current']
            ],
            'sumber' => 'Open-Meteo'
        ], 200);
    }

    // ================================================================
    // SEMUA ENDPOINT BERIKUTNYA MEMERLUKAN LOGIN
    // ================================================================

    else {

        $pengguna = wajib_login();

        // GET /me atau GET /auth/me
        if (
            ($resource === 'me' && $id === null) ||
            ($resource === 'auth' && $id === 'me' && $aksi === null)
        ) {

            if ($method !== 'GET') {
                kirim(['status' => 'error', 'pesan' => 'Method tidak diizinkan'], 405);
            }

            kirim([
                'status' => 'sukses',
                'data' => [
                    'id' => (int) $pengguna['sub'],
                    'username' => $pengguna['username'],
                    'role' => $pengguna['role'],
                    'token_habis_pada' => date('Y-m-d H:i:s', $pengguna['exp'])
                ]
            ]);
        }

        // ============================================================
        // USERS
        // ============================================================

        elseif ($resource === 'users') {

            wajib_admin($pengguna);

            // GET /users
            if ($method === 'GET' && $id === null) {

                $page = parameter_int('page', 1);
                $limit = parameter_int('limit', 10, 1, 100);
                $offset = ($page - 1) * $limit;
                $q = trim($_GET['q'] ?? '');

                $where = '';
                $params = [];

                if ($q !== '') {
                    $where = "WHERE nama LIKE ? OR username LIKE ? OR email LIKE ? OR role LIKE ?";
                    $cari = "%$q%";
                    $params = [$cari, $cari, $cari, $cari];
                }

                $stmt = $db->prepare("SELECT COUNT(*) FROM users $where");
                $stmt->execute($params);
                $total = (int) $stmt->fetchColumn();

                $stmt = $db->prepare(
                    "SELECT id, nama, username, email, role
                     FROM users $where
                     ORDER BY id DESC LIMIT ? OFFSET ?"
                );

                foreach ($params as $i => $param) {
                    $stmt->bindValue($i + 1, $param);
                }

                $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
                $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
                $stmt->execute();

                respons_paginasi($stmt->fetchAll(PDO::FETCH_ASSOC), $total, $page, $limit);
            }

            // PATCH /users/{id}/role
            elseif ($method === 'PATCH' && $id !== null && $aksi === 'role') {

                if (!ctype_digit($id)) {
                    kirim(['status' => 'error', 'pesan' => 'ID pengguna tidak valid'], 400);
                }

                if (!is_array($input) || !isset($input['role'])) {
                    kirim(['status' => 'error', 'pesan' => 'Role wajib diisi'], 422);
                }

                $role_baru = $input['role'];
                $roles = ['admin', 'panitia', 'pembeli'];

                if (!in_array($role_baru, $roles, true)) {
                    kirim(['status' => 'error', 'pesan' => 'Role tidak valid'], 422);
                }

                if ((int) $id === (int) $pengguna['sub']) {
                    kirim(['status' => 'error', 'pesan' => 'Anda tidak dapat mengubah role akun sendiri'], 409);
                }

                $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
                $stmt->execute([$id]);

                if (!$stmt->fetch()) {
                    kirim(['status' => 'error', 'pesan' => 'Pengguna tidak ditemukan'], 404);
                }

                $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$role_baru, $id]);

                kirim([
                    'status' => 'sukses',
                    'pesan' => 'Role pengguna berhasil diperbarui',
                    'data' => ['id' => (int) $id, 'role' => $role_baru]
                ]);
            }

            else {
                kirim(['status' => 'error', 'pesan' => 'Endpoint users tidak ditemukan'], 404);
            }
        }

        // ============================================================
        // TIKET
        // ============================================================

        elseif ($resource === 'tiket' && $aksi === null) {

            if ($id !== null && !ctype_digit($id)) {
                kirim(['status' => 'error', 'pesan' => 'ID tiket harus berupa angka'], 400);
            }

            // GET /tiket
            if ($method === 'GET' && $id === null) {

                $page = parameter_int('page', 1);
                $limit = parameter_int('limit', 10, 1, 100);
                $offset = ($page - 1) * $limit;
                $q = trim($_GET['q'] ?? '');

                $sort = $_GET['sort'] ?? 'id';
                $arah = strtoupper($_GET['order'] ?? 'ASC');

                $kolom_sort = [
                    'id' => 'id',
                    'nama_event' => 'nama_event',
                    'tanggal' => 'tanggal',
                    'harga' => 'harga',
                    'kuota' => 'kuota'
                ];

                if (!isset($kolom_sort[$sort])) {
                    kirim(['status' => 'error', 'pesan' => 'Kolom sort tidak valid'], 422);
                }

                if (!in_array($arah, ['ASC', 'DESC'], true)) {
                    kirim(['status' => 'error', 'pesan' => 'Order harus ASC atau DESC'], 422);
                }

                $where = '';
                $params = [];

                if ($q !== '') {
                    $where = "WHERE kode_tiket LIKE ? OR nama_event LIKE ? OR kategori LIKE ? OR lokasi LIKE ?";
                    $cari = "%$q%";
                    $params = [$cari, $cari, $cari, $cari];
                }

                $stmt = $db->prepare("SELECT COUNT(*) FROM tiket $where");
                $stmt->execute($params);
                $total = (int) $stmt->fetchColumn();

                $sql = "SELECT * FROM tiket $where
                        ORDER BY {$kolom_sort[$sort]} $arah
                        LIMIT ? OFFSET ?";

                $stmt = $db->prepare($sql);

                foreach ($params as $i => $param) {
                    $stmt->bindValue($i + 1, $param);
                }

                $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
                $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
                $stmt->execute();

                respons_paginasi($stmt->fetchAll(PDO::FETCH_ASSOC), $total, $page, $limit);
            }

            // GET /tiket/{id}
            elseif ($method === 'GET' && $id !== null) {

                $tiket = ambil_data_tiket($db, $id);

                if (!$tiket) {
                    kirim(['status' => 'error', 'pesan' => 'Tiket tidak ditemukan'], 404);
                }

                kirim(['status' => 'sukses', 'data' => $tiket]);
            }

            // POST /tiket
            elseif ($method === 'POST' && $id === null) {

                wajib_role_salah_satu($pengguna, ['admin', 'panitia']);
                cek_input_tiket($input);

                $stmt = $db->prepare("SELECT id FROM tiket WHERE kode_tiket = ?");
                $stmt->execute([trim($input['kode_tiket'])]);

                if ($stmt->fetch()) {
                    kirim(['status' => 'error', 'pesan' => 'Kode tiket sudah terdaftar'], 409);
                }

                $panitia_id = null;

                if ($pengguna['role'] === 'panitia') {
                    $panitia_id = (int) $pengguna['sub'];
                } elseif (isset($input['panitia_id'])) {
                    $panitia_id = (int) $input['panitia_id'];
                }

                if ($panitia_id !== null) {
                    $stmt = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'panitia'");
                    $stmt->execute([$panitia_id]);

                    if (!$stmt->fetch()) {
                        kirim(['status' => 'error', 'pesan' => 'Panitia tidak ditemukan'], 422);
                    }
                }

                $stmt = $db->prepare(
                    "INSERT INTO tiket
                    (kode_tiket, nama_event, kategori, tanggal, lokasi, harga, kuota, deskripsi, panitia_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    trim($input['kode_tiket']),
                    trim($input['nama_event']),
                    trim($input['kategori']),
                    $input['tanggal'],
                    trim($input['lokasi']),
                    $input['harga'],
                    $input['kuota'],
                    trim($input['deskripsi'] ?? ''),
                    $panitia_id
                ]);
                kirim([
                    'status' => 'sukses',
                    'pesan' => 'Tiket berhasil ditambahkan',
                    'id' => (int) $db->lastInsertId()
                ], 201);
            }

            // PUT /tiket/{id}
            elseif ($method === 'PUT' && $id !== null) {

                wajib_role_salah_satu($pengguna, ['admin', 'panitia']);
                cek_input_tiket($input);

                $tiket = ambil_data_tiket($db, $id);

                if (!$tiket) {
                    kirim(['status' => 'error', 'pesan' => 'Tiket tidak ditemukan'], 404);
                }

                cek_kepemilikan_tiket($db, $pengguna, $id);

                $stmt = $db->prepare(
                    "SELECT id FROM tiket WHERE kode_tiket = ? AND id <> ?"
                );
                $stmt->execute([trim($input['kode_tiket']), $id]);

                if ($stmt->fetch()) {
                    kirim(['status' => 'error', 'pesan' => 'Kode tiket sudah digunakan'], 409);
                }

                $stmt = $db->prepare(
                    "UPDATE tiket SET
                    kode_tiket = ?, nama_event = ?, kategori = ?,
                    tanggal = ?, lokasi = ?, harga = ?, kuota = ?, deskripsi = ?
                    WHERE id = ?"
                );

                $stmt->execute([
                    trim($input['kode_tiket']),
                    trim($input['nama_event']),
                    trim($input['kategori']),
                    $input['tanggal'],
                    trim($input['lokasi']),
                    $input['harga'],
                    $input['kuota'],
                    trim($input['deskripsi'] ?? ''),
                    $id
                ]);

                kirim(['status' => 'sukses', 'pesan' => 'Data tiket berhasil diubah']);
            }

            // DELETE /tiket/{id}
            elseif ($method === 'DELETE' && $id !== null) {

                wajib_role_salah_satu($pengguna, ['admin', 'panitia']);

                $tiket = ambil_data_tiket($db, $id);

                if (!$tiket) {
                    kirim(['status' => 'error', 'pesan' => 'Tiket tidak ditemukan'], 404);
                }

                cek_kepemilikan_tiket($db, $pengguna, $id);

                $stmt = $db->prepare("DELETE FROM tiket WHERE id = ?");
                $stmt->execute([$id]);

                kirim(['status' => 'sukses', 'pesan' => 'Tiket berhasil dihapus']);
            }

            else {
                kirim(['status' => 'error', 'pesan' => 'Method tidak diizinkan untuk endpoint tiket'], 405);
            }
        }

        // ============================================================
        // PEMESANAN
        // ============================================================

        elseif ($resource === 'pemesanan') {

            // POST /pemesanan
            if ($method === 'POST' && $id === null && $aksi === null) {

                wajib_role_salah_satu($pengguna, ['pembeli']);

                if (!is_array($input) || !isset($input['tiket_id'], $input['jumlah'])) {
                    kirim(['status' => 'error', 'pesan' => 'ID tiket dan jumlah wajib diisi'], 422);
                }

                if (
                    filter_var($input['tiket_id'], FILTER_VALIDATE_INT) === false ||
                    (int) $input['tiket_id'] < 1
                ) {
                    kirim(['status' => 'error', 'pesan' => 'ID tiket tidak valid'], 422);
                }

                if (
                    filter_var($input['jumlah'], FILTER_VALIDATE_INT) === false ||
                    (int) $input['jumlah'] < 1 ||
                    (int) $input['jumlah'] > 10
                ) {
                    kirim(['status' => 'error', 'pesan' => 'Jumlah tiket minimal 1 dan maksimal 10'], 422);
                }

                $tiket_id = (int) $input['tiket_id'];
                $jumlah = (int) $input['jumlah'];

                try {
                    $db->beginTransaction();

                    $stmt = $db->prepare("SELECT * FROM tiket WHERE id = ? FOR UPDATE");
                    $stmt->execute([$tiket_id]);
                    $tiket = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$tiket) {
                        $db->rollBack();
                        kirim(['status' => 'error', 'pesan' => 'Tiket tidak ditemukan'], 404);
                    }

                    if ((int) $tiket['kuota'] < $jumlah) {
                        $db->rollBack();
                        kirim(['status' => 'error', 'pesan' => 'Kuota tiket tidak mencukupi'], 409);
                    }

                    $harga_satuan = (float) $tiket['harga'];
                    $total_harga = $harga_satuan * $jumlah;

                    $kode_pemesanan = 'PSN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));

                    $stmt = $db->prepare(
                        "INSERT INTO pemesanan
                        (kode_pemesanan, user_id, tiket_id, jumlah, harga_satuan, total_harga, status)
                        VALUES (?, ?, ?, ?, ?, ?, 'menunggu')"
                    );

                    $stmt->execute([
                        $kode_pemesanan,
                        (int) $pengguna['sub'],
                        $tiket_id,
                        $jumlah,
                        $harga_satuan,
                        $total_harga
                    ]);

                    $id_pemesanan = (int) $db->lastInsertId();

                    $stmt = $db->prepare("UPDATE tiket SET kuota = kuota - ? WHERE id = ?");
                    $stmt->execute([$jumlah, $tiket_id]);

                    $db->commit();

                    kirim([
                        'status' => 'sukses',
                        'pesan' => 'Pemesanan tiket berhasil dibuat',
                        'data' => [
                            'id' => $id_pemesanan,
                            'kode_pemesanan' => $kode_pemesanan,
                            'nama_event' => $tiket['nama_event'],
                            'jumlah' => $jumlah,
                            'harga_satuan' => $harga_satuan,
                            'total_harga' => $total_harga,
                            'status' => 'menunggu'
                        ]
                    ], 201);

                } catch (Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $e;
                }
            }

            // GET /pemesanan
            elseif ($method === 'GET' && $id === null && $aksi === null) {

                $page = parameter_int('page', 1);
                $limit = parameter_int('limit', 10, 1, 100);
                $offset = ($page - 1) * $limit;

                $where = '';
                $params = [];

                if ($pengguna['role'] !== 'admin') {
                    $where = "WHERE p.user_id = ?";
                    $params[] = (int) $pengguna['sub'];
                }

                $stmt = $db->prepare("SELECT COUNT(*) FROM pemesanan p $where");
                $stmt->execute($params);
                $total = (int) $stmt->fetchColumn();

                $stmt = $db->prepare(
                    "SELECT p.*, u.username, t.kode_tiket, t.nama_event, t.tanggal, t.lokasi
                     FROM pemesanan p
                     JOIN users u ON p.user_id = u.id
                     JOIN tiket t ON p.tiket_id = t.id
                     $where
                     ORDER BY p.id DESC LIMIT ? OFFSET ?"
                );

                foreach ($params as $i => $param) {
                    $stmt->bindValue($i + 1, $param);
                }

                $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
                $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
                $stmt->execute();

                respons_paginasi($stmt->fetchAll(PDO::FETCH_ASSOC), $total, $page, $limit);
            }

            // GET /pemesanan/{id}
            elseif ($method === 'GET' && $id !== null && $aksi === null) {

                if (!ctype_digit($id)) {
                    kirim(['status' => 'error', 'pesan' => 'ID pemesanan tidak valid'], 400);
                }

                $stmt = $db->prepare(
                    "SELECT p.*, u.username, t.kode_tiket, t.nama_event, t.tanggal, t.lokasi
                     FROM pemesanan p
                     JOIN users u ON p.user_id = u.id
                     JOIN tiket t ON p.tiket_id = t.id
                     WHERE p.id = ?"
                );
                $stmt->execute([$id]);
                $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$pesanan) {
                    kirim(['status' => 'error', 'pesan' => 'Pemesanan tidak ditemukan'], 404);
                }

                if (
                    $pengguna['role'] !== 'admin' &&
                    (int) $pesanan['user_id'] !== (int) $pengguna['sub']
                ) {
                    kirim(['status' => 'error', 'pesan' => 'Anda tidak memiliki akses ke pesanan ini'], 403);
                }

                kirim(['status' => 'sukses', 'data' => $pesanan]);
            }

            // PUT /pemesanan/{id}/status
            elseif ($method === 'PUT' && $id !== null && $aksi === 'status') {

                wajib_admin($pengguna);

                if (!ctype_digit($id)) {
                    kirim(['status' => 'error', 'pesan' => 'ID pemesanan tidak valid'], 400);
                }

                if (!is_array($input) || !isset($input['status']) || !is_string($input['status'])) {
                    kirim(['status' => 'error', 'pesan' => 'Status wajib diisi'], 422);
                }

                $status_baru = $input['status'];
                $daftar_status = ['menunggu', 'dikonfirmasi', 'dibatalkan', 'selesai'];

                if (!in_array($status_baru, $daftar_status, true)) {
                    kirim(['status' => 'error', 'pesan' => 'Status pemesanan tidak valid'], 422);
                }

                try {
                    $db->beginTransaction();

                    $stmt = $db->prepare("SELECT * FROM pemesanan WHERE id = ? FOR UPDATE");
                    $stmt->execute([$id]);
                    $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$pesanan) {
                        $db->rollBack();
                        kirim(['status' => 'error', 'pesan' => 'Pemesanan tidak ditemukan'], 404);
                    }

                    $status_lama = $pesanan['status'];

                    if ($status_lama === $status_baru) {
                        $db->rollBack();
                        kirim(['status' => 'error', 'pesan' => 'Status pemesanan sudah sama'], 409);
                    }

                    if (in_array($status_lama, ['dibatalkan', 'selesai'], true)) {
                        $db->rollBack();
                        kirim(['status' => 'error', 'pesan' => 'Pesanan yang sudah dibatalkan atau selesai tidak dapat diubah'], 409);
                    }

                    if ($status_baru === 'dibatalkan') {
                        $stmt = $db->prepare("UPDATE tiket SET kuota = kuota + ? WHERE id = ?");
                        $stmt->execute([(int) $pesanan['jumlah'], (int) $pesanan['tiket_id']]);
                    }

                    $stmt = $db->prepare("UPDATE pemesanan SET status = ? WHERE id = ?");
                    $stmt->execute([$status_baru, $id]);

                    $db->commit();

                    kirim([
                        'status' => 'sukses',
                        'pesan' => 'Status pemesanan berhasil diperbarui',
                        'data' => [
                            'id' => (int) $id,
                            'status_sebelumnya' => $status_lama,
                            'status_sekarang' => $status_baru
                        ]
                    ]);

                } catch (Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    throw $e;
                }
            }

            // GET /pemesanan/{id}/qr
            elseif ($method === 'GET' && $id !== null && $aksi === 'qr') {

                if (!ctype_digit($id)) {
                    kirim(['status' => 'error', 'pesan' => 'ID pemesanan tidak valid'], 400);
                }

                $stmt = $db->prepare("SELECT * FROM pemesanan WHERE id = ?");
                $stmt->execute([$id]);
                $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$pesanan) {
                    kirim(['status' => 'error', 'pesan' => 'Pemesanan tidak ditemukan'], 404);
                }

                if (
                    $pengguna['role'] !== 'admin' &&
                    (int) $pesanan['user_id'] !== (int) $pengguna['sub']
                ) {
                    kirim(['status' => 'error', 'pesan' => 'Anda tidak memiliki akses ke pesanan ini'], 403);
                }

                $isi_qr = $pesanan['kode_pemesanan'];

                $url_qr = 'https://api.qrserver.com/v1/create-qr-code/?' .
                    http_build_query([
                        'size' => '300x300',
                        'data' => $isi_qr
                    ]);

                $ch = curl_init($url_qr);

                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 5,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER => ['Accept: image/png']
                ]);

                $gambar_qr = curl_exec($ch);
                $kode_http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $tipe_konten = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
                $error_curl = curl_error($ch);

                curl_close($ch);

                if (
                    $gambar_qr === false ||
                    $kode_http !== 200 ||
                    strpos((string) $tipe_konten, 'image/') !== 0
                ) {
                    error_log('QR Server error: ' . $error_curl);

                    kirim([
                        'status' => 'error',
                        'pesan' => 'Layanan QR sedang tidak tersedia'
                    ], 503);
                }

                kirim([
                    'status' => 'sukses',
                    'pesan' => 'QR pemesanan berhasil dibuat',
                    'data' => [
                        'kode_pemesanan' => $isi_qr,
                        'qr_url' => $url_qr
                    ]
                ]);
            }

            else {
                kirim(['status' => 'error', 'pesan' => 'Endpoint pemesanan tidak ditemukan'], 404);
            }
        }

        // ============================================================
        // LOG API
        // GET /log atau GET /logs
        // ============================================================

        elseif (
            ($resource === 'log' || $resource === 'logs') &&
            $method === 'GET' &&
            $id === null
        ) {

            wajib_admin($pengguna);

            $page = parameter_int('page', 1);
            $limit = parameter_int('limit', 20, 1, 100);
            $offset = ($page - 1) * $limit;

            $where = [];
            $params = [];

            if (isset($_GET['status']) && $_GET['status'] !== '') {
                $where[] = 'status = ?';
                $params[] = (int) $_GET['status'];
            }

            if (isset($_GET['username']) && $_GET['username'] !== '') {
                $where[] = 'username = ?';
                $params[] = trim($_GET['username']);
            }

            $kondisi = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $stmt = $db->prepare("SELECT COUNT(*) FROM log_api $kondisi");
            $stmt->execute($params);
            $total = (int) $stmt->fetchColumn();

            $stmt = $db->prepare(
                "SELECT id, waktu, method, path, status, duration_ms, ip, username, pesan
                 FROM log_api $kondisi
                 ORDER BY id DESC LIMIT ? OFFSET ?"
            );

            foreach ($params as $i => $param) {
                $stmt->bindValue($i + 1, $param);
            }

            $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
            $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
            $stmt->execute();

            respons_paginasi($stmt->fetchAll(PDO::FETCH_ASSOC), $total, $page, $limit);
        }

        else {
            kirim(['status' => 'error', 'pesan' => 'Alamat atau endpoint tidak ditemukan'], 404);
        }
    }

} catch (PDOException $e) {

    error_log('API Tiket Event - Database Error: ' . $e->getMessage());

    kirim([
        'status' => 'error',
        'pesan' => 'Terjadi kesalahan pada database'
    ], 500);

} catch (Throwable $e) {

    error_log('API Tiket Event - Error: ' . $e->getMessage());

    kirim([
        'status' => 'error',
        'pesan' => 'Terjadi kesalahan pada server'
    ], 500);
}

// =====================================================================
// VALIDASI INPUT TIKET
// =====================================================================

function cek_input_tiket($input)
{
    if (!is_array($input)) {
        kirim(['status' => 'error', 'pesan' => 'Kirim data dalam format JSON yang benar'], 400);
    }

    $field_wajib = [
        'kode_tiket',
        'nama_event',
        'kategori',
        'tanggal',
        'lokasi',
        'harga',
        'kuota'
    ];

    foreach ($field_wajib as $field) {
        if (
            !array_key_exists($field, $input) ||
            $input[$field] === null ||
            (is_string($input[$field]) && trim($input[$field]) === '')
        ) {
            kirim(['status' => 'error', 'pesan' => "Field $field wajib diisi"], 422);
        }
    }

    foreach (['kode_tiket', 'nama_event', 'kategori', 'tanggal', 'lokasi'] as $field) {
        if (!is_string($input[$field])) {
            kirim(['status' => 'error', 'pesan' => "Field $field harus berupa teks"], 422);
        }
    }

    $batas_panjang = [
        'kode_tiket' => 20,
        'nama_event' => 100,
        'kategori' => 50,
        'lokasi' => 100
    ];

    foreach ($batas_panjang as $field => $batas) {
        if (strlen(trim($input[$field])) > $batas) {
            kirim(['status' => 'error', 'pesan' => "Field $field maksimal $batas karakter"], 422);
        }
    }

    if (!is_numeric($input['harga']) || $input['harga'] < 0) {
        kirim(['status' => 'error', 'pesan' => 'Harga harus berupa angka dan tidak boleh negatif'], 422);
    }

    if (
        filter_var($input['kuota'], FILTER_VALIDATE_INT) === false ||
        (int) $input['kuota'] < 0
    ) {
        kirim(['status' => 'error', 'pesan' => 'Kuota harus berupa bilangan bulat dan tidak boleh negatif'], 422);
    }

    $tanggal = DateTime::createFromFormat('!Y-m-d', $input['tanggal']);

    if (!$tanggal || $tanggal->format('Y-m-d') !== $input['tanggal']) {
        kirim(['status' => 'error', 'pesan' => 'Tanggal harus menggunakan format YYYY-MM-DD yang valid'], 422);
    }
    if (isset($input['deskripsi'])) {
        if (!is_string($input['deskripsi'])) {
            kirim([
                'status' => 'error',
                'pesan' => 'Deskripsi harus berupa teks'
            ], 422);
        }

        if (strlen($input['deskripsi']) > 2000) {
            kirim([
                'status' => 'error',
                'pesan' => 'Deskripsi maksimal 2000 karakter'
            ], 422);
        }
    }
}