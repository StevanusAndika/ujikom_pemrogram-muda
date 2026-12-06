<?php
/**
 * Formulir Edit Data Produk (views/produk/edit.php).
 *
 * Menampilkan header halaman dan formulir pembaruan nama produk, harga,
 * serta stok dalam kartu modern bergaya Tailwind CSS.
 */
?>

<!-- Tata letak terpusat untuk formulir edit produk -->
<div class="row justify-content-center">
    <div class="col-12 col-md-9 col-lg-6">
        <!-- Header singkat dan tombol kembali -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="simaset-page-title mb-0">Ubah Data Produk</h1>
                <p class="simaset-page-subtitle">Perbarui rincian inventaris produk #<?= (int) $dataProduk['id_produk'] ?>.</p>
            </div>
            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-simaset-outline btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <!-- Kartu formulir edit produk -->
        <div class="card simaset-card">
            <form method="POST"
                  action="<?= e(base_url('produk/update')) ?>"
                  class="simaset-form"
                  data-validate="produk"
                  novalidate>
                <!-- Menyimpan ID produk target secara tersembunyi -->
                <input type="hidden" name="id_produk" value="<?= (int) $dataProduk['id_produk'] ?>">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label for="edit_produk_nama" class="form-label fw-semibold small text-dark">
                            Nama Produk <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="edit_produk_nama"
                               name="nama_produk"
                               maxlength="100"
                               value="<?= e($dataProduk['nama_produk']) ?>"
                               required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_produk_harga" class="form-label fw-semibold small text-dark">
                            Harga (Rp) <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               inputmode="numeric"
                               class="form-control"
                               id="edit_produk_harga"
                               name="harga"
                               value="<?= e($dataProduk['harga']) ?>"
                               required>
                    </div>
                    <div class="mb-0">
                        <label for="edit_produk_stok" class="form-label fw-semibold small text-dark">
                            Stok <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               inputmode="numeric"
                               class="form-control"
                               id="edit_produk_stok"
                               name="stok"
                               value="<?= e($dataProduk['stok']) ?>"
                               required>
                    </div>
                </div>
                <div class="card-footer bg-light bg-opacity-50 border-top d-flex justify-content-end gap-2 px-4 py-3">
                    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-simaset-outline">Batal</a>
                    <button type="submit" class="btn btn-simaset-dark px-4">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
