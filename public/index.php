<?php
/**
 * Front Entry Point & Dispatcher Rute Aplikasi SIMASET (public/index.php).
 *
 * Memuat daftar rute dari Routes/web.php dan meneruskan setiap permintaan HTTP
 * ke file handler yang sesuai di dalam folder app/backend/.
 */

// Saat dijalankan melalui PHP built-in server, biarkan server melayani aset statis (CSS/JS/gambar) secara langsung
if (PHP_SAPI === 'cli-server') {
    $pathPermintaanUrl = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $pathFileStatis    = __DIR__ . $pathPermintaanUrl;

    // Jika target merupakan file non-PHP yang benar-benar ada, kembalikan false agar disajikan langsung oleh server
    if ($pathPermintaanUrl !== '/' && is_file($pathFileStatis) && pathinfo($pathFileStatis, PATHINFO_EXTENSION) !== 'php') {
        return false;
    }
}

// Memuat konfigurasi database, session, dan kumpulan fungsi pembantu utama
require_once __DIR__ . '/../Koneksi.php';

// Memuat peta rute aplikasi dari file Routes/web.php
$daftarRuteWeb = require __DIR__ . '/../Routes/web.php';

// Mengambil nama rute dari parameter query 'route' atau 'page'
$ruteMentah = $_GET['route'] ?? $_GET['page'] ?? '';

// Jika parameter query kosong pada PHP built-in server, ekstrak rute dari path URI permintaan
if ($ruteMentah === '' && PHP_SAPI === 'cli-server') {
    $pathPermintaanUrl = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $ruteMentah        = ltrim($pathPermintaanUrl, '/');
}

// Menghapus garis miring di awal dan akhir rute agar cocok dengan kunci pada array rute
$ruteAktif = trim((string) $ruteMentah, '/');

// Memeriksa apakah rute terdaftar dan file handler-nya tersedia, lalu mengeksekusinya
if (isset($daftarRuteWeb[$ruteAktif]) && is_file($daftarRuteWeb[$ruteAktif])) {
    require $daftarRuteWeb[$ruteAktif];
    exit;
}

// Jika rute tidak ditemukan pada sistem, arahkan kembali ke dashboard disertai notifikasi error
redirect_to(
    'index.php',
    'error',
    'Halaman Tidak Ditemukan',
    'Rute "' . $ruteAktif . '" tidak terdaftar pada sistem.'
);
?>
