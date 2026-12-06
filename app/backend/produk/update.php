<?php
/**
 * Handler Update Produk (app/backend/produk/update.php).
 *
 * Memverifikasi request POST, memastikan ID produk ada di database,
 * memvalidasi input baru, memperbarui data produk, lalu mengarahkan
 * kembali ke halaman manajemen produk (/produk).
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Pastikan endpoint hanya memproses permintaan dengan metode HTTP POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('produk');
}

// Memvalidasi ID produk dari input tersembunyi pada modal edit
$idProduk = parse_valid_id($_POST['id_produk'] ?? '');
if ($idProduk <= 0) {
    redirect_to('produk', 'error', 'Data Tidak Ditemukan', 'Parameter ID produk tidak valid.');
}

// Memeriksa apakah record produk dengan ID tersebut benar-benar terdaftar di database
$pernyataanCekProduk = $koneksiDatabase->prepare(
    'SELECT id_produk FROM produk WHERE id_produk = ? LIMIT 1'
);
$pernyataanCekProduk->bind_param('i', $idProduk);
$pernyataanCekProduk->execute();
$apakahProdukAda = $pernyataanCekProduk->get_result()->num_rows > 0;
$pernyataanCekProduk->close();

// Jika ID produk tidak ditemukan di database, hentikan proses dan arahkan ke halaman produk
if (!$apakahProdukAda) {
    redirect_to(
        'produk',
        'error',
        'Data Tidak Ditemukan',
        'Data produk dengan ID #' . $idProduk . ' tidak ditemukan di database.'
    );
}

// Menjalankan validasi terhadap nilai nama produk, harga, dan stok yang dikirimkan
$hasilValidasiProduk = validasi_produk(
    $_POST['nama_produk'] ?? '',
    $_POST['harga'] ?? '',
    $_POST['stok'] ?? ''
);

// Jika validasi gagal, simpan input lama & ID modal edit ke session lalu arahkan kembali ke /produk
if (!$hasilValidasiProduk['valid']) {
    $_SESSION['old_input']['edit_produk'] = [
        'id_produk'   => $idProduk,
        'nama_produk' => $hasilValidasiProduk['nama_produk'],
        'harga'       => $hasilValidasiProduk['harga'],
        'stok'        => $hasilValidasiProduk['stok'],
    ];
    $_SESSION['open_modal'] = 'modalEditProduk';
    redirect_to('produk', 'error', 'Validasi Gagal', implode(' ', $hasilValidasiProduk['errors']));
}

try {
    // Mengonversi harga dan stok hasil validasi ke tipe bilangan bulat
    $hargaProduk = (int) $hasilValidasiProduk['harga'];
    $stokProduk  = (int) $hasilValidasiProduk['stok'];

    // Memperbarui data produk di database menggunakan Prepared Statement
    $pernyataanPerbaruiProduk = $koneksiDatabase->prepare(
        'UPDATE produk SET nama_produk = ?, harga = ?, stok = ? WHERE id_produk = ?'
    );
    $pernyataanPerbaruiProduk->bind_param(
        'siii',
        $hasilValidasiProduk['nama_produk'],
        $hargaProduk,
        $stokProduk,
        $idProduk
    );
    $pernyataanPerbaruiProduk->execute();
    $pernyataanPerbaruiProduk->close();

    // Arahkan kembali ke halaman manajemen produk disertai notifikasi pembaruan berhasil
    redirect_to('produk', 'success', 'Berhasil!', 'Data produk berhasil diperbarui.');
} catch (Throwable $kesalahanDatabase) {
    // Jika terjadi kesalahan saat query update, kembalikan ke /produk dengan modal edit terbuka
    $_SESSION['old_input']['edit_produk'] = [
        'id_produk'   => $idProduk,
        'nama_produk' => $hasilValidasiProduk['nama_produk'],
        'harga'       => $hasilValidasiProduk['harga'],
        'stok'        => $hasilValidasiProduk['stok'],
    ];
    $_SESSION['open_modal'] = 'modalEditProduk';
    redirect_to(
        'produk',
        'error',
        'Gagal Memperbarui',
        'Terjadi kesalahan saat memperbarui data produk.'
    );
}
?>
