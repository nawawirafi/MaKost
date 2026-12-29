-- ============================================================================
-- MaKost (Majene Kost) - Database Schema (MySQL 8.0+ / MariaDB 10.4+)
-- Engine: InnoDB (Required for ACID transactions & SELECT ... FOR UPDATE)
-- Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS makost_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE makost_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS laporan_pengguna;
DROP TABLE IF EXISTS booking_survei;
DROP TABLE IF EXISTS favorit;
DROP TABLE IF EXISTS kost_foto;
DROP TABLE IF EXISTS kost_fasilitas;
DROP TABLE IF EXISTS fasilitas;
DROP TABLE IF EXISTS kost;
DROP TABLE IF EXISTS kampus_area;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Pengguna (Mahasiswa, Pemilik Kost, Admin MaKost)
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    no_whatsapp VARCHAR(25) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa', 'pemilik', 'admin') NOT NULL DEFAULT 'mahasiswa',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Kampus & Area di Kabupaten Majene (Dikelola Admin MaKost)
CREATE TABLE kampus_area (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kampus VARCHAR(150) NOT NULL,
    singkatan VARCHAR(30) NULL,
    kelurahan VARCHAR(100) NOT NULL,
    kecamatan VARCHAR(100) NOT NULL DEFAULT 'Banggae Timur',
    deskripsi TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kampus_kecamatan (kecamatan),
    INDEX idx_kampus_kelurahan (kelurahan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Properti Kost (Pre-Listing Kurasi Admin + Kuota Kunci Anti-Double-Booking)
CREATE TABLE kost (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pemilik_id INT UNSIGNED NOT NULL,
    kampus_area_id INT UNSIGNED NULL,
    nama_kost VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    alamat TEXT NOT NULL,
    kelurahan VARCHAR(100) NOT NULL,
    kecamatan VARCHAR(100) NOT NULL DEFAULT 'Banggae Timur',
    jarak_kampus_meter INT UNSIGNED NOT NULL DEFAULT 500,
    tipe ENUM('Putra', 'Putri', 'Campur') NOT NULL,
    harga_bulanan INT UNSIGNED NOT NULL,
    harga_tahunan INT UNSIGNED NULL,
    total_kamar INT UNSIGNED NOT NULL DEFAULT 1,
    sisa_kamar INT UNSIGNED NOT NULL DEFAULT 1,
    kuota_dikunci INT UNSIGNED NOT NULL DEFAULT 0,
    status_ketersediaan ENUM('Tersedia', 'Penuh') NOT NULL DEFAULT 'Tersedia',
    status_verifikasi ENUM('Menunggu Verifikasi', 'Perlu Revisi', 'Tayang') NOT NULL DEFAULT 'Menunggu Verifikasi',
    catatan_revisi TEXT NULL,
    verified_by INT UNSIGNED NULL,
    verified_at TIMESTAMP NULL,
    deskripsi TEXT NULL,
    peraturan TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_kost_pemilik FOREIGN KEY (pemilik_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_kost_kampus FOREIGN KEY (kampus_area_id) REFERENCES kampus_area(id) ON DELETE SET NULL,
    CONSTRAINT fk_kost_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_kost_status (status_verifikasi, status_ketersediaan),
    INDEX idx_kost_filter (tipe, harga_bulanan, jarak_kampus_meter),
    INDEX idx_kost_area (kelurahan, kecamatan),
    INDEX idx_kost_pemilik (pemilik_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Master Fasilitas Kost
CREATE TABLE fasilitas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE,
    ikon VARCHAR(50) NOT NULL DEFAULT 'check'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Relasi Kost - Fasilitas (Many-to-Many)
CREATE TABLE kost_fasilitas (
    kost_id INT UNSIGNED NOT NULL,
    fasilitas_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (kost_id, fasilitas_id),
    CONSTRAINT fk_kf_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE,
    CONSTRAINT fk_kf_fasilitas FOREIGN KEY (fasilitas_id) REFERENCES fasilitas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Galeri Foto Kost
CREATE TABLE kost_foto (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kost_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    is_utama TINYINT(1) NOT NULL DEFAULT 0,
    urutan INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_foto_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE,
    INDEX idx_foto_kost (kost_id, is_utama, urutan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Favorit Mahasiswa
CREATE TABLE favorit (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT UNSIGNED NOT NULL,
    kost_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_favorit_mhs_kost (mahasiswa_id, kost_id),
    CONSTRAINT fk_fav_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_fav_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Pengajuan Survei & Booking Kamar (Anti-Double-Booking)
CREATE TABLE booking_survei (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pengajuan VARCHAR(32) NOT NULL UNIQUE,
    mahasiswa_id INT UNSIGNED NOT NULL,
    kost_id INT UNSIGNED NOT NULL,
    jenis ENUM('Survei', 'Booking') NOT NULL,
    tanggal_rencana DATE NOT NULL,
    durasi_sewa ENUM('Bulanan', 'Tahunan') NULL,
    catatan_mahasiswa TEXT NULL,
    status ENUM('Menunggu', 'Disetujui', 'Ditolak', 'Batal') NOT NULL DEFAULT 'Menunggu',
    catatan_pemilik TEXT NULL,
    diproses_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_bs_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_bs_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE,
    INDEX idx_bs_kost_status (kost_id, status),
    INDEX idx_bs_mahasiswa (mahasiswa_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Laporan Pengguna (Dipantau Admin MaKost)
CREATE TABLE laporan_pengguna (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pelapor_id INT UNSIGNED NOT NULL,
    kost_id INT UNSIGNED NOT NULL,
    kategori ENUM('Data Tidak Akurat', 'Foto Tidak Sesuai', 'Dugaan Penipuan', 'Lainnya') NOT NULL,
    deskripsi TEXT NOT NULL,
    status ENUM('Baru', 'Ditinjau', 'Selesai') NOT NULL DEFAULT 'Baru',
    tanggapan_admin TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_lap_pelapor FOREIGN KEY (pelapor_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_lap_kost FOREIGN KEY (kost_id) REFERENCES kost(id) ON DELETE CASCADE,
    INDEX idx_lap_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
