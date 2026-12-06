<?php
/**
 * Tabel Data Produk & Modal Tambah/Edit Produk (views/produk/table.php).
 *
 * Menampilkan daftar inventaris produk dalam kartu tabel bergaya modern dengan
 * indikator badge stok, informasi jumlah data tampil di pojok kiri bawah,
 * pagination otomatis apabila data melebihi 5 baris, serta modal pop-up tambah dan edit produk.
 */

// Mengambil input sebelumnya dari session apabila proses tambah atau edit produk perlu memulihkan nilai form
$dataProdukSebelumnya = $inputSebelumnya['produk'] ?? ['nama_produk' => '', 'harga' => '', 'stok' => ''];
$dataEditProduk       = $inputSebelumnya['edit_produk'] ?? ['id_produk' => '', 'nama_produk' => '', 'harga' => '', 'stok' => ''];

// Menghitung total seluruh data produk untuk ringkasan pojok kiri bawah tabel
$totalSeluruhProduk = count($daftarProduk);
$jumlahTampilAwal   = min(5, $totalSeluruhProduk);
?>
<!-- Kartu Data Produk -->
<div class="card simaset-card">
    <div class="card-header d-flex justify-content-between align-items-center card-header-stack">
        <div class="d-flex align-items-center gap-3">
            <span class="simaset-stat-icon bg-primary bg-opacity-10 text-primary" style="width: 38px; height: 38px; font-size: 1rem;">
                <i class="bi bi-box-seam-fill"></i>
            </span>
            <div>
                <h2 class="h6 mb-0 fw-bold text-dark">Data Produk</h2>
                <small class="text-muted">Total <?= $totalSeluruhProduk ?> produk tersimpan</small>
            </div>
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0" id="tabelProduk">
                <thead>
                    <tr>
                        <th class="ps-4" style="width: 60px;">No</th>
                        <th style="width: 90px;">ID</th>
                        <th>Nama Produk</th>
                        <th>Harga</th>
                        <th style="width: 120px;">Stok</th>
                        <th class="text-end pe-4" style="width: 190px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Tampilkan pesan kondisi kosong apabila belum ada data produk di database
                    if (empty($daftarProduk)):
                    ?>
                        <tr>
                            <td colspan="6" class="text-center empty-state">
                                <i class="bi bi-box2"></i>
                                <div class="fw-semibold text-secondary">Tidak ada data produk ditemukan.</div>
                                <small>Klik tombol &ldquo;Tambah Produk&rdquo; untuk menambahkan data baru.</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php
                        // Iterasi seluruh baris data produk; baris ke-6 dst disembunyikan awal untuk pagination
                        foreach ($daftarProduk as $indeksBaris => $barisProduk):
                            $nilaiStokProduk     = (int) $barisProduk['stok'];
                            $teksPencarianProduk = mb_strtolower(
                                $barisProduk['id_produk'] . ' ' . $barisProduk['nama_produk'] . ' ' . $barisProduk['harga'],
                                'UTF-8'
                            );

                            // Tentukan kelas warna pill stok berdasarkan ketersediaan unit
                            if ($nilaiStokProduk <= 0) {
                                $kelasBadgeStok = 'simaset-stock-empty';
                            } elseif ($nilaiStokProduk < 5) {
                                $kelasBadgeStok = 'simaset-stock-low';
                            } else {
                                $kelasBadgeStok = 'simaset-stock-ok';
                            }
                        ?>
                            <tr class="simaset-row-produk <?= $indeksBaris >= 5 ? 'd-none' : '' ?>"
                                data-search="<?= e($teksPencarianProduk) ?>"
                                data-stok="<?= $nilaiStokProduk ?>">
                                <td class="ps-4 text-muted"><?= $indeksBaris + 1 ?></td>
                                <td>
                                    <span class="simaset-id-pill">#<?= (int) $barisProduk['id_produk'] ?></span>
                                </td>
                                <td class="fw-semibold text-dark"><?= e($barisProduk['nama_produk']) ?></td>
                                <td class="fw-semibold text-dark">
                                    Rp <?= number_format((int) $barisProduk['harga'], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <span class="simaset-stock-pill <?= $kelasBadgeStok ?>">
                                        <?= $nilaiStokProduk ?> unit
                                    </span>
                                </td>
                                <td class="text-end pe-4 btn-action">
                                    <!-- Tombol Edit membuka modal pop-up di halaman yang sama -->
                                    <button type="button"
                                            class="btn btn-action-edit me-1 btn-edit-produk"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditProduk"
                                            data-id="<?= (int) $barisProduk['id_produk'] ?>"
                                            data-nama="<?= e($barisProduk['nama_produk']) ?>"
                                            data-harga="<?= (int) $barisProduk['harga'] ?>"
                                            data-stok="<?= (int) $barisProduk['stok'] ?>">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-action-delete btn-delete-item"
                                            data-delete-url="<?= e(base_url('produk/delete')) ?>"
                                            data-table="produk"
                                            data-id="<?= (int) $barisProduk['id_produk'] ?>"
                                            data-label="<?= e($barisProduk['nama_produk']) ?>">
                                        <i class="bi bi-trash-fill me-1"></i>Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <!-- Baris cadangan ketika filter pencarian atau stok tidak menemukan produk yang cocok -->
                        <tr id="emptyFilterProduk" class="d-none">
                            <td colspan="6" class="text-center empty-state">
                                <i class="bi bi-search"></i>
                                <div class="fw-semibold text-secondary">Tidak ada data produk yang cocok.</div>
                                <small>Ubah kata kunci pencarian atau pilih filter stok lain.</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer Kartu Tabel: Ringkasan jumlah data di pojok kiri bawah & Pagination di pojok kanan bawah -->
    <div class="card-footer simaset-table-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <div class="text-muted small" id="infoJumlahDataProduk">
            Menampilkan <strong class="text-dark"><?= $jumlahTampilAwal ?></strong> data dari total <strong class="text-dark"><?= $totalSeluruhProduk ?></strong> data
        </div>
        <nav aria-label="Navigasi halaman produk">
            <ul class="pagination pagination-sm mb-0 simaset-pagination d-none" id="paginationProduk"></ul>
        </nav>
    </div>
</div>

<!-- Modal Tambah Produk Baru -->
<div class="modal fade simaset-modal" id="modalTambahProduk" tabindex="-1" aria-labelledby="modalTambahProdukLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim via POST ke handler create produk dengan validasi sisi klien -->
            <form method="POST"
                  action="<?= e(base_url('produk/create')) ?>"
                  class="simaset-form"
                  data-validate="produk"
                  novalidate>
                <input type="hidden" name="redirect_page" value="<?= e($halamanAktif ?? 'produk') ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalTambahProdukLabel">
                        <span class="simaset-stat-icon bg-primary bg-opacity-10 text-primary" style="width: 34px; height: 34px; font-size: 0.95rem;">
                            <i class="bi bi-box-seam-fill"></i>
                        </span>
                        <span>Tambah Produk Baru</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="create_produk_nama" class="form-label fw-semibold small text-dark">
                            Nama Produk <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="create_produk_nama"
                               name="nama_produk"
                               maxlength="100"
                               placeholder="Contoh: Macbook Pro 1 Tb"
                               value="<?= e($dataProdukSebelumnya['nama_produk']) ?>"
                               required>
                        <div class="form-text">Maksimal 100 karakter. Wajib diisi.</div>
                    </div>
                    <div class="mb-3">
                        <label for="create_produk_harga" class="form-label fw-semibold small text-dark">
                            Harga (Rp) <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               inputmode="numeric"
                               class="form-control"
                               id="create_produk_harga"
                               name="harga"
                               placeholder="Contoh: 10000000"
                               value="<?= e($dataProdukSebelumnya['harga']) ?>"
                               required>
                        <div class="form-text">Wajib diisi dengan angka bulat lebih dari 0 (&gt; 0).</div>
                    </div>
                    <div class="mb-0">
                        <label for="create_produk_stok" class="form-label fw-semibold small text-dark">
                            Stok <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               inputmode="numeric"
                               class="form-control"
                               id="create_produk_stok"
                               name="stok"
                               placeholder="Contoh: 5"
                               value="<?= e($dataProdukSebelumnya['stok']) ?>"
                               required>
                        <div class="form-text">Wajib diisi dengan angka bulat lebih dari 0 (&gt; 0).</div>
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

<!-- Modal Pop-Up Edit Data Produk -->
<div class="modal fade simaset-modal" id="modalEditProduk" tabindex="-1" aria-labelledby="modalEditProdukLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <!-- Form dikirim via POST ke handler update produk dengan validasi sisi klien -->
            <form method="POST"
                  action="<?= e(base_url('produk/update')) ?>"
                  class="simaset-form"
                  data-validate="produk"
                  novalidate>
                <!-- Menyimpan ID produk target secara tersembunyi -->
                <input type="hidden" id="edit_produk_id" name="id_produk" value="<?= e($dataEditProduk['id_produk']) ?>">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalEditProdukLabel">
                        <span class="simaset-stat-icon bg-warning bg-opacity-10 text-warning" style="width: 34px; height: 34px; font-size: 0.95rem;">
                            <i class="bi bi-pencil-square"></i>
                        </span>
                        <span>Ubah Data Produk</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="edit_produk_nama" class="form-label fw-semibold small text-dark">
                            Nama Produk <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="edit_produk_nama"
                               name="nama_produk"
                               maxlength="100"
                               value="<?= e($dataEditProduk['nama_produk']) ?>"
                               required>
                        <div class="form-text">Maksimal 100 karakter. Wajib diisi.</div>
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
                               value="<?= e($dataEditProduk['harga']) ?>"
                               required>
                        <div class="form-text">Wajib diisi dengan angka bulat lebih dari 0 (&gt; 0).</div>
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
                               value="<?= e($dataEditProduk['stok']) ?>"
                               required>
                        <div class="form-text">Wajib diisi dengan angka bulat lebih dari 0 (&gt; 0).</div>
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
