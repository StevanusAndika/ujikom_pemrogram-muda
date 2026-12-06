<?php
/**
 * Handler Form Edit Produk (app/backend/produk/edit.php).
 *
 * Memvalidasi parameter ID produk dari URL, mengambil data produk dari database,
 * lalu menyimpan data tersebut ke session dan mengarahkan ke halaman /produk
 * agar modal edit terbuka sebagai pop-up di halaman yang sama.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mengambil dan memvalidasi ID produk dari parameter query URL
$idProduk = parse_valid_id($_GET['id'] ?? '');
if ($idProduk <= 0) {
    redirect_to('produk', 'error', 'Data Tidak Ditemukan', 'Parameter ID produk tidak valid.');
}

// Mengambil detail satu produk berdasarkan ID menggunakan Prepared Statement
$pernyataanAmbilProduk = $koneksiDatabase->prepare(
    'SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? LIMIT 1'
);
$pernyataanAmbilProduk->bind_param('i', $idProduk);
$pernyataanAmbilProduk->execute();
$dataProduk = $pernyataanAmbilProduk->get_result()->fetch_assoc();
$pernyataanAmbilProduk->close();

// Jika data produk tidak ditemukan di database, arahkan ke halaman produk dengan pesan error
if (!$dataProduk) {
    redirect_to(
        'produk',
        'error',
        'Data Tidak Ditemukan',
        'Data produk dengan ID #' . $idProduk . ' tidak ditemukan di database.'
    );
}

// Simpan data produk yang akan diubah dan tandai modal edit agar terbuka otomatis di halaman /produk
$_SESSION['old_input']['edit_produk'] = [
    'id_produk'   => (int) $dataProduk['id_produk'],
    'nama_produk' => $dataProduk['nama_produk'],
    'harga'       => (string) $dataProduk['harga'],
    'stok'        => (string) $dataProduk['stok'],
];
$_SESSION['open_modal'] = 'modalEditProduk';

// Arahkan ke halaman manajemen produk untuk menampilkan modal edit pop-up
redirect_to('produk');
?>
