
<?php

// =====================================================
// JWT - API TIKET EVENT
// Algoritma: HS256
// Masa berlaku maksimal: 3600 detik (1 jam)
// =====================================================


// =====================================================
// 1. BASE64 URL ENCODE
// =====================================================

function base64url_encode($teks)
{
    return rtrim(
        strtr(base64_encode($teks), '+/', '-_'),
        '='
    );
}


// =====================================================
// 2. BASE64 URL DECODE
// =====================================================

function base64url_decode($teks)
{
    if (!is_string($teks) || $teks === '') {
        return false;
    }

    // Hanya menerima karakter Base64 URL Safe.
    if (!preg_match('/^[A-Za-z0-9_-]+$/', $teks)) {
        return false;
    }

    $teks = strtr($teks, '-_', '+/');

    $sisa = strlen($teks) % 4;

    if ($sisa > 0) {
        $teks .= str_repeat('=', 4 - $sisa);
    }

    return base64_decode($teks, true);
}


// =====================================================
// 3. MEMBUAT TOKEN JWT
// =====================================================

function buat_token($payload, $rahasia, $detik)
{
    // Memastikan secret tersedia.
    if (!is_string($rahasia) || strlen($rahasia) < 32) {
        throw new InvalidArgumentException(
            'JWT Secret minimal 32 karakter'
        );
    }

    // Membatasi masa berlaku maksimal satu jam.
    $detik = min(3600, max(60, (int) $detik));

    $sekarang = time();

    // Header JWT.
    $header = [
        'alg' => 'HS256',
        'typ' => 'JWT'
    ];

    // Klaim waktu token.
    $payload['iat'] = $sekarang;
    $payload['exp'] = $sekarang + $detik;

    // Encode JSON.
    $header_json = json_encode($header);
    $payload_json = json_encode($payload);

    if ($header_json === false || $payload_json === false) {
        throw new RuntimeException(
            'Gagal membuat payload JWT'
        );
    }

    // Encode Base64 URL Safe.
    $header_encode = base64url_encode($header_json);
    $payload_encode = base64url_encode($payload_json);

    // Gabungkan header dan payload.
    $data = $header_encode . '.' . $payload_encode;

    // Buat signature HS256.
    $signature = hash_hmac(
        'sha256',
        $data,
        $rahasia,
        true
    );

    $signature_encode = base64url_encode($signature);

    // Hasil akhir JWT.
    return $data . '.' . $signature_encode;
}


// =====================================================
// 4. MEMERIKSA TOKEN JWT
// =====================================================

function cek_token($token, $rahasia)
{
    // Pastikan token berbentuk string.
    if (!is_string($token) || $token === '') {
        return null;
    }

    // Pisahkan token menjadi tiga bagian.
    $bagian = explode('.', $token);

    if (count($bagian) !== 3) {
        return null;
    }

    [$header, $payload, $signature] = $bagian;

    // Decode header dan payload.
    $header_asli = base64url_decode($header);
    $payload_asli = base64url_decode($payload);

    if ($header_asli === false || $payload_asli === false) {
        return null;
    }

    // Ubah JSON menjadi array.
    $data_header = json_decode($header_asli, true);
    $data_payload = json_decode($payload_asli, true);

    if (!is_array($data_header) || !is_array($data_payload)) {
        return null;
    }

    // -------------------------------------------------
    // 4A. VALIDASI HEADER
    // -------------------------------------------------

    if (
        ($data_header['alg'] ?? '') !== 'HS256' ||
        ($data_header['typ'] ?? '') !== 'JWT'
    ) {
        return null;
    }

    // -------------------------------------------------
    // 4B. VALIDASI SIGNATURE
    // -------------------------------------------------

    $data = $header . '.' . $payload;

    $signature_baru = base64url_encode(
        hash_hmac(
            'sha256',
            $data,
            $rahasia,
            true
        )
    );

    if (!hash_equals($signature_baru, $signature)) {
        return null;
    }

    // -------------------------------------------------
    // 4C. VALIDASI KLAIM WAJIB
    // -------------------------------------------------

    $klaim_wajib = [
        'sub',
        'username',
        'role',
        'iat',
        'exp'
    ];

    foreach ($klaim_wajib as $klaim) {
        if (!isset($data_payload[$klaim])) {
            return null;
        }
    }

    // Validasi tipe data.
    if (
        !is_numeric($data_payload['sub']) ||
        (int) $data_payload['sub'] <= 0 ||
        !is_string($data_payload['username']) ||
        trim($data_payload['username']) === '' ||
        !in_array(
            $data_payload['role'],
            ['admin', 'panitia', 'pembeli'],
            true
        ) ||
        !is_numeric($data_payload['iat']) ||
        !is_numeric($data_payload['exp'])
    ) {
        return null;
    }

    // -------------------------------------------------
    // 4D. VALIDASI WAKTU TOKEN
    // -------------------------------------------------

    $iat = (int) $data_payload['iat'];
    $exp = (int) $data_payload['exp'];
    $sekarang = time();

    // Token tidak boleh dibuat pada waktu mendatang.
    if ($iat > $sekarang) {
        return null;
    }

    // Token harus memiliki masa berlaku yang benar.
    if ($exp <= $iat || $exp <= $sekarang) {
        return null;
    }

    // Masa berlaku maksimal satu jam.
    if (($exp - $iat) > 3600) {
        return null;
    }

    // -------------------------------------------------
    // 4E. TOKEN VALID
    // -------------------------------------------------

    return $data_payload;
}

