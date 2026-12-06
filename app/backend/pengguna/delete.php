<?php
/**
 * Handler Delete Pengguna (app/backend/pengguna/delete.php).
 *
 * Memvalidasi ID pengguna yang akan dihapus, mengeksekusi query DELETE,
 * memeriksa apakah ada baris yang terhapus, dan mengarahkan kembali ke halaman /pengguna.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mengambil dan memvalidasi ID pengguna dari parameter REQUEST (mendukung POST form dan GET alias)
$idPengguna = parse_valid_id($_REQUEST['id'] ?? '');
if ($idPengguna <= 0) {
    redirect_to(
        'pengguna',
        'error',
        'Permintaan Tidak Valid',
        'Parameter ID pengguna untuk penghapusan tidak valid atau tidak lengkap.'
    );
}

try {
    // Menjalankan query DELETE berdasarkan ID pengguna menggunakan Prepared Statement
    $pernyataanHapusPengguna = $koneksiDatabase->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
    $pernyataanHapusPengguna->bind_param('i', $idPengguna);
    $pernyataanHapusPengguna->execute();

    // Memeriksa apakah ada baris data yang benar-benar terhapus dari database
    $apakahDataTerhapus = $pernyataanHapusPengguna->affected_rows > 0;
    $pernyataanHapusPengguna->close();

    // Jika tidak ada baris yang terhapus, berarti data tidak ditemukan atau sudah dihapus sebelumnya
    if (!$apakahDataTerhapus) {
        redirect_to(
            'pengguna',
            'error',
            'Data Tidak Ditemukan',
            'Data pengguna tidak ditemukan atau sudah terhapus.'
        );
    }

    // Arahkan kembali ke halaman manajemen pengguna dengan notifikasi penghapusan berhasil
    redirect_to('pengguna', 'success', 'Berhasil Dihapus!', 'Data pengguna berhasil dihapus dari sistem.');
} catch (Throwable $kesalahanDatabase) {
    // Tangani kegagalan penghapusan dengan pesan error aman
    redirect_to('pengguna', 'error', 'Gagal Menghapus', 'Terjadi kesalahan saat menghapus data pengguna.');
}
?>
