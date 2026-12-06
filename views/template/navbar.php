<?php
/**
 * Template Navigasi Sidebar & Topbar Modern (views/template/navbar.php).
 *
 * Menyediakan kerangka aplikasi (App Shell) dengan sidebar kiri tetap,
 * menu grup yang dapat diperluas, kartu profil di bagian bawah sidebar,
 * serta topbar bersih di sisi kanan.
 */

// Menentukan halaman aktif saat ini untuk menyorot menu yang sesuai
$halamanAktifSaatIni = $halamanAktif ?? 'dashboard';

// Menentukan apakah halaman aktif termasuk dalam grup entitas Manajemen Data (Pengguna/Produk)
$apakahMenuEntitasAktif = in_array($halamanAktifSaatIni, ['pengguna', 'produk'], true);

// Menentukan label breadcrumb singkat pada topbar sesuai halaman yang sedang dibuka
$labelBreadcrumbAktif = match ($halamanAktifSaatIni) {
    'pengguna' => 'Manajemen Pengguna',
    'produk'   => 'Manajemen Produk',
    default    => 'Dashboard',
};
?>
<!-- Overlay gelap untuk menutup sidebar pada tampilan layar kecil (mobile/tablet) -->
<div class="simaset-sidebar-backdrop" id="simasetSidebarBackdrop" aria-hidden="true"></div>

<!-- Pembungkus utama App Shell (Sidebar Kiri + Konten Kanan) -->
<div class="simaset-app-shell">
    <!-- Sidebar Navigasi Kiri -->
    <aside class="simaset-sidebar" id="simasetSidebar" aria-label="Navigasi Utama">
        <!-- Header Merek Aplikasi di bagian atas sidebar -->
        <div class="simaset-sidebar-brand">
            <a href="<?= e(base_url('index.php')) ?>" class="d-flex align-items-center gap-3 text-decoration-none">
                <span class="simaset-brand-logo">S</span>
                <div class="lh-sm">
                    <div class="simaset-brand-title">SIMASET</div>
                    <div class="simaset-brand-subtitle">Manajemen Multi-Tabel</div>
                </div>
            </a>
            <!-- Tombol tutup drawer sidebar khusus tampilan mobile -->
            <button type="button"
                    class="btn btn-sm btn-light d-lg-none rounded-3 border"
                    id="btnTutupSidebar"
                    aria-label="Tutup menu navigasi">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Daftar Menu Navigasi Sidebar -->
        <nav class="simaset-sidebar-nav">
            <!-- Tautan Menu Dashboard -->
            <a href="<?= e(base_url('index.php')) ?>"
               class="simaset-nav-link <?= $halamanAktifSaatIni === 'dashboard' ? 'is-active' : '' ?>">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>

            <!-- Grup Menu Manajemen Data (Pengguna & Produk) dengan sub-menu bergaya modern -->
            <div class="simaset-nav-group">
                <button type="button"
                        class="simaset-nav-link w-100 justify-content-between <?= $apakahMenuEntitasAktif ? 'is-active' : '' ?>"
                        data-bs-toggle="collapse"
                        data-bs-target="#submenuEntitasSimaset"
                        aria-expanded="true"
                        aria-controls="submenuEntitasSimaset">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-left-right"></i>
                        <span>Manajemen Data</span>
                    </span>
                    <i class="bi bi-chevron-up simaset-chevron"></i>
                </button>

                <!-- Sub-menu entitas selalu terbuka secara bawaan agar akses ke Pengguna & Produk cukup 1 klik -->
                <div class="collapse show simaset-submenu" id="submenuEntitasSimaset">
                    <a href="<?= e(base_url('pengguna')) ?>"
                       class="simaset-subnav-link <?= $halamanAktifSaatIni === 'pengguna' ? 'is-active' : '' ?>">
                        <span class="simaset-subnav-dot"></span>
                        <span>Data Pengguna</span>
                    </a>
                    <a href="<?= e(base_url('produk')) ?>"
                       class="simaset-subnav-link <?= $halamanAktifSaatIni === 'produk' ? 'is-active' : '' ?>">
                        <span class="simaset-subnav-dot"></span>
                        <span>Data Produk</span>
                    </a>
                </div>
            </div>
        </nav>
    </aside>

    <!-- Kolom Kanan: Topbar + Area Konten Utama + Footer -->
    <div class="simaset-content-wrapper">
        <!-- Topbar Minimalis di atas area konten -->
        <header class="simaset-topbar">
            <div class="d-flex align-items-center gap-3">
                <!-- Tombol buka sidebar drawer pada perangkat mobile/tablet -->
                <button type="button"
                        class="btn btn-sm btn-light border rounded-3 d-lg-none"
                        id="btnBukaSidebar"
                        aria-label="Buka menu navigasi">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <!-- Indikator halaman aktif saat ini -->
                <div class="d-flex align-items-center gap-2 text-muted small fw-medium">
                    <span class="d-none d-sm-inline">SIMASET</span>
                    <i class="bi bi-chevron-right d-none d-sm-inline" style="font-size: 0.7rem;"></i>
                    <span class="text-dark fw-semibold"><?= e($labelBreadcrumbAktif) ?></span>
                </div>
            </div>
        </header>

        <!-- Pembuka area konten utama halaman -->
        <main class="simaset-main">
            <div class="simaset-container">
