<?php
/**
 * Template Header HTML5 Modern Bergaya Tailwind CSS (views/template/header.php).
 *
 * Mengatur struktur dokumen HTML, memuat font Plus Jakarta Sans agar tipografi
 * bersih dan modern, serta menyertakan Bootstrap 5, Bootstrap Icons, dan stylesheet kustom SIMASET.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Judul halaman dinamis dengan perlindungan escape XSS -->
    <title><?= e($judulHalaman ?? 'SIMASET') ?></title>
    <!-- Memuat font modern Plus Jakarta Sans dari Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Memuat framework CSS Bootstrap 5 sebagai fondasi grid dan komponen modal -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <!-- Memuat pustaka ikon Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">
    <!-- Memuat stylesheet kustom SIMASET bergaya Tailwind CSS beserta versi file agar terhindar dari cache lama -->
    <?php $versiStylesheet = @filemtime(__DIR__ . '/../../public/css/style.css') ?: '1'; ?>
    <link href="<?= e(base_url('css/style.css')) ?>?v=<?= e($versiStylesheet) ?>" rel="stylesheet">
</head>
<body>
