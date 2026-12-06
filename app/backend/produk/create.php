<?php
/**
 * Handler Create Produk (app/backend/produk/create.php).
 *
 * Memvalidasi input penambahan produk baru (nama, harga, stok),
 * menyimpan record ke tabel produk, dan mengalihkan pengguna kembali ke halaman asal.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Menentukan rute tujuan redirect setelah proses tambah produk (halaman produk atau dashboard)
$halamanTujuanRedirect = ($_POST['redirect_page'] ?? '') === 'produk' ? 'produk' : 'index.php';

// Tolak request selain metode POST dengan mengarahkan langsung ke halaman tujuan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to($halamanTujuanRedirect);
}

// Menjalankan validasi terpusat pada input nama produk, harga, dan stok
$hasilValidasiProduk = validasi_produk(
    $_POST['nama_produk'] ?? '',
    $_POST['harga'] ?? '',
    $_POST['stok'] ?? ''
);

// Jika validasi gagal, simpan input lama & buka ulang modal tambah produk pada redirect berikutnya
if (!$hasilValidasiProduk['valid']) {
    $_SESSION['old_input']['produk'] = [
        'nama_produk' => $hasilValidasiProduk['nama_produk'],
        'harga'       => $hasilValidasiProduk['harga'],
        'stok'        => $hasilValidasiProduk['stok'],
    ];
    $_SESSION['open_modal'] = 'modalTambahProduk';
    redirect_to(
        $halamanTujuanRedirect,
        'error',
        'Validasi Gagal',
        implode(' ', $hasilValidasiProduk['errors'])
    );
}

try {
    // Mengonversi nilai harga dan stok yang sudah lolos validasi menjadi tipe integer
    $hargaProduk = (int) $hasilValidasiProduk['harga'];
    $stokProduk  = (int) $hasilValidasiProduk['stok'];

    // Menyimpan data produk baru ke database menggunakan Prepared Statement
    $pernyataanSimpanProduk = $koneksiDatabase->prepare(
        'INSERT INTO produk (nama_produk, harga, stok) VALUES (?, ?, ?)'
    );
    $pernyataanSimpanProduk->bind_param(
        'sii',
        $hasilValidasiProduk['nama_produk'],
        $hargaProduk,
        $stokProduk
    );
    $pernyataanSimpanProduk->execute();
    $pernyataanSimpanProduk->close();

    // Arahkan kembali ke halaman tujuan disertai notifikasi sukses
    redirect_to($halamanTujuanRedirect, 'success', 'Berhasil!', 'Data produk berhasil ditambahkan.');
} catch (Throwable $kesalahanDatabase) {
    // Tangani kegagalan penyimpanan database dengan pesan error aman
    redirect_to(
        $halamanTujuanRedirect,
        'error',
        'Gagal Menyimpan',
        'Terjadi kesalahan saat menyimpan data produk.'
    );
}
?>
