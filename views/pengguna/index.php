<?php
/**
 * Halaman Manajemen Pengguna (views/pengguna/index.php).
 *
 * Melindungi view dari akses langsung tanpa Front Router, menampilkan header
 * halaman modern beserta tombol tambah pengguna, bar pencarian cepat dengan tombol
 * reset merah, dan komponen tabel data pengguna.
 */

// Cegah akses langsung ke file view apabila konstanta SIMASET_LOADED belum didefinisikan
if (!defined('SIMASET_LOADED')) {
    header('Location: ../../public/pengguna');
    exit;
}
?>

<!-- Header Halaman Manajemen Pengguna -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="simaset-page-title">Manajemen Pengguna</h1>
        <p class="simaset-page-subtitle">Kelola seluruh data akun pengguna terdaftar pada sistem SIMASET.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button"
                class="btn btn-simaset-dark d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahPengguna">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Pengguna</span>
        </button>
    </div>
</div>

<!-- Bar Pencarian Cepat Khusus Data Pengguna -->
<div class="simaset-filter-card mb-4">
    <form id="formFilterSimaset" class="row g-2 align-items-end" onsubmit="return false;">
        <div class="col-12 col-md-8 col-lg-9">
            <label for="filterKataKunci" class="simaset-field-label">Pencarian Pengguna</label>
            <div class="simaset-search-wrapper position-relative">
                <input type="text"
                       id="filterKataKunci"
                       class="form-control simaset-search-input"
                       placeholder="Cari berdasarkan nama atau alamat email pengguna...">
                <!-- Tombol hapus (x) muncul otomatis di pojok kanan input saat ada kata kunci -->
                <button type="button"
                        id="btnHapusPencarian"
                        class="simaset-search-clear d-none"
                        aria-label="Hapus teks pencarian"
                        title="Hapus pencarian">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>
        <div class="col-12 col-md-4 col-lg-3 d-flex gap-2">
            <button type="button" id="btnTerapkanFilter" class="btn btn-simaset-dark flex-fill">Filter</button>
            <button type="button" id="btnResetFilter" class="btn btn-simaset-rose">Reset</button>
        </div>
    </form>
</div>

<!-- Menyertakan komponen tabel data pengguna dan modal tambah pengguna -->
<div id="bagianTabelPengguna">
    <?php require __DIR__ . '/table.php'; ?>
</div>
