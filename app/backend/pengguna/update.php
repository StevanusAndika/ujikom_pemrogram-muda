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

// Memastikan record pengguna dengan ID tersebut benar-benar ada di database melalui kelas OOP Pengguna
$modelPengguna     = new Pengguna($koneksiDatabase);
$apakahPenggunaAda = $modelPengguna->apakahAda($idPengguna);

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
    // Periksa keunikan email dengan mengecualikan ID pengguna yang sedang diubah
    if ($modelPengguna->emailSudahTerdaftar($hasilValidasiPengguna['email'], $idPengguna)) {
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

    // Perbarui nama dan email pengguna di database melalui kelas OOP Pengguna
    $modelPengguna->isiData($hasilValidasiPengguna['nama'], $hasilValidasiPengguna['email']);
    $modelPengguna->update($idPengguna);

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
