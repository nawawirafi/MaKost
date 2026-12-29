-- ============================================================================
-- MaKost (Majene Kost) - Seed Data Kabupaten Majene
-- Default password untuk semua akun demo: "password"
-- Hash dihasilkan dengan PHP password_hash('password', PASSWORD_BCRYPT)
-- ============================================================================

USE makost_db;

-- 1. Master Fasilitas (Sesuai Flowchart MaKost)
INSERT INTO fasilitas (id, nama, ikon) VALUES
(1, 'WiFi', 'wifi'),
(2, 'AC', 'wind'),
(3, 'Kamar Mandi Dalam', 'bath'),
(4, 'Kasur', 'bed'),
(5, 'Lemari', 'archive'),
(6, 'Parkir', 'car'),
(7, 'Akses 24 Jam', 'clock'),
(8, 'Dapur', 'utensils');

-- 2. Data Kampus & Area di Kabupaten Majene
INSERT INTO kampus_area (id, nama_kampus, singkatan, kelurahan, kecamatan, deskripsi) VALUES
(1, 'Universitas Sulawesi Barat (Kampus Padhang-Padhang)', 'UNSULBAR', 'Tande Timur', 'Banggae Timur', 'Kampus utama Universitas Sulawesi Barat di kawasan Padhang-Padhang, Tande Timur.'),
(2, 'STAIN Majene', 'STAIN', 'Totoli', 'Banggae', 'Sekolah Tinggi Agama Islam Negeri Majene di Kelurahan Totoli.'),
(3, 'STIKES Bina Bangsa Majene', 'STIKES BBM', 'Lembang', 'Banggae Timur', 'Kampus kesehatan di kawasan Lembang, dekat pusat kota Majene.'),
(4, 'Poltekkes Kemenkes Mamuju (Prodi Majene)', 'Poltekkes', 'Baru', 'Banggae', 'Kampus kesehatan di kawasan Kelurahan Baru, Kecamatan Banggae.'),
(5, 'Area Pusat Kota & Pantai Dato', 'Pusat Majene', 'Pangali-ali', 'Banggae', 'Area strategis dekat fasilitas umum, pasar sentral, dan akses angkot kampus.');

-- 3. Akun Demo (Password semua akun: password123)
-- Hash bcrypt valid untuk "password123"
INSERT INTO users (id, nama, email, no_whatsapp, password_hash, role) VALUES
(1, 'Admin MaKost Majene', 'admin@makost.id', '628114200001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Hj. Rahmawati', 'pemilik1@makost.id', '6285242110011', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pemilik'),
(3, 'H. Syamsuddin', 'pemilik2@makost.id', '6285342110022', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pemilik'),
(4, 'Rafika Putri (Mahasiswa UNSULBAR)', 'mahasiswa@makost.id', '6282190112233', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa'),
(5, 'Muh. Fadli (Mahasiswa STAIN)', 'fadli@makost.id', '6282290114455', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa');

-- Note: Hash $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi adalah hash standar Laravel untuk "password".
-- Agar sesuai dokumentasi, password akun demo adalah "password" (dijelaskan jelas di README & halaman login demo).

-- 4. Data Properti Kost di Kabupaten Majene
INSERT INTO kost (
    id, pemilik_id, kampus_area_id, nama_kost, slug, alamat, kelurahan, kecamatan,
    jarak_kampus_meter, tipe, harga_bulanan, harga_tahunan, total_kamar, sisa_kamar, kuota_dikunci,
    status_ketersediaan, status_verifikasi, catatan_revisi, verified_by, verified_at, deskripsi, peraturan
) VALUES
(
    1, 2, 1,
    'Pondok Putri Padhang-Padhang Asri', 'pondok-putri-padhang-padhang-asri',
    'Jl. Prof. Dr. Baharuddin Lopa, Lorong 2 No. 14', 'Tande Timur', 'Banggae Timur',
    250, 'Putri', 650000, 7200000, 12, 3, 0,
    'Tersedia', 'Tayang', NULL, 1, NOW(),
    'Kost putri nyaman dan tenang hanya 3 menit jalan kaki ke gerbang utama UNSULBAR. Lingkungan aman dengan ibu kost tinggal di lokasi.',
    '1. Khusus mahasiswi.\n2. Jam malam tamu pukul 21.30 WITA.\n3. Tamu pria dilarang masuk area kamar.\n4. Menjaga kebersihan dapur dan koridor bersama.'
),
(
    2, 3, 1,
    'Kost Putra Mandar Residence', 'kost-putra-mandar-residence',
    'Jl. Poros Majene - Mamuju KM 4, Dekat Pertigaan Tande', 'Tande Timur', 'Banggae Timur',
    450, 'Putra', 750000, 8400000, 10, 1, 0,
    'Tersedia', 'Tayang', NULL, 1, NOW(),
    'Kost putra modern dengan WiFi kencang untuk kuliah online dan tugas akhir. Tersedia parkiran motor luas beratap serta kamar mandi dalam.',
    '1. Khusus mahasiswa putra.\n2. Dilarang membawa minuman keras atau barang terlarang.\n3. Parkir motor rapi sesuai garis.\n4. Listrik token masing-masing kamar.'
),
(
    3, 2, 2,
    'Wisma Mahasiswa Totoli Syariah', 'wisma-mahasiswa-totoli-syariah',
    'Jl. Ahmad Yani No. 28, Depan Masjid Al-Ikhlas', 'Totoli', 'Banggae',
    300, 'Putri', 550000, 6000000, 15, 4, 0,
    'Tersedia', 'Tayang', NULL, 1, NOW(),
    'Hunian mahasiswi ramah kantong dekat STAIN Majene. Udara sejuk, air PDAM lancar 24 jam, dan dekat warung makan mahasiswa.',
    '1. Wajib berpakaian sopan di area umum.\n2. Membawa fotokopi KTM dan KTP saat masuk.\n3. Dilarang merokok di dalam bangunan.'
),
(
    4, 3, 3,
    'Kost Eksekutif Lembang View', 'kost-eksekutif-lembang-view',
    'Jl. Jenderal Sudirman, Lorong Mawar No. 7', 'Lembang', 'Banggae Timur',
    600, 'Campur', 1100000, 12000000, 8, 2, 0,
    'Tersedia', 'Tayang', NULL, 1, NOW(),
    'Kost ber-AC dengan fasilitas lengkap, lantai terpisah untuk putra dan putri. Sangat cocok untuk mahasiswa STIKES maupun UNSULBAR yang butuh kenyamanan ekstra.',
    '1. Lantai 1 khusus putra, Lantai 2 khusus putri.\n2. Akses gerbang 24 jam dengan kunci masing-masing.\n3. Dilarang membuat kebisingan setelah pukul 22.00 WITA.'
),
(
    5, 2, 4,
    'Kost Baru Banggae Harmoni', 'kost-baru-banggae-harmoni',
    'Jl. Gatot Subroto No. 19', 'Baru', 'Banggae',
    350, 'Putra', 600000, 6600000, 6, 0, 0,
    'Penuh', 'Tayang', NULL, 1, NOW(),
    'Kost strategis di Kelurahan Baru, sangat dekat dengan Poltekkes dan minimarket. Saat ini seluruh kamar terisi penuh.',
    '1. Khusus mahasiswa putra.\n2. Menjaga ketertiban lingkungan sekitar.'
),
(
    6, 3, 1,
    'Kost Baurung Indah (Menunggu Kurasi)', 'kost-baurung-indah',
    'Jl. Poros Baurung No. 88', 'Baurung', 'Banggae Timur',
    900, 'Putra', 500000, 5500000, 8, 5, 0,
    'Tersedia', 'Menunggu Verifikasi', NULL, NULL, NULL,
    'Kost ekonomis dekat jalur angkot menuju UNSULBAR dan pusat kota Majene. Baru selesai direnovasi.',
    '1. Khusus mahasiswa putra.\n2. Bayar sewa maksimal tanggal 5 setiap bulan.'
);

-- 5. Relasi Fasilitas per Kost
INSERT INTO kost_fasilitas (kost_id, fasilitas_id) VALUES
-- Kost 1: WiFi, KM Dalam, Kasur, Lemari, Parkir, Dapur
(1, 1), (1, 3), (1, 4), (1, 5), (1, 6), (1, 8),
-- Kost 2: WiFi, KM Dalam, Kasur, Lemari, Parkir, Akses 24 Jam
(2, 1), (2, 3), (2, 4), (2, 5), (2, 6), (2, 7),
-- Kost 3: WiFi, Kasur, Lemari, Parkir, Dapur
(3, 1), (3, 4), (3, 5), (3, 6), (3, 8),
-- Kost 4: Semua fasilitas (WiFi, AC, KM Dalam, Kasur, Lemari, Parkir, Akses 24 Jam, Dapur)
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 6), (4, 7), (4, 8),
-- Kost 5: WiFi, Kasur, Lemari, Parkir, Akses 24 Jam
(5, 1), (5, 4), (5, 5), (5, 6), (5, 7),
-- Kost 6: Kasur, Lemari, Parkir, Dapur
(6, 4), (6, 5), (6, 6), (6, 8);

-- 6. Foto Placeholder SVG Lokal (Agar tampil rapi langsung tanpa ketergantungan internet)
INSERT INTO kost_foto (kost_id, file_path, is_utama, urutan) VALUES
(1, 'assets/img/kost-putri-1.svg', 1, 1),
(1, 'assets/img/kost-interior-1.svg', 0, 2),
(2, 'assets/img/kost-putra-1.svg', 1, 1),
(2, 'assets/img/kost-interior-2.svg', 0, 2),
(3, 'assets/img/kost-syariah-1.svg', 1, 1),
(4, 'assets/img/kost-eksekutif-1.svg', 1, 1),
(4, 'assets/img/kost-interior-1.svg', 0, 2),
(5, 'assets/img/kost-putra-1.svg', 1, 1),
(6, 'assets/img/kost-interior-2.svg', 1, 1);

-- 7. Favorit Contoh
INSERT INTO favorit (mahasiswa_id, kost_id) VALUES
(4, 1),
(4, 4);

-- 8. Contoh Laporan Pengguna untuk Panel Admin
INSERT INTO laporan_pengguna (pelapor_id, kost_id, kategori, deskripsi, status) VALUES
(5, 3, 'Data Tidak Akurat', 'Harga tahunan di lapangan disebutkan Rp 6.200.000, mohon dikonfirmasi kembali dengan pemilik.', 'Baru');
