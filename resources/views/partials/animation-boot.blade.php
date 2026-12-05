{{--
    Tandai bahwa JS aktif (kelas .js) sedini mungkin agar elemen scroll-reveal
    tidak "berkedip". Pengaman: jika app.js belum siap dalam 2,5 detik
    (misalnya gagal dimuat), kelas dicabut sehingga semua konten tetap tampil.
--}}
<script>
    document.documentElement.classList.add('js');
    setTimeout(function () {
        if (!window.__pistRevealReady) document.documentElement.classList.remove('js');
    }, 2500);
</script>
