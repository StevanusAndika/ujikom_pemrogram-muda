<?php
/**
 * Tampilan Dashboard Utama SIMASET (views/dashboard.php).
 *
 * Menampilkan header Dashboard SIMASET sejajar dengan penunjuk hari, tanggal,
 * bulan, tahun (Bahasa Indonesia) dan jam realtime di pojok kanan, serta
 * 2 kartu ringkasan statistik (Total Pengguna, Total Produk).
 */

// Menghitung total jumlah pengguna yang terdaftar di database
$jumlahTotalPengguna = count($daftarPengguna);

// Menghitung total jumlah produk yang terdaftar di database
$jumlahTotalProduk = count($daftarProduk);

// Menyiapkan nilai awal tanggal & jam Bahasa Indonesia (WIB) agar langsung tampil sebelum JS berjalan
$waktuSekarangServer = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$daftarHariIndonesia = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$daftarBulanIndonesia = [
    1  => 'Januari', 2  => 'Februari', 3  => 'Maret',    4  => 'April',
    5  => 'Mei',     6  => 'Juni',     7  => 'Juli',     8  => 'Agustus',
    9  => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

$teksTanggalAwal = sprintf(
    '%s, %s %s %s',
    $daftarHariIndonesia[(int) $waktuSekarangServer->format('w')],
    $waktuSekarangServer->format('d'),
    $daftarBulanIndonesia[(int) $waktuSekarangServer->format('n')],
    $waktuSekarangServer->format('Y')
);
$teksJamAwal = $waktuSekarangServer->format('H:i:s');
?>

<!-- Header Halaman Dashboard sejajar dengan Widget Tanggal & Jam Realtime -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="simaset-page-title">Dashboard SIMASET</h1>
        <p class="simaset-page-subtitle">Kelola seluruh data pengguna dan inventaris produk secara terpadu.</p>
    </div>

    <!-- Penunjuk hari, tanggal bulan tahun Bahasa Indonesia dan jam realtime di pojok kanan -->
    <div class="simaset-datetime-pill align-self-start align-self-md-center"
         id="widgetWaktuRealtime"
         aria-label="Waktu saat ini">
        <i class="bi bi-calendar3 text-muted"></i>
        <span id="teksTanggalIndonesia"><?= e($teksTanggalAwal) ?></span>
        <span class="simaset-datetime-sep">&middot;</span>
        <i class="bi bi-clock text-primary"></i>
        <span id="teksJamRealtime" class="simaset-clock-text"><?= e($teksJamAwal) ?></span>
    </div>
</div>

<!-- Baris 2 Kartu Ringkasan Statistik -->
<div class="row g-3">
    <!-- Kartu Total Pengguna -->
    <div class="col-12 col-sm-6">
        <div class="simaset-stat-card d-flex justify-content-between align-items-center gap-3">
            <div>
                <div class="simaset-stat-label">Total Pengguna</div>
                <div class="simaset-stat-value"><?= $jumlahTotalPengguna ?></div>
            </div>
            <span class="simaset-stat-icon bg-success bg-opacity-10 text-success">
                <i class="bi bi-people-fill"></i>
            </span>
        </div>
    </div>

    <!-- Kartu Total Produk -->
    <div class="col-12 col-sm-6">
        <div class="simaset-stat-card d-flex justify-content-between align-items-center gap-3">
            <div>
                <div class="simaset-stat-label">Total Produk</div>
                <div class="simaset-stat-value"><?= $jumlahTotalProduk ?></div>
            </div>
            <span class="simaset-stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-box-seam-fill"></i>
            </span>
        </div>
    </div>
</div>
