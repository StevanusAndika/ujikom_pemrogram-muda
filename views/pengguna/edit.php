<?php
/**
 * Formulir Edit Data Pengguna (views/pengguna/edit.php).
 *
 * Menampilkan header halaman dan formulir pembaruan nama serta email pengguna
 * dalam kartu modern bergaya Tailwind CSS.
 */
?>

<!-- Tata letak terpusat untuk formulir edit pengguna -->
<div class="row justify-content-center">
    <div class="col-12 col-md-9 col-lg-6">
        <!-- Header singkat dan tombol kembali -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h1 class="simaset-page-title mb-0">Ubah Data Pengguna</h1>
                <p class="simaset-page-subtitle">Perbarui informasi akun pengguna #<?= (int) $dataPengguna['id_pengguna'] ?>.</p>
            </div>
            <a href="<?= e(base_url('index.php')) ?>" class="btn btn-simaset-outline btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>

        <!-- Kartu formulir edit pengguna -->
        <div class="card simaset-card">
            <form method="POST"
                  action="<?= e(base_url('pengguna/update')) ?>"
                  class="simaset-form"
                  data-validate="pengguna"
                  novalidate>
                <!-- Menyimpan ID pengguna target secara tersembunyi -->
                <input type="hidden" name="id_pengguna" value="<?= (int) $dataPengguna['id_pengguna'] ?>">
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label for="edit_pengguna_nama" class="form-label fw-semibold small text-dark">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="edit_pengguna_nama"
                               name="nama"
                               maxlength="100"
                               value="<?= e($dataPengguna['nama']) ?>"
                               required>
                    </div>
                    <div class="mb-0">
                        <label for="edit_pengguna_email" class="form-label fw-semibold small text-dark">
                            Alamat Email <span class="text-danger">*</span>
                        </label>
                        <input type="email"
                               class="form-control"
                               id="edit_pengguna_email"
                               name="email"
                               maxlength="100"
                               value="<?= e($dataPengguna['email']) ?>"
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
