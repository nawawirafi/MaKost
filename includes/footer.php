</main>

<?php
$compareIdsFooter = getCompareIds();
if (count($compareIdsFooter) > 0 && ($activeNav ?? '') !== 'bandingkan'):
?>
<div class="compare-bar">
    <div>
        <strong><?= count($compareIdsFooter) ?>/3 Kost</strong> dipilih untuk dibandingkan
        <span class="small" style="color:#cbd5e1;display:block;">Pilih 2–3 kost untuk melihat tabel perbandingan berdampingan.</span>
    </div>
    <div class="flex-row">
        <a href="<?= e(appUrl('bandingkan.php')) ?>" class="btn btn-primary btn-sm">Bandingkan Sekarang</a>
        <form method="post" action="<?= e(appUrl('api/compare.php')) ?>" style="margin:0;">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="clear">
            <button type="submit" class="btn btn-outline btn-sm">Reset</button>
        </form>
    </div>
</div>
<?php endif; ?>

<footer class="footer">
    <div class="container footer-grid">
        <div>
            <h4>MaKost (Majene Kost)</h4>
            <p class="mb-0">
                Platform pencarian, perbandingan, survei, dan booking kost mahasiswa khusus Kabupaten Majene
                berbasis kurasi Admin, penguncian kamar otomatis (<code>FOR UPDATE</code>), dan komunikasi langsung via WhatsApp.
            </p>
        </div>
        <div>
            <h4>Akses Cepat</h4>
            <div style="display:flex;flex-direction:column;gap:6px;">
                <a href="<?= e(appUrl('index.php')) ?>">Katalog Kost Majene</a>
                <a href="<?= e(appUrl('bandingkan.php')) ?>">Bandingkan 2–3 Kost</a>
                <a href="<?= e(appUrl('register.php?role=pemilik')) ?>">Daftar sebagai Pemilik Kost</a>
            </div>
        </div>
        <div>
            <h4>Jaminan Keamanan</h4>
            <div style="display:flex;flex-direction:column;gap:4px;font-size:0.84rem;">
                <span>• Kurasi Admin sebelum tayang</span>
                <span>• Anti-Double-Booking Row Locking</span>
                <span>• Proteksi CSRF &amp; PDO Prepared Statements</span>
            </div>
        </div>
    </div>
</footer>

<script src="<?= e(appUrl('assets/js/app.js')) ?>"></script>
</body>
</html>
