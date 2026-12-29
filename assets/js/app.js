/**
 * Interaksi UI MaKost (Mobile Menu, Galeri Foto, Durasi Sewa Booking)
 */
document.addEventListener('DOMContentLoaded', () => {
  // Toggle navigasi mobile
  const navToggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
  }

  // Galeri foto di halaman detail kost
  const mainImg = document.getElementById('galleryMainImg');
  const thumbs = document.querySelectorAll('.gallery-thumb-item');
  if (mainImg && thumbs.length > 0) {
    thumbs.forEach((thumb) => {
      thumb.addEventListener('click', () => {
        mainImg.src = thumb.dataset.src || thumb.src;
        thumbs.forEach((t) => t.classList.remove('active'));
        thumb.classList.add('active');
      });
    });
  }

  // Tampilkan/sembunyikan durasi sewa saat memilih Survei vs Booking
  const jenisSelect = document.getElementById('jenisPengajuan');
  const durasiWrap = document.getElementById('durasiSewaWrap');
  if (jenisSelect && durasiWrap) {
    const syncDurasi = () => {
      durasiWrap.style.display = jenisSelect.value === 'Booking' ? 'flex' : 'none';
    };
    syncDurasi();
    jenisSelect.addEventListener('change', syncDurasi);
  }
});
