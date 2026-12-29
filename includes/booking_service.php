<?php
declare(strict_types=1);

/**
 * Layanan Pengajuan Survei & Booking Kamar (Anti-Double-Booking)
 * Menggunakan Transaksi Database InnoDB & SELECT ... FOR UPDATE Row Locking
 */

function generateBookingCode(): string
{
    return 'MK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function getSimilarAvailableKosts(PDO $pdo, array $kost, int $limit = 3): array
{
    $stmt = $pdo->prepare(
        "SELECT k.id, k.nama_kost, k.slug, k.kelurahan, k.kecamatan, k.tipe, k.harga_bulanan,
                k.jarak_kampus_meter, k.sisa_kamar, k.kuota_dikunci,
                (SELECT file_path FROM kost_foto f WHERE f.kost_id = k.id ORDER BY f.is_utama DESC, f.urutan ASC LIMIT 1) AS foto_utama
         FROM kost k
         WHERE k.id != :id
           AND k.status_verifikasi = 'Tayang'
           AND (k.sisa_kamar - k.kuota_dikunci) > 0
         ORDER BY (k.tipe = :tipe) DESC, (k.kelurahan = :kelurahan) DESC, ABS(k.harga_bulanan - :harga) ASC
         LIMIT :lim"
    );
    $stmt->bindValue(':id', (int) $kost['id'], PDO::PARAM_INT);
    $stmt->bindValue(':tipe', (string) $kost['tipe'], PDO::PARAM_STR);
    $stmt->bindValue(':kelurahan', (string) $kost['kelurahan'], PDO::PARAM_STR);
    $stmt->bindValue(':harga', (int) $kost['harga_bulanan'], PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

/**
 * Flowchart 3: Pengajuan Survei / Booking Kamar dengan FOR UPDATE Row Locking
 */
function ajukanBookingAtauSurvei(
    int $mahasiswaId,
    int $kostId,
    string $jenis,
    string $tanggalRencana,
    ?string $durasiSewa,
    string $catatan
): array {
    if (!in_array($jenis, ['Survei', 'Booking'], true)) {
        return ['ok' => false, 'reason' => 'validation', 'message' => 'Jenis pengajuan tidak valid.'];
    }

    $dateObj = DateTime::createFromFormat('Y-m-d', $tanggalRencana);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $tanggalRencana) {
        return ['ok' => false, 'reason' => 'validation', 'message' => 'Tanggal rencana tidak valid.'];
    }
    if ($tanggalRencana < date('Y-m-d')) {
        return ['ok' => false, 'reason' => 'validation', 'message' => 'Tanggal rencana tidak boleh di masa lalu.'];
    }

    if ($jenis === 'Booking') {
        if (!in_array($durasiSewa, ['Bulanan', 'Tahunan'], true)) {
            $durasiSewa = 'Bulanan';
        }
    } else {
        $durasiSewa = null;
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        // PENGUNCIAN BARIS (Row Locking): mencegah dua mahasiswa memesan kamar terakhir di detik yang sama
        $lockStmt = $pdo->prepare(
            'SELECT id, nama_kost, tipe, kelurahan, harga_bulanan, sisa_kamar, kuota_dikunci, status_verifikasi, status_ketersediaan
             FROM kost
             WHERE id = :id
             FOR UPDATE'
        );
        $lockStmt->execute([':id' => $kostId]);
        $kost = $lockStmt->fetch();

        if (!$kost || $kost['status_verifikasi'] !== 'Tayang') {
            $pdo->rollBack();
            return ['ok' => false, 'reason' => 'not_found', 'message' => 'Kost tidak ditemukan atau belum berstatus Tayang.'];
        }

        // Cek apakah mahasiswa sudah punya pengajuan aktif (Menunggu) di kost yang sama
        $dupStmt = $pdo->prepare(
            "SELECT id FROM booking_survei
             WHERE mahasiswa_id = :mhs AND kost_id = :kost AND status = 'Menunggu'
             LIMIT 1"
        );
        $dupStmt->execute([':mhs' => $mahasiswaId, ':kost' => $kostId]);
        if ($dupStmt->fetch()) {
            $pdo->rollBack();
            return [
                'ok' => false,
                'reason' => 'duplicate',
                'message' => 'Anda masih memiliki pengajuan berstatus Menunggu pada kost ini.',
            ];
        }

        $kamarTersedia = (int) $kost['sisa_kamar'] - (int) $kost['kuota_dikunci'];
        if ($kamarTersedia <= 0) {
            // Rollback otomatis & sarankan kost serupa sesuai Flowchart 3
            $pdo->rollBack();
            return [
                'ok' => false,
                'reason' => 'full',
                'message' => 'Maaf, kamar pada kost ini baru saja penuh atau sedang dikunci pemesan lain. Berikut rekomendasi kost serupa di Majene:',
                'similar' => getSimilarAvailableKosts($pdo, $kost, 3),
            ];
        }

        // Buat catatan di tabel booking_survei dengan status Menunggu
        $kode = generateBookingCode();
        $insert = $pdo->prepare(
            "INSERT INTO booking_survei (kode_pengajuan, mahasiswa_id, kost_id, jenis, tanggal_rencana, durasi_sewa, catatan_mahasiswa, status)
             VALUES (:kode, :mhs, :kost, :jenis, :tgl, :durasi, :catatan, 'Menunggu')"
        );
        $insert->execute([
            ':kode' => $kode,
            ':mhs' => $mahasiswaId,
            ':kost' => $kostId,
            ':jenis' => $jenis,
            ':tgl' => $tanggalRencana,
            ':durasi' => $durasiSewa,
            ':catatan' => trim($catatan) !== '' ? trim($catatan) : null,
        ]);

        // Jika Booking, kunci kuota kamar sementara selama menunggu keputusan pemilik
        if ($jenis === 'Booking') {
            $upd = $pdo->prepare('UPDATE kost SET kuota_dikunci = kuota_dikunci + 1 WHERE id = :id');
            $upd->execute([':id' => $kostId]);
        }

        $pdo->commit();

        return [
            'ok' => true,
            'kode' => $kode,
            'message' => $jenis === 'Booking'
                ? "Pengajuan Booking ($kode) berhasil dikirim! 1 kuota kamar dikunci sementara hingga Pemilik Kost mengonfirmasi."
                : "Pengajuan Jadwal Survei ($kode) berhasil dikirim! Menunggu konfirmasi Pemilik Kost.",
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'reason' => 'error', 'message' => 'Terjadi kesalahan saat memproses pengajuan. Silakan coba lagi.'];
    }
}

/**
 * Keputusan Pemilik Kost: Disetujui / Ditolak (dengan Row Locking)
 */
function prosesPengajuanPemilik(int $pemilikId, int $bookingId, string $keputusan, string $catatanPemilik = ''): array
{
    if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
        return ['ok' => false, 'message' => 'Keputusan tidak valid.'];
    }

    $pdo = db();

    try {
        $pdo->beginTransaction();

        $bStmt = $pdo->prepare(
            'SELECT bs.*, k.pemilik_id
             FROM booking_survei bs
             JOIN kost k ON k.id = bs.kost_id
             WHERE bs.id = :id
             FOR UPDATE'
        );
        $bStmt->execute([':id' => $bookingId]);
        $booking = $bStmt->fetch();

        if (!$booking || (int) $booking['pemilik_id'] !== $pemilikId) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Pengajuan tidak ditemukan atau bukan milik properti Anda.'];
        }

        if ($booking['status'] !== 'Menunggu') {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Pengajuan ini sudah diproses sebelumnya.'];
        }

        // Kunci baris kost sebelum ubah sisa kamar / kuota dikunci
        $kStmt = $pdo->prepare('SELECT id, sisa_kamar, kuota_dikunci FROM kost WHERE id = :id FOR UPDATE');
        $kStmt->execute([':id' => (int) $booking['kost_id']]);
        $kost = $kStmt->fetch();

        if ($booking['jenis'] === 'Booking') {
            if ($keputusan === 'Disetujui') {
                // Kurangi sisa kamar & lepaskan kunci sementara; ubah status ke Penuh jika mencapai 0
                $newSisa = max(0, (int) $kost['sisa_kamar'] - 1);
                $newKunci = max(0, (int) $kost['kuota_dikunci'] - 1);
                $newStatus = $newSisa === 0 ? 'Penuh' : 'Tersedia';

                $updKost = $pdo->prepare(
                    'UPDATE kost SET sisa_kamar = :sisa, kuota_dikunci = :kunci, status_ketersediaan = :st WHERE id = :id'
                );
                $updKost->execute([
                    ':sisa' => $newSisa,
                    ':kunci' => $newKunci,
                    ':st' => $newStatus,
                    ':id' => (int) $kost['id'],
                ]);
            } else {
                // Ditolak: lepaskan kunci kuota kamar agar tersedia bagi mahasiswa lain
                $newKunci = max(0, (int) $kost['kuota_dikunci'] - 1);
                $updKost = $pdo->prepare('UPDATE kost SET kuota_dikunci = :kunci WHERE id = :id');
                $updKost->execute([':kunci' => $newKunci, ':id' => (int) $kost['id']]);
            }
        }

        $updBooking = $pdo->prepare(
            'UPDATE booking_survei
             SET status = :st, catatan_pemilik = :cat, diproses_at = NOW()
             WHERE id = :id'
        );
        $updBooking->execute([
            ':st' => $keputusan,
            ':cat' => trim($catatanPemilik) !== '' ? trim($catatanPemilik) : null,
            ':id' => $bookingId,
        ]);

        $pdo->commit();

        return [
            'ok' => true,
            'message' => $keputusan === 'Disetujui'
                ? 'Pengajuan berhasil disetujui.' . ($booking['jenis'] === 'Booking' ? ' Sisa kamar otomatis diperbarui.' : '')
                : 'Pengajuan ditolak.' . ($booking['jenis'] === 'Booking' ? ' Kuota kamar yang dikunci telah dilepas kembali.' : ''),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Gagal memproses pengajuan.'];
    }
}

/**
 * Pembatalan Pengajuan oleh Mahasiswa (melepas kuota kamar yang dikunci jika Booking)
 */
function batalkanPengajuanMahasiswa(int $mahasiswaId, int $bookingId): array
{
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $bStmt = $pdo->prepare('SELECT * FROM booking_survei WHERE id = :id FOR UPDATE');
        $bStmt->execute([':id' => $bookingId]);
        $booking = $bStmt->fetch();

        if (!$booking || (int) $booking['mahasiswa_id'] !== $mahasiswaId) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($booking['status'] !== 'Menunggu') {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Hanya pengajuan berstatus Menunggu yang dapat dibatalkan.'];
        }

        if ($booking['jenis'] === 'Booking') {
            $kStmt = $pdo->prepare('SELECT id, kuota_dikunci FROM kost WHERE id = :id FOR UPDATE');
            $kStmt->execute([':id' => (int) $booking['kost_id']]);
            $kost = $kStmt->fetch();

            if ($kost) {
                $newKunci = max(0, (int) $kost['kuota_dikunci'] - 1);
                $updKost = $pdo->prepare('UPDATE kost SET kuota_dikunci = :kunci WHERE id = :id');
                $updKost->execute([':kunci' => $newKunci, ':id' => (int) $kost['id']]);
            }
        }

        $upd = $pdo->prepare("UPDATE booking_survei SET status = 'Batal', diproses_at = NOW() WHERE id = :id");
        $upd->execute([':id' => $bookingId]);

        $pdo->commit();

        return [
            'ok' => true,
            'message' => 'Pengajuan berhasil dibatalkan.' . ($booking['jenis'] === 'Booking' ? ' Kunci kuota kamar telah dilepas kembali.' : ''),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Gagal membatalkan pengajuan.'];
    }
}
