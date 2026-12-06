<?php
/**
 * Tabel Data Pengguna & Modal Tambah/Edit Pengguna (views/pengguna/table.php).
 *
 * Menampilkan daftar pengguna dalam kartu tabel bergaya modern dengan dukungan
 * filter pencarian, informasi jumlah data tampil di pojok kiri bawah, pagination
 * otomatis apabila data melebihi 5 baris, serta modal pop-up tambah dan edit pengguna.
 */

// Mengambil input lama dari session jika proses tambah atau edit pengguna sebelumnya perlu memulihkan nilai form
$dataPenggunaSebelumnya = $inputSebelumnya['pengguna'] ?? ['nama' => '', 'email' => ''];
$dataEditPengguna       = $inputSebelumnya['edit_pengguna'] ?? ['id_pengguna' => '', 'nama' => '', 'email' => ''];

// Menghitung total seluruh data pengguna untuk ringkasan pojok kiri bawah tabel
$totalSeluruhPengguna = count($daftarPengguna);
$jumlahTampilAwal     = min(5, $totalSeluruhPengguna);
?>
<!-- Kartu Data Pengguna -->
<div class="card simaset-card">
    <div class="card-header d-flex justify-content-between align-items-center card-header-stack">
        <div class="d-flex align-items-center gap-3">
            <span class="simaset-stat-icon bg-success bg-opacity-10 text-success" style="width: 38px; height: 38px; font-size: 1rem;">
                <i class="bi bi-people-fill"></i>
            </span>
            <div>
                <h2 class="h6 mb-0 fw-bold text-dark">Data Pengguna</h2>
                <small class="text-muted">Total <?= $totalSeluruhPengguna ?> pengguna terdaftar</small>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="tabelPengguna">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 60px;">No</th>
                        <th style="width: 90px;">ID</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th class="text-end pe-4" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Tampilkan pesan kondisi kosong apabila belum ada data pengguna di database
                    if (empty($daftarPengguna)):
                    ?>
                        <tr>
                            <td colspan="5" class="text-center empty-state">
                                <i class="bi bi-inbox"></i>
                                <div class="fw-semibold text-secondary">Tidak ada data pengguna ditemukan.</div>
                                <small>Klik tombol &ldquo;Tambah Pengguna&rdquo; untuk menambahkan data baru.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        // Iterasi seluruh baris data pengguna; baris ke-6 dst disembunyikan awal untuk pagination
                        foreach ($daftarPengguna as $indeksBaris => $barisPengguna):
                            $teksPencarianPengguna = mb_strtolower(
                                $barisPengguna['id_pengguna'] . ' ' . $barisPengguna['nama'] . ' ' . $barisPengguna['email'],
                                'UTF-8'
                            );
                        ?>
                            <tr class="simaset-row-pengguna <?= $indeksBaris >= 5 ? 'd-none' : '' ?>"
                                data-search="<?= e($teksPencarianPengguna) ?>">
                                <td class="ps-4 text-muted"><?= $indeksBaris + 1 ?></td>
                                <td>
                                    <span class="simaset-id-pill">#<?= (int) $barisPengguna['id_pengguna'] ?></span>
                                </td>
                                <td class="fw-semibold text-dark"><?= e($barisPengguna['nama']) ?></td>
                                <td>
                                    <span class="text-secondary">
                                        <i class="bi bi-envelope me-1 text-muted"></i><?= e($barisPengguna['email']) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 btn-action">
                                    <!-- Tombol Edit membuka modal pop-up di halaman yang sama -->
                                    <button type="button"
                                            class="btn btn-action-edit me-1 btn-edit-pengguna"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditPengguna"
                                            data-id="<?= (int) $barisPengguna['id_pengguna'] ?>"
                                            data-nama="<?= e($barisPengguna['nama']) ?>"
                                            data-email="<?= e($barisPengguna['email']) ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-action-delete btn-delete-item"
                                            data-delete-url="<?= e(base_url('pengguna/delete')) ?>"
                                            data-table="pengguna"
                                            data-id="<?= (int) $barisPengguna['id_pengguna'] ?>"
                                            data-label="<?= e($barisPengguna['nama']) ?>">
                                        <i class="bi bi-trash-fill me-1"></i>Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <!-- Baris cadangan ketika filter pencarian tidak menemukan pengguna yang cocok -->
                        <tr id="emptyFilterPengguna" class="d-none">
                            <td colspan="5" class="text-center empty-state">
                                <i class="bi bi-search"></i>
                                <div class="fw-semibold text-secondary">Tidak ada data pengguna yang cocok.</div>
                                <small>Ubah kata kunci pencarian atau tekan tombol Reset.</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer Kartu Tabel: Ringkasan jumlah data di pojok kiri bawah & Pagination di pojok kanan bawah -->
    <div class="card-footer simaset-table-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <div class="text-muted small" id="infoJumlahDataPengguna">
            Menampilkan <strong class="text-dark"><?= $jumlahTampilAwal ?></strong> data dari total <strong class="text-dark"><?= $totalSeluruhPengguna ?></strong> data
        </div>
        <nav aria-label="Navigasi halaman pengguna">
            <ul class="pagination pagination-sm mb-0 simaset-pagination d-none" id="paginationPengguna"></ul>
        </nav>
    </div>
</div>

<!-- Modal Tambah Pengguna Baru -->
<div class="modal fade simaset-modal" id="modalTambahPengguna" tabindex="-1" aria-labelledby="modalTambahPenggunaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim via POST ke handler create pengguna dengan validasi sisi klien -->
            <form method="POST"
                  action="<?= e(base_url('pengguna/create')) ?>"
                  class="simaset-form"
                  data-validate="pengguna"
                  novalidate>
                <input type="hidden" name="redirect_page" value="<?= e($halamanAktif ?? 'pengguna') ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalTambahPenggunaLabel">
                        <span class="simaset-stat-icon bg-success bg-opacity-10 text-success" style="width: 34px; height: 34px; font-size: 0.95rem;">
                            <i class="bi bi-person-plus-fill"></i>
                        </span>
                        <span>Tambah Pengguna Baru</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="create_pengguna_nama" class="form-label fw-semibold small text-dark">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="create_pengguna_nama"
                               name="nama"
                               maxlength="100"
                               placeholder="Contoh: Wawan"
                               value="<?= e($dataPenggunaSebelumnya['nama']) ?>"
                               required>
                        <div class="form-text">Maksimal 100 karakter. Wajib diisi.</div>
                    </div>
                    <div class="mb-0">
                        <label for="create_pengguna_email" class="form-label fw-semibold small text-dark">
                            Alamat Email <span class="text-danger">*</span>
                        </label>
                        <input type="email"
                               class="form-control"
                               id="create_pengguna_email"
                               name="email"
                               maxlength="100"
                               placeholder="Contoh: Wawan@Ipwija.ac.id"
                               value="<?= e($dataPenggunaSebelumnya['email']) ?>"
                               required>
                        <div class="form-text">Harus menggunakan format email yang valid dan unik.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-simaset-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simaset-dark px-4">
                        <i class="bi bi-check2-circle me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Pop-Up Edit Data Pengguna -->
<div class="modal fade simaset-modal" id="modalEditPengguna" tabindex="-1" aria-labelledby="modalEditPenggunaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim via POST ke handler update pengguna dengan validasi sisi klien -->
            <form method="POST"
                  action="<?= e(base_url('pengguna/update')) ?>"
                  class="simaset-form"
                  data-validate="pengguna"
                  novalidate>
                <!-- Menyimpan ID pengguna target secara tersembunyi -->
                <input type="hidden" id="edit_pengguna_id" name="id_pengguna" value="<?= e($dataEditPengguna['id_pengguna']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalEditPenggunaLabel">
                        <span class="simaset-stat-icon bg-warning bg-opacity-10 text-warning" style="width: 34px; height: 34px; font-size: 0.95rem;">
                            <i class="bi bi-pencil-square"></i>
                        </span>
                        <span>Ubah Data Pengguna</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_pengguna_nama" class="form-label fw-semibold small text-dark">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="edit_pengguna_nama"
                               name="nama"
                               maxlength="100"
                               value="<?= e($dataEditPengguna['nama']) ?>"
                               required>
                        <div class="form-text">Maksimal 100 karakter. Wajib diisi.</div>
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
                               value="<?= e($dataEditPengguna['email']) ?>"
                               required>
                        <div class="form-text">Harus menggunakan format email yang valid dan unik.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-simaset-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-simaset-dark px-4">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
