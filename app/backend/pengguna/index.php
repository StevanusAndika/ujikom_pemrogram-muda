<?php
/**
 * Handler Read Daftar Pengguna (app/backend/pengguna/index.php).
 *
 * Mengambil seluruh daftar pengguna dari database beserta catatan waktu query,
 * lalu menampilkannya pada halaman manajemen pengguna.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mencatat waktu mulai query untuk pemantauan kecepatan akses database
$waktuMulaiQuery = microtime(true);

// Mengambil seluruh data pengguna melalui kelas OOP Pengguna
$modelPengguna  = new Pengguna($koneksiDatabase);
$daftarPengguna = $modelPengguna->index();

// Menghitung lama eksekusi query dalam milidetik
$durasiQueryMilidetik = round((microtime(true) - $waktuMulaiQuery) * 1000, 2);

// Merender tampilan daftar pengguna dengan data yang telah diambil
render_view('pengguna/index.php', [
    'halamanAktif'          => 'pengguna',
    'judulHalaman'          => 'Manajemen Pengguna - SIMASET',
    'daftarPengguna'        => $daftarPengguna,
    'durasiQueryMilidetik'  => $durasiQueryMilidetik,
]);
?>