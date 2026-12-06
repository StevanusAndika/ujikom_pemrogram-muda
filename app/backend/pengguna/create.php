<?php
/**
 * Handler Create Pengguna (app/backend/pengguna/create.php).
 *
 * Memvalidasi input penambahan pengguna baru, memeriksa keunikan email,
 * menyimpan data ke tabel pengguna, dan mengembalikan pengguna ke halaman asal.
 */

// Memuat koneksi database dan fungsi utilitas utama
require_once __DIR__ . '/../../../Koneksi.php';

// Menentukan halaman tujuan redirect setelah proses selesai (halaman pengguna atau dashboard)
$halamanTujuanRedirect = ($_POST['redirect_page'] ?? '') === 'pengguna' ? 'pengguna' : 'index.php';

// Tolak akses non-POST dengan mengarahkan langsung ke halaman tujuan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to($halamanTujuanRedirect);
}

// Menjalankan validasi terpusat pada input nama dan email pengguna
$hasilValidasiPengguna = validasi_pengguna($_POST['nama'] ?? '', $_POST['email'] ?? '');

// Jika validasi gagal, simpan input lama & ID modal ke session agar form tetap terisi saat dibuka ulang
if (!$hasilValidasiPengguna['valid']) {
    $_SESSION['old_input']['pengguna'] = [
        'nama'  => $hasilValidasiPengguna['nama'],
        'email' => $hasilValidasiPengguna['email'],
    ];
    $_SESSION['open_modal'] = 'modalTambahPengguna';
    redirect_to(
        $halamanTujuanRedirect,
        'error',
        'Validasi Gagal',
        implode(' ', $hasilValidasiPengguna['errors'])
    );
}

try {
    // Periksa apakah alamat email sudah digunakan oleh pengguna lain di database
    if (email_sudah_terdaftar($koneksiDatabase, $hasilValidasiPengguna['email'])) {
        $_SESSION['old_input']['pengguna'] = [
            'nama'  => $hasilValidasiPengguna['nama'],
            'email' => $hasilValidasiPengguna['email'],
        ];
        $_SESSION['open_modal'] = 'modalTambahPengguna';
        redirect_to(
            $halamanTujuanRedirect,
            'error',
            'Email Sudah Terdaftar',
            'Alamat email tersebut sudah digunakan oleh pengguna lain.'
        );
    }

    // Simpan data pengguna baru menggunakan Prepared Statement untuk mencegah SQL Injection
    $pernyataanSimpanPengguna = $koneksiDatabase->prepare(
        'INSERT INTO pengguna (nama, email) VALUES (?, ?)'
    );
    $pernyataanSimpanPengguna->bind_param(
        'ss',
        $hasilValidasiPengguna['nama'],
        $hasilValidasiPengguna['email']
    );
    $pernyataanSimpanPengguna->execute();
    $pernyataanSimpanPengguna->close();

    // Arahkan kembali ke halaman tujuan dengan notifikasi sukses
    redirect_to($halamanTujuanRedirect, 'success', 'Berhasil!', 'Data pengguna berhasil ditambahkan.');
} catch (Throwable $kesalahanDatabase) {
    // Tangani kegagalan operasi database tanpa menampilkan detail teknis sensitif ke pengguna
    redirect_to(
        $halamanTujuanRedirect,
        'error',
        'Gagal Menyimpan',
        'Terjadi kesalahan saat menyimpan data pengguna.'
    );
}
?>