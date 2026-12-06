<?php
/**
 * Definisi Seluruh Rute Web Aplikasi SIMASET (Routes/web.php).
 *
 * Memetakan path URL web ke skrip handler masing-masing di dalam folder app/backend/.
 * Mendukung clean URL maupun akhiran .php serta alias kompatibilitas pengujian.
 */

// Menentukan lokasi absolut direktori backend sebagai dasar pemetaan seluruh rute
$direktoriBackend = __DIR__ . '/../app/backend';

// Mengembalikan array asosiatif berupa pasangan [pola_url => path_file_handler]
return [
    // Rute halaman Dashboard Utama
    ''                    => $direktoriBackend . '/dashboard.php',
    'index.php'           => $direktoriBackend . '/dashboard.php',
    'dashboard'           => $direktoriBackend . '/dashboard.php',

    // Rute manajemen CRUD entitas Pengguna
    'pengguna'            => $direktoriBackend . '/pengguna/index.php',
    'pengguna/index.php'  => $direktoriBackend . '/pengguna/index.php',
    'pengguna/create'     => $direktoriBackend . '/pengguna/create.php',
    'pengguna/create.php' => $direktoriBackend . '/pengguna/create.php',
    'pengguna/edit'       => $direktoriBackend . '/pengguna/edit.php',
    'pengguna/edit.php'   => $direktoriBackend . '/pengguna/edit.php',
    'pengguna/update'     => $direktoriBackend . '/pengguna/update.php',
    'pengguna/update.php' => $direktoriBackend . '/pengguna/update.php',
    'pengguna/delete'     => $direktoriBackend . '/pengguna/delete.php',
    'pengguna/delete.php' => $direktoriBackend . '/pengguna/delete.php',

    // Rute manajemen CRUD entitas Produk
    'produk'              => $direktoriBackend . '/produk/index.php',
    'produk/index.php'    => $direktoriBackend . '/produk/index.php',
    'produk/create'       => $direktoriBackend . '/produk/create.php',
    'produk/create.php'   => $direktoriBackend . '/produk/create.php',
    'produk/edit'         => $direktoriBackend . '/produk/edit.php',
    'produk/edit.php'     => $direktoriBackend . '/produk/edit.php',
    'produk/update'       => $direktoriBackend . '/produk/update.php',
    'produk/update.php'   => $direktoriBackend . '/produk/update.php',
    'produk/delete'       => $direktoriBackend . '/produk/delete.php',
    'produk/delete.php'   => $direktoriBackend . '/produk/delete.php',

    // Rute alias kompatibilitas untuk pengujian sesuai dokumen SRS Bab 8
    'update_pengguna.php' => $direktoriBackend . '/pengguna/edit.php',
    'update_produk.php'   => $direktoriBackend . '/produk/edit.php',
    'delete.php'          => $direktoriBackend . '/delete.php',
];
?>
