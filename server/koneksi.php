
<?php
// ============================================================
// KONEKSI DATABASE API TIKET EVENT
// Konfigurasi menggunakan file .env
// ============================================================

// Lokasi file .env pada folder utama proyek.
$lokasi_env = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';

// Memeriksa apakah file .env tersedia.
if (!file_exists($lokasi_env)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'status' => 'error',
        'pesan' => 'File konfigurasi .env tidak ditemukan'
    ]);

    exit;
}

// Membaca konfigurasi dari file .env.
$config = parse_ini_file($lokasi_env, false, INI_SCANNER_RAW);

if ($config === false) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'status' => 'error',
        'pesan' => 'Konfigurasi aplikasi tidak dapat dibaca'
    ]);

    exit;
}

// Mengambil konfigurasi database.
$host = $config['DB_HOST'] ?? 'localhost';
$port = $config['DB_PORT'] ?? '3306';
$user = $config['DB_USER'] ?? 'root';
$pass = $config['DB_PASS'] ?? '';
$nama_db = $config['DB_NAME'] ?? 'db_tiket_event';

// Mengambil konfigurasi JWT.
$jwt_secret = $config['JWT_SECRET'] ?? '';

// Maksimal masa berlaku JWT adalah 3600 detik (1 jam).
$jwt_berlaku = min(
    3600,
    max(60, (int) ($config['JWT_EXPIRES'] ?? 3600))
);

// Batas maksimal percobaan login per menit.
$batas_login = max(
    1,
    (int) ($config['LOGIN_RATE_LIMIT'] ?? 5)
);

// Batas maksimal request umum per menit.
$batas_umum = max(
    1,
    (int) ($config['API_RATE_LIMIT'] ?? 120)
);

// Memastikan JWT Secret sudah dikonfigurasi.
if (strlen($jwt_secret) < 32) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'status' => 'error',
        'pesan' => 'JWT Secret belum dikonfigurasi dengan benar'
    ]);

    exit;
}

// ============================================================
// MEMBUAT KONEKSI PDO
// ============================================================

try {
    $db = new PDO(
        "mysql:host=$host;port=$port;dbname=$nama_db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => false
        ]
    );

} catch (PDOException $e) {

    // Mencatat detail kesalahan hanya pada server.
    error_log('Koneksi database gagal: ' . $e->getMessage());

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'status' => 'error',
        'pesan' => 'Tidak bisa terhubung ke database'
    ]);

    exit;
}
