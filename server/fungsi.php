
<?php
// =====================================================================
// fungsi.php
// Fungsi bantuan API Tiket Event:
// Logging, respons JSON, autentikasi JWT, otorisasi role,
// dan pembatasan request.
// =====================================================================

$username_log = null;

// Waktu awal request untuk menghitung durasi proses.
$waktu_mulai_request = microtime(true);


// ---------------------------------------------------------------------
// 1. CATAT LOG
// Mencatat aktivitas request ke tabel log_api.
// ---------------------------------------------------------------------
function catat_log($status, $pesan = '')
{
    global $db, $username_log, $waktu_mulai_request;

    $waktu = date('Y-m-d H:i:s');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
    $path = $_SERVER['REQUEST_URI'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

    // Menghitung durasi request dalam milidetik.
    $duration_ms = isset($waktu_mulai_request)
        ? (int) round((microtime(true) - $waktu_mulai_request) * 1000)
        : 0;

    $sql = "INSERT INTO log_api
            (waktu, method, path, status, duration_ms, ip, username, pesan)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        $waktu,
        $method,
        $path,
        $status,
        $duration_ms,
        $ip,
        $username_log,
        $pesan
    ]);
}


// ---------------------------------------------------------------------
// 2. KIRIM RESPONS JSON
// ---------------------------------------------------------------------
function kirim($data, $status = 200)
{
    $pesan = $data['pesan'] ?? 'OK';

    // Mencatat request sebelum respons dikirim.
    catat_log($status, $pesan);

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $data,
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
    );

    exit;
}


// ---------------------------------------------------------------------
// 3. AMBIL TOKEN JWT
// ---------------------------------------------------------------------
function ambil_token()
{
    $header = '';

    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if (preg_match('/^Bearer\s+(\S+)$/i', trim($header), $cocok)) {
        return $cocok[1];
    }

    return null;
}


// ---------------------------------------------------------------------
// 4. WAJIB LOGIN
// Memastikan pengguna memiliki JWT yang valid.
// ---------------------------------------------------------------------
function wajib_login()
{
    global $jwt_secret, $username_log;

    $token = ambil_token();
    $payload = $token ? cek_token($token, $jwt_secret) : null;

    if (!$payload) {
        header('WWW-Authenticate: Bearer');

        kirim([
            'status' => 'error',
            'pesan' => 'Token tidak ada, tidak valid, atau sudah kedaluwarsa'
        ], 401);
    }

    $username_log = $payload['username'] ?? null;

    return $payload;
}


// ---------------------------------------------------------------------
// 5. WAJIB ADMIN
// ---------------------------------------------------------------------
function wajib_admin($pengguna)
{
    if (($pengguna['role'] ?? '') !== 'admin') {
        kirim([
            'status' => 'error',
            'pesan' => 'Akses ditolak: hanya admin yang boleh'
        ], 403);
    }
}


// ---------------------------------------------------------------------
// 6. WAJIB PANITIA
// Hanya pengguna dengan role panitia yang boleh mengakses.
// ---------------------------------------------------------------------
function wajib_panitia($pengguna)
{
    if (($pengguna['role'] ?? '') !== 'panitia') {
        kirim([
            'status' => 'error',
            'pesan' => 'Akses ditolak: hanya panitia yang boleh'
        ], 403);
    }
}


// ---------------------------------------------------------------------
// 7. WAJIB ADMIN ATAU PANITIA
// Digunakan untuk fitur yang dapat dijalankan kedua role tersebut.
// ---------------------------------------------------------------------
function wajib_admin_atau_panitia($pengguna)
{
    $role = $pengguna['role'] ?? '';

    if (!in_array($role, ['admin', 'panitia'], true)) {
        kirim([
            'status' => 'error',
            'pesan' => 'Akses ditolak: hanya admin atau panitia yang boleh'
        ], 403);
    }
}


// ---------------------------------------------------------------------
// 8. PEMERIKSAAN ROLE
// Memeriksa apakah pengguna termasuk salah satu role yang diizinkan.
// ---------------------------------------------------------------------
function wajib_role($pengguna, $roles)
{
    if (!in_array($pengguna['role'] ?? '', $roles, true)) {
        kirim([
            'status' => 'error',
            'pesan' => 'Akses ditolak: role tidak memiliki izin'
        ], 403);
    }
}


// ---------------------------------------------------------------------
// 9. BATASI REQUEST
// Maksimal request mengikuti konfigurasi API_RATE_LIMIT.
// ---------------------------------------------------------------------
function batasi_request()
{
    global $db, $batas_umum;

    $semenit_lalu = date('Y-m-d H:i:s', time() - 60);

    $sql = "SELECT COUNT(*)
            FROM log_api
            WHERE ip = ? AND waktu >= ?";

    $stmt = $db->prepare($sql);

    $stmt->execute([
        $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN',
        $semenit_lalu
    ]);

    $jumlah = (int) $stmt->fetchColumn();

    if ($jumlah >= $batas_umum) {
        header('Retry-After: 60');

        kirim([
            'status' => 'error',
            'pesan' => 'Terlalu banyak request. Coba lagi 1 menit lagi'
        ], 429);
    }
}
