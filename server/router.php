
<?php
// =====================================================================
// router.php - Router untuk API Tiket Event
//
// File ini digunakan jika API dijalankan menggunakan PHP Built-in Server
// (php -S), bukan Apache.
//
// PHP Built-in Server tidak membaca file .htaccess.
// Oleh karena itu, router.php digunakan untuk mengarahkan request
// menuju index.php.
// =====================================================================


// ---------------------------------------------------------------------
// 1. MENENTUKAN SCRIPT UTAMA
// Mengatur SCRIPT_NAME agar index.php mengenali folder aplikasi
// sebagai lokasi utama pemrosesan request.
// ---------------------------------------------------------------------
$_SERVER['SCRIPT_NAME'] = '/index.php';


// ---------------------------------------------------------------------
// 2. MENGARAHKAN REQUEST KE INDEX.PHP
// Semua request yang masuk akan diproses oleh index.php.
// File tersebut bertugas menjalankan routing, autentikasi,
// operasi database, dan mengirim respons JSON.
// ---------------------------------------------------------------------
require __DIR__ . '/index.php';
