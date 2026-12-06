<?php
/**
 * Template Footer Modern + Modal Global Delete + Script (views/template/footer.php).
 *
 * Menutup area konten utama, menampilkan footer bergaya Tailwind dengan badge
 * metrik performa (durasi query & durasi render aplikasi), menyediakan form POST
 * tersembunyi untuk aksi hapus, serta memicu notifikasi SweetAlert2 dan modal ulang.
 */

// Menghitung total waktu eksekusi aplikasi dari awal request hingga footer dirender (ms)
$waktuMulaiAplikasi    = defined('SIMASET_WAKTU_MULAI') ? SIMASET_WAKTU_MULAI : microtime(true);
$durasiRenderAplikasi  = round((microtime(true) - $waktuMulaiAplikasi) * 1000, 2);
?>
            </div>
        </main>

        <!-- Footer Aplikasi SIMASET -->
        <footer class="simaset-footer">
            <div class="simaset-container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                <div class="text-muted small">
                    <strong class="text-dark">SIMASET</strong> &copy; <?= date('Y') ?>
                    <span class="mx-1">&middot;</span>
                    <span>Sistem Manajemen Multi-Tabel Sederhana</span>
                </div>

                <!-- Badge Metrik Performa Query & Aplikasi -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php if (isset($durasiQueryMilidetik)): ?>
                        <span class="simaset-metric-pill">
                            <i class="bi bi-database text-secondary"></i>
                            <span>Query: <strong><?= e($durasiQueryMilidetik) ?> ms</strong></span>
                        </span>
                    <?php endif; ?>
                    <span class="simaset-metric-pill simaset-metric-pill-amber">
                        <i class="bi bi-lightning-charge-fill text-warning"></i>
                        <span>App: <strong><?= e($durasiRenderAplikasi) ?> ms</strong></span>
                    </span>
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Form POST tersembunyi global untuk mengeksekusi penghapusan data setelah konfirmasi SweetAlert2 -->
<form id="formDeleteGlobal" method="POST" action="" class="d-none">
    <input type="hidden" name="id" id="deleteIdInput" value="">
</form>

<!-- Memuat library Bootstrap Bundle JS, SweetAlert2, dan skrip utama SIMASET -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php $versiScriptUtama = @filemtime(__DIR__ . '/../../public/js/app.js') ?: '1'; ?>
<script src="<?= e(base_url('js/app.js')) ?>?v=<?= e($versiScriptUtama) ?>"></script>

<?php
// Jika terdapat pesan flash di session, tampilkan dialog SweetAlert2 saat DOM selesai dimuat
if (!empty($pesanFlash) && is_array($pesanFlash)):
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Pastikan SweetAlert2 tersedia sebelum menampilkan popup notifikasi
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: <?= json_encode($pesanFlash['icon'] ?? 'info') ?>,
            title: <?= json_encode($pesanFlash['title'] ?? 'Informasi') ?>,
            text: <?= json_encode($pesanFlash['message'] ?? '') ?>,
            confirmButtonText: 'OK',
            confirmButtonColor: '#0f172a'
        });
    }
});
</script>
<?php endif; ?>

<?php
// Jika sebelumnya terjadi kesalahan validasi pada modal, buka kembali modal terkait secara otomatis
if (!empty($idModalTerbuka)):
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Cari elemen modal berdasarkan ID yang disimpan di session
    const elemenModalTarget = document.getElementById(<?= json_encode($idModalTerbuka) ?>);

    // Tampilkan kembali modal menggunakan instance Bootstrap Modal jika tersedia
    if (elemenModalTarget && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(elemenModalTarget).show();
    }
});
</script>
<?php endif; ?>
</body>
</html>
