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
    // Menjalankan query DELETE untuk menghapus baris produk sesuai ID menggunakan Prepared Statement
    $pernyataanHapusProduk = $koneksiDatabase->prepare('DELETE FROM produk WHERE id_produk = ?');
    $pernyataanHapusProduk->bind_param('i', $idProduk);
    $pernyataanHapusProduk->execute();

    // Memeriksa apakah ada baris produk yang terhapus dari database
    $apakahDataTerhapus = $pernyataanHapusProduk->affected_rows > 0;
    $pernyataanHapusProduk->close();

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
