
<?php
// ================================================================
// JWT DEMO - API TIKET EVENT
// Mata Kuliah: Teknologi Berbasis Server
//
// Program ini digunakan untuk mempelajari cara kerja JWT
// tanpa harus mengirim request ke server API.
//
// Jalankan melalui terminal:
// php LATIHAN/jwt_demo.php
//
// Tujuan:
// 1. Membuat token JWT.
// 2. Membaca header dan payload token.
// 3. Memeriksa keaslian token.
// 4. Membuktikan token palsu ditolak.
// 5. Membuktikan token kedaluwarsa ditolak.
// 6. Mempelajari hash password.
// ================================================================


// Memanggil file jwt.php yang berisi fungsi pembuatan
// dan pemeriksaan token JWT.
require __DIR__ . '/../SERVER/jwt.php';


// Secret key khusus latihan.
// Nilainya harus sama ketika membuat dan memeriksa token.
$rahasia = 'kunci-rahasia-untuk-latihan';


// ================================================================
// 1. MEMBUAT TOKEN JWT
// ================================================================

echo "1. MEMBUAT TOKEN JWT\n";

// Membuat token dengan informasi pengguna.
// sub      = ID pengguna.
// username = nama akun.
// role     = hak akses pengguna.
// Masa berlaku token adalah 3600 detik atau 1 jam.
$token = buat_token([
    'sub' => 1,
    'username' => 'budi',
    'role' => 'user'
], $rahasia, 3600);

// Menampilkan token JWT yang berhasil dibuat.
echo "   Token: $token\n\n";


// ================================================================
// 2. MEMBACA ISI TOKEN JWT
// JWT menggunakan encoding Base64URL, bukan enkripsi.
// ================================================================

echo "2. MEMBACA ISI TOKEN JWT\n";

// Memisahkan token menjadi tiga bagian:
// header, payload, dan signature.
list($h, $p, $t) = explode('.', $token);

// Menampilkan header yang sudah diterjemahkan.
echo "   Header  : " . base64url_decode($h) . "\n";

// Menampilkan payload yang sudah diterjemahkan.
echo "   Payload : " . base64url_decode($p) . "\n";

// Signature merupakan tanda tangan digital untuk memeriksa
// apakah isi token telah diubah.
echo "   Signature: $t\n\n";


// ================================================================
// 3. MEMERIKSA TOKEN ASLI
// ================================================================

echo "3. MEMERIKSA TOKEN ASLI\n";

// Memeriksa token menggunakan secret key yang benar.
$hasil = cek_token($token, $rahasia);

// Jika hasil tidak null, token dinyatakan sah.
if ($hasil !== null) {
    echo "   SAH\n";
    echo "   Username: " . $hasil['username'] . "\n";
    echo "   Role    : " . $hasil['role'] . "\n";
} else {
    // Jika token tidak valid, hasil pemeriksaan bernilai null.
    echo "   DITOLAK\n";
}

echo "\n";


// ================================================================
// 4. MENGUJI TOKEN PALSU
// Membuktikan bahwa perubahan payload membuat signature tidak cocok.
// ================================================================

echo "4. MENGUBAH ROLE USER MENJADI ADMIN\n";

// Membuat payload palsu dengan role admin.
// Penyerang mengubah informasi role tanpa mengetahui secret key.
$payloadPalsu = base64url_encode(json_encode([
    'sub' => 1,
    'username' => 'budi',
    'role' => 'admin',
    'exp' => time() + 3600
]));

// Menggabungkan payload palsu dengan signature token lama.
// Signature lama tidak cocok dengan payload yang telah diubah.
$tokenPalsu = "$h.$payloadPalsu.$t";

// Memeriksa token palsu.
$hasil = cek_token($tokenPalsu, $rahasia);

echo "   " . ($hasil !== null
    ? "SAH (BERBAHAYA!)"
    : "DITOLAK -> tanda tangan tidak cocok dengan payload baru"
) . "\n\n";


// ================================================================
// 5. MENGUJI SECRET KEY YANG BERBEDA
// ================================================================

echo "5. MEMERIKSA TOKEN DENGAN SECRET KEY BERBEDA\n";

// Token yang dibuat menggunakan satu secret key
// tidak dapat diverifikasi menggunakan secret key lain.
$hasil = cek_token($token, 'kunci-lain');

echo "   " . ($hasil !== null ? "SAH" : "DITOLAK") . "\n\n";


// ================================================================
// 6. MENGUJI TOKEN KEDALUWARSA
// ================================================================

echo "6. MEMERIKSA TOKEN KEDALUWARSA\n";

// Membuat token dengan masa berlaku -10 detik.
// Artinya waktu kedaluwarsa sudah lewat sejak token dibuat.
$kadaluwarsa = buat_token([
    'sub' => 1,
    'username' => 'budi',
    'role' => 'user'
], $rahasia, -10);

// Memeriksa token yang sudah kedaluwarsa.
$hasil = cek_token($kadaluwarsa, $rahasia);

// Token harus ditolak karena waktu exp sudah lewat.
echo "   " . ($hasil !== null
    ? "SAH (BERBAHAYA!)"
    : "DITOLAK -> token sudah kedaluwarsa"
) . "\n\n";


// ================================================================
// 7. MEMPELAJARI HASH PASSWORD
// Password disimpan dalam bentuk hash agar tidak disimpan
// sebagai teks biasa di database.
// ================================================================

echo "7. HASH PASSWORD\n";

// Mengubah password menjadi hash menggunakan algoritma bawaan PHP.
$hash = password_hash('budi123', PASSWORD_DEFAULT);

// Menampilkan hasil hash password.
echo "   Hash: $hash\n";

// Memeriksa apakah password yang dimasukkan cocok dengan hash.
echo "   Password budi123 cocok? "
    . (password_verify('budi123', $hash) ? 'Ya' : 'Tidak') . "\n";

// Memeriksa password yang salah.
echo "   Password salah cocok? "
    . (password_verify('salah', $hash) ? 'Ya' : 'Tidak') . "\n";

// Hash bersifat satu arah sehingga tidak digunakan
// untuk mengembalikan password asli.
echo "   Hash tidak dapat dikembalikan menjadi password asli.\n";
