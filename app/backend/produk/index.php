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

// Mengambil seluruh data produk diurutkan dari ID terbaru menggunakan Prepared Statement
$pernyataanQueryProduk = $koneksiDatabase->prepare(
    'SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY id_produk DESC'
);
$pernyataanQueryProduk->execute();
$daftarProduk = $pernyataanQueryProduk->get_result()->fetch_all(MYSQLI_ASSOC);
$pernyataanQueryProduk->close();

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
