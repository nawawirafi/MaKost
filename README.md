# MaKost (Majene Kost)

**Platform Pencarian, Perbandingan, Survei & Booking Kost Mahasiswa Kabupaten Majene Berbasis Verifikasi Admin**

MaKost dibangun sesuai rancangan alur sistem pada [`Flowchart Sistem MaKost Majene.pdf`](Flowchart%20Sistem%20MaKost%20Majene.pdf) menggunakan arsitektur **PHP 8+ (PDO Native Prepared Statements)**, **MySQL/MariaDB (InnoDB)**, dan antarmuka responsif **mobile-first**.

---

## Peran & Fitur Utama

### 1. Mahasiswa
- **Pencarian & Filter Multi-Kriteria**: Kata kunci/kelurahan di Majene, kampus/area terdekat (UNSULBAR, STAIN Majene, STIKES BBM, Poltekkes, dll.), tipe kost (`Putra`, `Putri`, `Campur`), jarak maksimal ke kampus, rentang harga, dan fasilitas (`WiFi`, `AC`, `Kamar Mandi Dalam`, `Kasur`, `Lemari`, `Parkir`, `Akses 24 Jam`, `Dapur`).
- **Simpan Favorit**: Tersimpan permanen pada tabel `favorit`.
- **Bandingkan 2–3 Kost**: Tabel perbandingan berdampingan (harga bulanan/tahunan, tipe, area, jarak kampus, sisa kamar, dan checklist fasilitas).
- **Detail Kost & WhatsApp Otomatis**: Galeri foto, peraturan kost, sisa kamar real-time, tombol WhatsApp otomatis ke pemilik, serta formulir laporan jika menemukan data tidak akurat.
- **Pengajuan Jadwal Survei & Booking Kamar (Anti-Double-Booking)**: Dilindungi transaksi database + `SELECT ... FOR UPDATE` row locking; menampilkan rekomendasi kost serupa otomatis jika kamar baru saja penuh.

### 2. Pemilik Kost (Mitra)
- **Pendaftaran & Pengelolaan Properti**: Input lengkap data kost, fasilitas, harga bulanan/tahunan, jumlah kamar, dan unggah banyak foto dengan validasi MIME/ukuran (maks 3 MB) serta kompresi ringan otomatis.
- **Alur Revisi Kurasi Admin**: Melihat catatan revisi dari Admin MaKost, memperbaiki data, dan mengirim ulang ke antrean `Menunggu Verifikasi`.
- **Proses Pengajuan Survei & Booking**: Menyetujui atau menolak pengajuan mahasiswa. Saat Booking disetujui, sisa kamar otomatis berkurang (dan berubah menjadi `Penuh` saat mencapai `0`); saat ditolak/dibatalkan, kunci kuota kamar otomatis dilepas kembali.

### 3. Admin MaKost
- **Kurasi Pre-Listing**: Meninjau kost baru/revisi (`Menunggu Verifikasi` → `Tayang` atau `Perlu Revisi` dengan catatan wajib).
- **Manajemen Kampus & Area Majene**: Tambah/hapus data kampus dan kelurahan acuan di Kabupaten Majene.
- **Pemantauan Laporan Pengguna**: Menindaklanjuti laporan ketidaksesuaian data/foto/dugaan penipuan dan opsi menurunkan kost ke status `Perlu Revisi`.

---

## Titik Kontrol Keamanan & Arsitektur

| No | Mekanisme Kontrol | Implementasi di MaKost |
|---|---|---|
| 1 | **Kurasi Admin (Pre-Listing)** | Katalog publik hanya menampilkan kost berstatus `Tayang`. |
| 2 | **`FOR UPDATE` Row Locking** | `includes/booking_service.php` menjalankan transaksi InnoDB + `SELECT ... FOR UPDATE` pada baris `kost` untuk mencegah *double-booking* pada kamar terakhir. |
| 3 | **PDO Prepared Statements** | `config/database.php` mengaktifkan `PDO::ATTR_EMULATE_PREPARES => false` untuk seluruh kueri MySQL/MariaDB. |
| 4 | **CSRF Token & Validasi Upload** | `includes/csrf.php` (`hash_equals`) pada setiap form POST, `password_hash` (bcrypt), serta `includes/upload.php` (`finfo` MIME check, batas 3 MB, kompresi GD). |

---

## Cara Menjalankan Secara Lokal (Laragon / XAMPP / PHP Built-in)

### Opsi Tercepat (1-Klik di Windows / Laragon / XAMPP)
1. Nyalakan layanan **MySQL/MariaDB** di Laragon atau XAMPP.
2. Jalankan [`start-local.bat`](start-local.bat) (otomatis mendeteksi PHP dari PATH, Laragon, atau XAMPP dan menjalankan server di `http://localhost:8000`).
3. Buka **`http://localhost:8000/install.php`** di browser lalu klik **Jalankan Instalasi Sekarang** — database `makost_db`, seluruh tabel, data awal Majene, dan `config/local.php` otomatis dibuat!
4. Selesai! Buka **`http://localhost:8000/`**.

### Opsi Manual
1. **Impor Database MySQL/MariaDB**
   - Buat database dan tabel dari [`database/schema.sql`](database/schema.sql).
   - Impor data awal Kabupaten Majene dari [`database/seed.sql`](database/seed.sql).
2. **Sesuaikan Konfigurasi Database**
   - Default koneksi di [`config/config.php`](config/config.php): `host=127.0.0.1`, `db=makost_db`, `user=root`, `pass=""`.
   - Untuk override lokal tanpa mengubah file tertrack Git, buat `config/local.php` atau atur environment variable `MAKOST_DB_HOST`, `MAKOST_DB_NAME`, `MAKOST_DB_USER`, `MAKOST_DB_PASS`.
3. **Jalankan Aplikasi**
   - Via Laragon/XAMPP: letakkan folder di `www/MaKost` atau `htdocs/MaKost`, lalu buka di browser.
   - Atau via PHP built-in server: `php -S localhost:8000`.

### Akun Demo (`database/seed.sql`)
Semua akun demo menggunakan kata sandi: **`password`**
- **Admin MaKost**: `admin@makost.id`
- **Pemilik Kost**: `pemilik1@makost.id` / `pemilik2@makost.id`
- **Mahasiswa**: `mahasiswa@makost.id` / `fadli@makost.id`
