<?php
/**
 * Handler Form Edit Pengguna (app/backend/pengguna/edit.php).
 *
 * Memvalidasi parameter ID dari URL, mengambil data pengguna dari database,
 * lalu menyimpan data tersebut ke session dan mengarahkan ke halaman /pengguna
 * agar modal edit terbuka sebagai pop-up di halaman yang sama.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Mengambil dan memvalidasi ID pengguna dari parameter query URL
$idPengguna = parse_valid_id($_GET['id'] ?? '');
if ($idPengguna <= 0) {
    redirect_to('pengguna', 'error', 'Data Tidak Ditemukan', 'Parameter ID pengguna tidak valid.');
}

// Mengambil data satu pengguna berdasarkan ID melalui kelas OOP Pengguna
$modelPengguna = new Pengguna($koneksiDatabase);
$dataPengguna  = $modelPengguna->edit($idPengguna);

// Jika data pengguna tidak ditemukan di database, arahkan ke halaman pengguna dengan pesan error
if (!$dataPengguna) {
    redirect_to(
        'pengguna',
        'error',
        'Data Tidak Ditemukan',
        'Data pengguna dengan ID #' . $idPengguna . ' tidak ditemukan di database.'
    );
}

// Simpan data pengguna yang akan diubah dan tandai modal edit agar terbuka otomatis di halaman /pengguna
$_SESSION['old_input']['edit_pengguna'] = [
    'id_pengguna' => (int) $dataPengguna['id_pengguna'],
    'nama'        => $dataPengguna['nama'],
    'email'       => $dataPengguna['email'],
];
$_SESSION['open_modal'] = 'modalEditPengguna';

// Arahkan ke halaman manajemen pengguna untuk menampilkan modal edit pop-up
redirect_to('pengguna');
?>
