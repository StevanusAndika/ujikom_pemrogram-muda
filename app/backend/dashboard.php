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

// Mengambil seluruh data pengguna terbaru dari tabel pengguna menggunakan Prepared Statement
$pernyataanQueryPengguna = $koneksiDatabase->prepare(
    'SELECT id_pengguna, nama, email FROM pengguna ORDER BY id_pengguna DESC'
);
$pernyataanQueryPengguna->execute();
$daftarPengguna = $pernyataanQueryPengguna->get_result()->fetch_all(MYSQLI_ASSOC);
$pernyataanQueryPengguna->close();

// Mengambil seluruh data produk terbaru dari tabel produk menggunakan Prepared Statement
$pernyataanQueryProduk = $koneksiDatabase->prepare(
    'SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY id_produk DESC'
);
$pernyataanQueryProduk->execute();
$daftarProduk = $pernyataanQueryProduk->get_result()->fetch_all(MYSQLI_ASSOC);
$pernyataanQueryProduk->close();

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
