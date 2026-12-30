# API Tiket Event – EventTicket

Proyek Akhir mata kuliah **Teknologi Web Service** berupa REST API untuk pengelolaan penjualan tiket event berbasis web. Sistem ini dikembangkan menggunakan PHP, MySQL, PDO, dan JSON Web Token (JWT).

Aplikasi bernama **EventTicket** menyediakan fitur pengelolaan tiket event, pemesanan tiket, manajemen pengguna berdasarkan hak akses, serta pencatatan aktivitas API.

## 1. Teknologi yang Digunakan

- PHP
- MySQL/MariaDB
- PDO (PHP Data Objects)
- HTML, CSS, dan JavaScript
- JSON Web Token (JWT)
- Postman
- Swagger UI dan OpenAPI
- Laragon

## 2. Struktur Folder Proyek

```text
api-tiket-event/
├── client/
│   ├── index.html
│   └── test_client.php
├── database/
│   └── tiket.sql
├── docs/
│   └── openapi.yaml
├── postman/
│   └── API_Tiket_Event.postman_collection.json
├── server/
│   ├── .htaccess
│   ├── docs.php
│   ├── fungsi.php
│   ├── index.php
│   ├── jwt.php
│   ├── koneksi.php
│   ├── openapi.php
│   └── router.php
├── latihan/
├── .env
├── .env.example
└── README.md
```

## 3. Persiapan dan Konfigurasi Database

1. Jalankan Laragon.
2. Aktifkan MySQL.
3. Buka HeidiSQL.
4. Pilih database `db_tiket_event`.
5. Pastikan tabel berikut tersedia:
   - `users`
   - `tiket`
   - `pemesanan`
   - `log_api`

**Catatan:** Database yang sudah digunakan dan berisi data proyek tidak perlu dibuat ulang. File SQL lama harus diperiksa terlebih dahulu sebelum dijalankan karena dapat berisi perintah penghapusan tabel.

## 4. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`, kemudian sesuaikan konfigurasi database dan JWT.

Contoh konfigurasi:

```env
DB_HOST=localhost
DB_NAME=db_tiket_event
DB_USER=root
DB_PASS=

JWT_SECRET=isi_dengan_secret_random_64_karakter
JWT_EXPIRES=3600

LOGIN_RATE_LIMIT=5
API_RATE_LIMIT=120
```

Jangan membagikan file `.env` karena berisi konfigurasi dan secret aplikasi.

## 5. Menjalankan Server

Buka terminal PowerShell, kemudian jalankan:

```powershell
cd C:\laragon\www\tws\api-tiket-event
php -S localhost:8001 -t "C:\laragon\www\tws\api-tiket-event\server" "C:\laragon\www\tws\api-tiket-event\server\router.php"
```

Server berjalan pada alamat:

`http://localhost:8001`

## 6. Menjalankan Aplikasi Client

Buka browser dan akses:

`http://localhost:8001`

Client tersedia pada folder `client/index.html`. Jika menggunakan alamat tersebut, pastikan file client disajikan melalui konfigurasi server yang sesuai. Alternatifnya, buka file `client/index.html` melalui browser setelah server aktif.

Aplikasi EventTicket memiliki tampilan pengguna dan dashboard admin dengan tema gelap bernuansa ungu.

### Fitur Client

**Pengguna (Pembeli dan Panitia):**
- Registrasi akun dan login.
- Melihat daftar event.
- Mencari event berdasarkan nama.
- Memfilter event berdasarkan kategori.
- Melihat detail dan deskripsi event.
- Melakukan pemesanan tiket.
- Melihat riwayat pemesanan.
- Melihat detail pesanan.
- Menampilkan QR Code pemesanan.
- Melihat profil dan logout.

**Admin:**
- Melihat ringkasan data tiket, pemesanan, dan pengguna.
- Menambahkan, mengubah, dan menghapus tiket.
- Melihat data pemesanan.
- Mengubah status pemesanan.
- Mengelola role pengguna.
- Melihat log aktivitas API.
- Melihat profil admin.

Token autentikasi disimpan menggunakan `sessionStorage` dan dikirim melalui header `Authorization: Bearer`.

## 7. Hak Akses Pengguna

| Role | Hak Akses |
|---|---|
| Admin | Mengelola tiket, pemesanan, pengguna, role, dan log API. |
| Panitia | Mengelola tiket sesuai hak akses dan kepemilikan. |
| Pembeli | Melihat event dan melakukan pemesanan tiket. |

## 8. Fitur REST API

Sistem menyediakan beberapa kelompok endpoint:

- **Autentikasi:** registrasi, login, dan informasi pengguna yang sedang login.
- **Tiket:** melihat, menambahkan, mengubah, dan menghapus data tiket.
- **Pemesanan:** membuat dan melihat pemesanan serta mengelola statusnya.
- **Pengguna:** melihat data pengguna dan mengubah role.
- **Log API:** melihat catatan aktivitas permintaan API.
- **Integrasi eksternal:** layanan QR Code dan informasi cuaca.

Autentikasi menggunakan JWT dengan masa berlaku maksimal satu jam. Sistem juga menerapkan pembatasan akses berdasarkan role.

## 9. Integrasi Third-Party API

Proyek menggunakan layanan eksternal berikut:

1. **QR Server** – digunakan untuk menghasilkan QR Code berdasarkan informasi pemesanan tiket.
2. **Open-Meteo** – digunakan untuk memperoleh informasi cuaca berdasarkan lokasi.

Pemanggilan layanan eksternal dilakukan dari sisi server menggunakan cURL dengan pengaturan timeout dan penanganan kegagalan layanan.

## 10. Dokumentasi API

Dokumentasi API menggunakan OpenAPI dan Swagger UI.

- Dokumentasi Swagger UI: `http://localhost:8001/docs`
- Dokumentasi OpenAPI JSON: `http://localhost:8001/openapi.json`
- File spesifikasi OpenAPI: `docs/openapi.yaml`

Dokumentasi digunakan untuk melihat daftar endpoint, metode HTTP, parameter, autentikasi, dan format respons API.

## 11. Pengujian API

Pengujian dilakukan menggunakan dua cara:

**A. PHP Test Client**

Jalankan melalui PowerShell:

```powershell
cd C:\laragon\www\tws\api-tiket-event\client
php test_client.php
```

Hasil pengujian sebelumnya menunjukkan:
- 73 pengujian berhasil (PASS).
- 0 pengujian gagal (FAIL).

**B. Postman**

Collection pengujian tersedia pada:

`postman/API_Tiket_Event.postman_collection.json`

Collection berisi 25 request yang dikelompokkan berdasarkan fitur autentikasi, pengguna, tiket, pemesanan, third-party API, log, dan dokumentasi.

Hasil Collection Runner yang telah dilakukan:
- 30 Passed
- 0 Failed
- 0 Skipped
- 0 Errors

## 12. Akun Pengujian

| Role | Username | Password |
|---|---|---|
| Admin | admin | admin123 |
| Panitia | budi | budi123 |
| Pembeli | anatest99 | password123 |

Akun tersebut digunakan untuk menguji autentikasi dan pembatasan hak akses berdasarkan role.

## 13. Keamanan Sistem

Beberapa mekanisme keamanan yang diterapkan:

- Password disimpan menggunakan password hashing.
- Autentikasi menggunakan JWT.
- Masa berlaku token maksimal satu jam.
- Pembatasan akses berdasarkan role pengguna.
- Validasi input pada sisi server.
- Penggunaan prepared statement PDO.
- Pembatasan jumlah permintaan API.
- Pencatatan aktivitas API tanpa menyimpan password atau token.

## 14. Pernyataan Penggunaan AI

Pengembangan proyek ini memanfaatkan bantuan AI sebagai pendukung proses pembelajaran, penyusunan kode, pemecahan masalah, dan perbaikan aplikasi. Seluruh implementasi tetap diperiksa dan disesuaikan dengan kebutuhan proyek.

---

**Proyek Akhir Teknologi Web Service**

**Nama:** Siti Muawanah  
**NIM:** 23670099  
**Objek Proyek:** Sistem Informasi Penjualan Tiket Event (EventTicket)