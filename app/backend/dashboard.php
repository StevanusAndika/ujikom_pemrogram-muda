<?php
/**
 * Handler Dashboard Utama SIMASET (app/backend/dashboard.php).
 *
 * Mengambil seluruh data entitas Pengguna dan Produk dari database,
 * mengukur durasi eksekusi query, lalu merender halaman dashboard utama.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../Koneksi.php';

// Mencatat waktu awal sebelum eksekusi query untuk mengukur performa pembacaan data
$waktuMulaiQuery = microtime(true);

// Mengambil seluruh data pengguna dan produk melalui kelas OOP masing-masing
$daftarPengguna = (new Pengguna($koneksiDatabase))->index();
$daftarProduk   = (new Produk($koneksiDatabase))->index();

// Menghitung total waktu eksekusi kedua query dalam satuan milidetik
$durasiQueryMilidetik = round((microtime(true) - $waktuMulaiQuery) * 1000, 2);

// Mengirimkan data hasil query ke view dashboard untuk ditampilkan
render_view('dashboard.php', [
    'halamanAktif'          => 'dashboard',
    'judulHalaman'          => 'Dashboard - SIMASET',
    'daftarPengguna'        => $daftarPengguna,
    'daftarProduk'          => $daftarProduk,
    'durasiQueryMilidetik'  => $durasiQueryMilidetik,
]);
?>
