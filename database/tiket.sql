CREATE DATABASE IF NOT EXISTS db_tiket_event
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;

-- Memilih database yang akan digunakan.
USE db_tiket_event;

-- ============================================================
-- 1. TABEL USERS
-- Menyimpan akun pengguna dan administrator.
-- ============================================================

DROP TABLE IF EXISTS users;

-- Membuat tabel users.
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(10) NOT NULL DEFAULT 'user'
);

-- Menambahkan akun admin dan pengguna biasa.
-- Password disimpan dalam bentuk hash, bukan teks biasa.
INSERT INTO users (username, password, role) VALUES
('admin', '$2y$10$pWQGUDarcWM74IF4ZYNR5u3kAqKJWaPrMjc1rXXq4w6/bsSZ7kzDK', 'admin'),
('budi', '$2y$10$Zw8rAKVFTx5wmo5Pzg5nkuEg667G.E70mo.ep5e1WR8i67B8XLiLy', 'user');


-- ============================================================
-- 2. TABEL TIKET
-- Menyimpan informasi tiket event.
-- Terdapat tujuh atribut data selain id dan created_at.
-- ============================================================

-- Menghapus tabel tiket lama jika sudah tersedia.
DROP TABLE IF EXISTS tiket;

-- Membuat tabel tiket.
CREATE TABLE tiket (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Kode tiket dibuat unik agar tidak ada kode yang sama.
    kode_tiket VARCHAR(20) NOT NULL UNIQUE,

    -- Nama kegiatan atau acara.
    nama_event VARCHAR(100) NOT NULL,

    -- Jenis atau kategori kegiatan.
    kategori VARCHAR(50) NOT NULL,

    -- Tanggal pelaksanaan event.
    tanggal DATE NOT NULL,

    -- Tempat pelaksanaan event.
    lokasi VARCHAR(100) NOT NULL,

    -- Harga tiket dalam bentuk angka desimal.
    harga DECIMAL(12,2) NOT NULL,

    -- Jumlah kuota tiket yang tersedia.
    kuota INT NOT NULL,

    -- Waktu data tiket pertama kali dimasukkan.
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- ============================================================
-- 3. DATA AWAL TIKET EVENT
-- Memasukkan minimal lima data untuk pengujian API.
-- ============================================================

INSERT INTO tiket
(kode_tiket, nama_event, kategori, tanggal, lokasi, harga, kuota)
VALUES
('EVT001', 'Seminar Teknologi Digital', 'Seminar', '2026-12-10', 'Semarang', 50000, 100),
('EVT002', 'Festival Musik Nusantara', 'Musik', '2026-12-15', 'Yogyakarta', 75000, 200),
('EVT003', 'Workshop Web Development', 'Workshop', '2026-12-20', 'Semarang', 100000, 50),
('EVT004', 'Pameran Kreativitas Digital', 'Pameran', '2026-12-25', 'Solo', 30000, 150),
('EVT005', 'Konferensi Startup Indonesia', 'Konferensi', '2026-12-28', 'Jakarta', 150000, 80);


-- ============================================================
-- 4. TABEL LOG_API
-- Menyimpan catatan setiap request yang diterima oleh API.
-- ============================================================

DROP TABLE IF EXISTS log_api;

-- Membuat tabel log_api.
CREATE TABLE log_api (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Waktu ketika request diterima.
    waktu DATETIME NOT NULL,

    -- Metode HTTP, misalnya GET, POST, PUT, DELETE.
    method VARCHAR(10) NOT NULL,

    -- Alamat endpoint yang diakses.
    path VARCHAR(255) NOT NULL,

    -- Kode status HTTP dari hasil request.
    status INT NOT NULL,

    -- Alamat IP pengguna yang mengirim request.
    ip VARCHAR(45) NOT NULL,

    -- Username pengguna yang melakukan request.
    -- Dapat bernilai NULL jika belum login.
    username VARCHAR(50) NULL,

    -- Keterangan hasil atau pesan aktivitas API.
    pesan VARCHAR(255) NULL
);


-- ============================================================
-- 5. PEMERIKSAAN DATA
-- Menampilkan isi tabel untuk memastikan data berhasil dibuat.
-- ============================================================

-- Memeriksa akun yang tersedia.
SELECT id, username, role FROM users;

-- Memeriksa seluruh data tiket.
SELECT * FROM tiket;

-- Memeriksa struktur dan isi log API.
SELECT * FROM log_api;
