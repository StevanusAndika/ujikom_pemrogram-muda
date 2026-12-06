-- ============================================================================
-- Struktur Database Kosong SIMASET (Sistem Manajemen Multi-Tabel Sederhana)
-- Database : crud_ujikom
-- Engine   : InnoDB | Charset : utf8mb3 | Collation : utf8mb3_general_ci
-- Catatan  : Hanya berisi definisi struktur database & tabel (tanpa data awal)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- Membuat database crud_ujikom apabila belum tersedia
CREATE DATABASE IF NOT EXISTS `crud_ujikom`
    DEFAULT CHARACTER SET utf8mb3
    COLLATE utf8mb3_general_ci;

-- Menggunakan database crud_ujikom sebagai database aktif
USE `crud_ujikom`;

-- ============================================================================
-- Struktur Tabel `pengguna`
-- Menyimpan data akun pengguna (id_pengguna, nama, email unik)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `pengguna` (
    `id_pengguna` INT NOT NULL AUTO_INCREMENT,
    `nama`        VARCHAR(100) NOT NULL,
    `email`       VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id_pengguna`),
    UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- ============================================================================
-- Struktur Tabel `produk`
-- Menyimpan data inventaris produk (id_produk, nama_produk, harga, stok)
-- ============================================================================
CREATE TABLE IF NOT EXISTS `produk` (
    `id_produk`   INT NOT NULL AUTO_INCREMENT,
    `nama_produk` VARCHAR(100) NOT NULL,
    `harga`       BIGINT NOT NULL,
    `stok`        INT NOT NULL,
    PRIMARY KEY (`id_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
