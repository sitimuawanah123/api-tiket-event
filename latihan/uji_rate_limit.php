
<?php
// =====================================================================
// LATIHAN/uji_rate_limit.php
// Tujuan: Menguji apakah pembatasan request (rate limiting) umum
// pada API Tiket Event sudah berjalan.
//
// Program mengirimkan banyak request secara cepat ke server.
// Server seharusnya menerima beberapa request pertama, kemudian
// menolak request berikutnya dengan status HTTP 429.
//
// Jalankan melalui terminal dari folder proyek:
// php LATIHAN/uji_rate_limit.php http://localhost/api-tiket-event/SERVER
//
// Catatan:
// Setelah pengujian, tunggu sekitar 1 menit sebelum menguji API lagi.
// =====================================================================


// Mengambil alamat API dari argumen terminal.
// Jika tidak diberikan, gunakan alamat API Tiket Event secara default.
$base = isset($argv[1])
    ? rtrim($argv[1], '/')
    : 'http://localhost/api-tiket-event/SERVER';


// Menentukan jumlah request yang akan dikirimkan ke server.
$total = 150;


// Menyediakan array untuk menghitung jumlah setiap status HTTP.
// Contoh: [200 => 10, 429 => 140].
$hitung = [];


// Melakukan pengiriman request secara berulang.
for ($i = 1; $i <= $total; $i++) {

    // Membuat request GET ke endpoint utama API.
    // Endpoint ini digunakan untuk menguji pembatasan request.
    $ch = curl_init($base . '/');

    // Mengatur agar hasil response disimpan dan tidak langsung ditampilkan.
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    // Mengirim request ke server.
    curl_exec($ch);

    // Mengambil kode status HTTP dari response server.
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    // Menutup koneksi cURL setelah request selesai.
    curl_close($ch);


    // Jika status belum pernah ditemukan, mulai hitung dari nol.
    if (!isset($hitung[$status])) {
        $hitung[$status] = 0;
    }

    // Menambahkan jumlah kemunculan status tersebut.
    $hitung[$status]++;
}


// Menampilkan informasi hasil pengujian.
echo "Mengirim $total request cepat ke $base\n";


// Menampilkan jumlah request berdasarkan status HTTP.
foreach ($hitung as $status => $jumlah) {
    echo "  Status HTTP $status : $jumlah kali\n";
}


// Memberikan kesimpulan sederhana berdasarkan hasil pengujian.
if (isset($hitung[429])) {
    echo "Rate limiting bekerja karena server mengembalikan status 429.\n";
} else {
    echo "Belum ditemukan status 429. Periksa konfigurasi rate limiting.\n";
}

?>
