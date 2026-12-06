<?php
/**
 * Halaman Manajemen Produk (views/produk/index.php).
 *
 * Melindungi view dari akses langsung tanpa Front Router, menampilkan header
 * halaman modern beserta tombol tambah produk, bar pencarian/filter stok dengan
 * tombol reset merah, dan komponen tabel data produk.
 */

// Cegah akses langsung ke file view apabila konstanta SIMASET_LOADED belum didefinisikan
if (!defined('SIMASET_LOADED')) {
    header('Location: ../../public/produk');
    exit;
}
?>

<!-- Header Halaman Manajemen Produk -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="simaset-page-title">Manajemen Produk</h1>
        <p class="simaset-page-subtitle">Kelola data barang, harga jual, dan ketersediaan stok pada sistem SIMASET.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <button type="button"
                class="btn btn-simaset-dark d-inline-flex align-items-center gap-2"
                data-bs-toggle="modal"
                data-bs-target="#modalTambahProduk">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Produk</span>
        </button>
    </div>
</div>

<!-- Bar Pencarian & Filter Stok Khusus Data Produk -->
<div class="simaset-filter-card mb-4">
    <form id="formFilterSimaset" class="row g-2 align-items-end" onsubmit="return false;">
        <div class="col-12 col-md-6 col-lg-6">
            <label for="filterKataKunci" class="simaset-field-label">Pencarian Produk</label>
            <div class="simaset-search-wrapper position-relative">
                <input type="text"
                       id="filterKataKunci"
                       class="form-control simaset-search-input"
                       placeholder="Cari berdasarkan nama produk, harga, atau ID...">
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
        <div class="col-12 col-md-3 col-lg-3">
            <label for="filterStatusStok" class="simaset-field-label">Status Stok</label>
            <select id="filterStatusStok" class="form-select">
                <option value="semua">Semua Stok</option>
                <option value="aman">Stok Aman (&gt; 5)</option>
                <option value="menipis">Stok Menipis (&lt; 5)</option>
            </select>
        </div>
        <div class="col-12 col-md-3 col-lg-3 d-flex gap-2">
            <button type="button" id="btnTerapkanFilter" class="btn btn-simaset-dark flex-fill">Filter</button>
            <button type="button" id="btnResetFilter" class="btn btn-simaset-rose">Reset</button>
        </div>
    </form>
</div>

<!-- Menyertakan komponen tabel data produk dan modal tambah produk -->
<div id="bagianTabelProduk">
    <?php require __DIR__ . '/table.php'; ?>
</div>
