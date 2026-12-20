<?php
/**
 * Handler Delete Produk (app/backend/produk/delete.php).
 *
 * Memvalidasi ID produk yang akan dihapus, mengeksekusi perintah DELETE,
 * memastikan data benar-benar terhapus, dan mengarahkan kembali ke halaman /produk.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mengambil dan memvalidasi ID produk dari parameter REQUEST (mendukung POST dan GET alias)
$idProduk = parse_valid_id($_REQUEST['id'] ?? '');
if ($idProduk <= 0) {
    redirect_to(
        'produk',
        'error',
        'Permintaan Tidak Valid',
        'Parameter ID produk untuk penghapusan tidak valid atau tidak lengkap.'
    );
}

try {
    // Menghapus data produk berdasarkan ID melalui kelas OOP Produk
    $modelProduk        = new Produk($koneksiDatabase);
    $apakahDataTerhapus = $modelProduk->delete($idProduk);

    // Jika tidak ada baris yang terpengaruh, beri tahu bahwa data tidak ditemukan atau sudah terhapus
    if (!$apakahDataTerhapus) {
        redirect_to(
            'produk',
            'error',
            'Data Tidak Ditemukan',
            'Data produk tidak ditemukan atau sudah terhapus.'
        );
    }

    // Arahkan kembali ke halaman manajemen produk dengan notifikasi sukses
    redirect_to('produk', 'success', 'Berhasil Dihapus!', 'Data produk berhasil dihapus dari sistem.');
} catch (Throwable $kesalahanDatabase) {
    // Tangani kegagalan penghapusan database dengan pesan kesalahan yang aman
    redirect_to('produk', 'error', 'Gagal Menghapus', 'Terjadi kesalahan saat menghapus data produk.');
}
?>
