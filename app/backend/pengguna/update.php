<?php
/**
 * Handler Update Pengguna (app/backend/pengguna/update.php).
 *
 * Memverifikasi request POST, memeriksa keberadaan ID pengguna di database,
 * memvalidasi input dan keunikan email, memperbarui data pengguna, lalu
 * mengarahkan kembali ke halaman manajemen pengguna (/pengguna).
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Pastikan endpoint hanya menerima metode HTTP POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('pengguna');
}

// Memvalidasi ID pengguna yang dikirim dari input tersembunyi pada modal edit
$idPengguna = parse_valid_id($_POST['id_pengguna'] ?? '');
if ($idPengguna <= 0) {
    redirect_to('pengguna', 'error', 'Data Tidak Ditemukan', 'Parameter ID pengguna tidak valid.');
}

// Memastikan record pengguna dengan ID tersebut benar-benar ada di database sebelum diperbarui
$pernyataanCekPengguna = $koneksiDatabase->prepare(
    'SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? LIMIT 1'
);
$pernyataanCekPengguna->bind_param('i', $idPengguna);
$pernyataanCekPengguna->execute();
$apakahPenggunaAda = $pernyataanCekPengguna->get_result()->num_rows > 0;
$pernyataanCekPengguna->close();

// Jika ID pengguna tidak ada di database, hentikan proses dan arahkan ke halaman pengguna
if (!$apakahPenggunaAda) {
    redirect_to(
        'pengguna',
        'error',
        'Data Tidak Ditemukan',
        'Data pengguna dengan ID #' . $idPengguna . ' tidak ditemukan di database.'
    );
}

// Menjalankan validasi terhadap nama dan email baru yang dikirimkan
$hasilValidasiPengguna = validasi_pengguna($_POST['nama'] ?? '', $_POST['email'] ?? '');

// Jika validasi input gagal, simpan input lama & ID modal edit ke session lalu kembali ke /pengguna
if (!$hasilValidasiPengguna['valid']) {
    $_SESSION['old_input']['edit_pengguna'] = [
        'id_pengguna' => $idPengguna,
        'nama'        => $hasilValidasiPengguna['nama'],
        'email'       => $hasilValidasiPengguna['email'],
    ];
    $_SESSION['open_modal'] = 'modalEditPengguna';
    redirect_to('pengguna', 'error', 'Validasi Gagal', implode(' ', $hasilValidasiPengguna['errors']));
}

try {
    // Periksa keunikan email dengan mengecualikan ID pengguna yang sedang diubah=
    if (email_sudah_terdaftar($koneksiDatabase, $hasilValidasiPengguna['email'], $idPengguna)) {
        $_SESSION['old_input']['edit_pengguna'] = [
            'id_pengguna' => $idPengguna,
            'nama'        => $hasilValidasiPengguna['nama'],
            'email'       => $hasilValidasiPengguna['email'],
        ];
        $_SESSION['open_modal'] = 'modalEditPengguna';
        redirect_to(
            'pengguna',
            'error',
            'Email Sudah Terdaftar',
            'Alamat email tersebut sudah digunakan oleh pengguna lain.'
        );
    }

    // Perbarui nama dan email pengguna di database menggunakan Prepared Statement
    $pernyataanPerbaruiPengguna = $koneksiDatabase->prepare(
        'UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?'
    );
    $pernyataanPerbaruiPengguna->bind_param(
        'ssi',
        $hasilValidasiPengguna['nama'],
        $hasilValidasiPengguna['email'],
        $idPengguna
    );
    $pernyataanPerbaruiPengguna->execute();
    $pernyataanPerbaruiPengguna->close();

    // Arahkan kembali ke halaman manajemen pengguna disertai pesan berhasil
    redirect_to('pengguna', 'success', 'Berhasil!', 'Data pengguna berhasil diperbarui.');
} catch (Throwable $kesalahanDatabase) {
    // Jika terjadi kesalahan database saat update, arahkan kembali ke /pengguna dengan modal edit terbuka
    $_SESSION['old_input']['edit_pengguna'] = [
        'id_pengguna' => $idPengguna,
        'nama'        => $hasilValidasiPengguna['nama'],
        'email'       => $hasilValidasiPengguna['email'],
    ];
    $_SESSION['open_modal'] = 'modalEditPengguna';
    redirect_to(
        'pengguna',
        'error',
        'Gagal Memperbarui',
        'Terjadi kesalahan saat memperbarui data pengguna.'
    );
}
?>
