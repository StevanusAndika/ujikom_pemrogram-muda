<?php
/**
 * Handler Read Daftar Produk (app/backend/produk/index.php).
 *
 * Mengambil seluruh data produk dari database, mengukur durasi eksekusi query,
 * lalu merender halaman manajemen produk.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mencatat waktu awal sebelum eksekusi query untuk mengukur kecepatan pembacaan data
$waktuMulaiQuery = microtime(true);

// Mengambil seluruh data produk melalui kelas OOP Produk
$modelProduk  = new Produk($koneksiDatabase);
$daftarProduk = $modelProduk->index();

// Menghitung total waktu eksekusi query dalam satuan milidetik
$durasiQueryMilidetik = round((microtime(true) - $waktuMulaiQuery) * 1000, 2);

// Mengirimkan data produk ke view manajemen produk
render_view('produk/index.php', [
    'halamanAktif'          => 'produk',
    'judulHalaman'          => 'Manajemen Produk - SIMASET',
    'daftarProduk'          => $daftarProduk,
    'durasiQueryMilidetik'  => $durasiQueryMilidetik,
]);
?>
