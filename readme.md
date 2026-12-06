# SIMASET — Sistem Manajemen Multi-Tabel Sederhana

**SIMASET** adalah aplikasi web berbasis **PHP Native** dan **MySQLi** untuk mengelola data **Pengguna** dan inventaris **Produk** secara terpadu. Proyek ini dikembangkan sebagai bagian dari Uji Kompetensi (Ujikom) Pemrogram Muda dengan arsitektur *Front Controller*, pemisahan *routing*, *backend handler*, dan *views*, serta antarmuka modern yang responsif.

## Informasi Pelaksanaan

- **Waktu Pelaksanaan**: Minggu, 20 Desember 2026, 08.00 WIB - Selesai 
- **Tempat**: Universitas IPWIJA
- **Pelaksanaan**: Luring (Offline)
- **Persyaratan**: Untuk Syarat Pendamping Skripsi Dan Seminar Proposal

---

## Tangkapan Layar Aplikasi

### 1. Dashboard Utama
Menampilkan ringkasan statistik **Total Pengguna** dan **Total Produk**, dilengkapi penunjuk tanggal Bahasa Indonesia dan jam *real-time* (WIB).

![Dashboard SIMASET](images/Dashboard.png)

### 2. Halaman Manajemen Pengguna
Menyediakan fitur pencarian cepat berdasarkan nama atau alamat email serta aksi tambah, ubah, dan hapus data pengguna.

![Halaman Manajemen Pengguna](images/Halaman%20Pengguna.png)

### 3. Halaman Manajemen Produk
Menyediakan fitur pencarian berdasarkan nama produk, harga, atau ID, filter status stok (`Semua Stok`, `Stok Aman (> 5)`, `Stok Menipis (< 5)`), serta aksi tambah, ubah, dan hapus data produk.

![Halaman Manajemen Produk](images/Halaman%20Produk.png)

---

## Fitur Utama

- **Dashboard Terpadu**: Menghitung otomatis jumlah pengguna terdaftar dan jumlah produk dari database.
- **CRUD Pengguna & Produk**: Operasi Create, Read, Update, dan Delete lengkap menggunakan form modal dan halaman edit.
- **Pencarian & Filter Cepat**: Filter data pengguna secara instan berdasarkan nama/email dan filter produk berdasarkan kata kunci maupun status stok.
- **Validasi Input Terpusat**:
  - Pengguna: `nama` wajib diisi (maks. 100 karakter), `email` wajib valid dan unik di database.
  - Produk: `nama_produk` wajib diisi (maks. 100 karakter), `harga` dan `stok` wajib bilangan bulat lebih dari `0`.
- **Keamanan Aplikasi**:
  - Seluruh query database menggunakan **MySQLi Prepared Statements** untuk mencegah *SQL Injection*.
  - Seluruh output HTML di-escape dengan `htmlspecialchars()` melalui fungsi `e()` untuk mencegah *XSS*.
  - Proteksi akses langsung ke folder `views/` menggunakan konstanta `SIMASET_LOADED` serta perlindungan file `.env` melalui `.htaccess`.
- **Notifikasi & Metrik Performa**:
  - Dialog konfirmasi dan notifikasi flash berbasis **SweetAlert2**.
  - Indikator durasi eksekusi **Query (`ms`)** dan total waktu render **App (`ms`)** di bagian footer setiap halaman.

---

## Teknologi yang Digunakan

- **Backend**: PHP Native, MySQLi, 
- **Database**: MySQL / MariaDB (`crud_ujikom`, engine InnoDB)
- **Frontend**: HTML5, CSS3, JavaScript, [Bootstrap 5.3.3](https://getbootstrap.com/), [Bootstrap Icons 1.11.3](https://icons.getbootstrap.com/), [SweetAlert2](https://sweetalert2.github.io/), Google Fonts (*Plus Jakarta Sans*)
- **Web Server**: Apache (`mod_rewrite` via `.htaccess`, mis. Laragon) atau PHP Built-in Server

---

## Struktur Proyek

```text
ujikom_pemrogram muda/
├── app/
│   └── backend/
│       ├── dashboard.php
│       ├── pengguna/          # Handler CRUD pengguna (index, create, edit, update, delete)
│       └── produk/            # Handler CRUD produk (index, create, edit, update, delete)
├── DB/
│   └── crud_ujikom.sql        # Skema database & tabel (pengguna, produk)
├── diagrams/
│   ├── Activity Diagram Pengguna.jpg
│   ├── Activity Diagram Produk.jpg
│   ├── Class Diagram.jpg
│   ├── DIAGRAM UJIKOM.drawio
│   ├── ERD.jpg
│   ├── Flowchart Pengguna.jpg
│   ├── Flowchart Produk.jpg
│   └── LRS.jpg
├── images/
│   ├── Dashboard.png
│   ├── Halaman Pengguna.png
│   └── Halaman Produk.png
├── Jawaban/
│   ├── PDF/                   # Dokumen final Flowchart/UML, Pengujian, dan ERD/LRS (.pdf)
│   │   ├── DOKUMEN_FLOWCHART_DAN_UML_Stevanus Andika Galih Setiawan_202303110008_RK231.pdf
│   │   ├── DOKUMEN_HASIL_PENGUJIAN_PROGRAM_STEVANUS_ANDIKA_GALIH_SETIAWAN_202303110008_RK231.pdf
│   │   └── DOKUMEN_SPESIFIKASI_ERD_DAN_LRS_Stevanus Andika Galih Setiawan_202303110008_RK231.pdf
│   └── Word/                  # Dokumen final Flowchart/UML, Pengujian, dan ERD/LRS (.docx)
│       ├── DOKUMEN_FLOWCHART_DAN_UML_Stevanus Andika Galih Setiawan_202303110008_RK231.docx
│       ├── DOKUMEN_HASIL_PENGUJIAN_PROGRAM_STEVANUS_ANDIKA_GALIH_SETIAWAN_202303110008_RK231.docx
│       └── DOKUMEN_SPESIFIKASI_ERD_DAN_LRS_Stevanus Andika Galih Setiawan_202303110008_RK231.docx
├── public/
│   ├── .htaccess
│   ├── index.php              # Front controller & route dispatcher
│   ├── css/style.css
│   └── js/app.js
├── Routes/
│   └── web.php                # Pemetaan URL rute aplikasi
├── Soal/
│   ├── Dokumen Kebutuhan Perangkat Lunak.pdf
│   ├── TDP_MUK Pemrogram Muda.pdf
│   └── Template Jawaban/
│       ├── DOKUMEN FLOWCHART DAN UML.docx
│       ├── DOKUMEN HASIL PENGUJIAN PROGRAM.docx
│       └── DOKUMEN SPESIFIKASI ERD DAN LRS .docx
├── views/
│   ├── dashboard.php
│   ├── pengguna/              # Tampilan daftar, tabel, dan edit pengguna
│   ├── produk/                # Tampilan daftar, tabel, dan edit produk
│   └── template/              # Header, sidebar/topbar navbar, dan footer
├── .env                       # Konfigurasi koneksi database (diabaikan Git)
├── .gitignore
├── .htaccess                  # Rewrite rule ke folder public/ & proteksi .env
├── Koneksi.php                # Koneksi MySQLi, loader .env, validasi, & helper view
├── LPS UNIP_Susunan Acara Pelatihan Berbasis SKKNI.pdf
├── readme.md
└── url.txt
```

---

## Dokumentasi & Diagram Proyek

Folder pendukung dokumentasi dan soal uji kompetensi pada proyek ini terorganisasi sebagai berikut:

- **`diagrams/`**: Berisi file sumber `DIAGRAM UJIKOM.drawio` beserta ekspor gambar (`.jpg`) untuk **Flowchart Pengguna**, **Flowchart Produk**, **Activity Diagram Pengguna**, **Activity Diagram Produk**, **Class Diagram**, **ERD**, dan **LRS**.
- **`Jawaban/PDF/` & `Jawaban/Word/`**: Menyimpan dokumen laporan akhir Uji Kompetensi (Flowchart & UML, Hasil Pengujian Program, serta Spesifikasi ERD & LRS) dalam format `.pdf` dan `.docx`.
- **`Soal/` & `Soal/Template Jawaban/`**: Menyimpan berkas soal (`Dokumen Kebutuhan Perangkat Lunak.pdf`, `TDP_MUK Pemrogram Muda.pdf`) serta template jawaban `.docx` resmi.
- **Root Proyek**: Menyertakan jadwal kegiatan pada `LPS UNIP_Susunan Acara Pelatihan Berbasis SKKNI.pdf` dan daftar URL pengujian pada `url.txt`.

---

## Struktur Database

Skema database tersedia pada [DB/crud_ujikom.sql](DB/crud_ujikom.sql) dengan nama database `crud_ujikom`:

1. **`pengguna`**
   - `id_pengguna` (`INT`, `AUTO_INCREMENT`, `PRIMARY KEY`)
   - `nama` (`VARCHAR(100)`, `NOT NULL`)
   - `email` (`VARCHAR(100)`, `NOT NULL`, `UNIQUE KEY uq_pengguna_email`)
2. **`produk`**
   - `id_produk` (`INT`, `AUTO_INCREMENT`, `PRIMARY KEY`)
   - `nama_produk` (`VARCHAR(100)`, `NOT NULL`)
   - `harga` (`BIGINT`, `NOT NULL`)
   - `stok` (`INT`, `NOT NULL`)

---

## Cara Instalasi & Menjalankan

1. **Siapkan Direktori Proyek**  
   Letakkan folder proyek di direktori web server lokal (misalnya `C:\laragon\www\ujikom_pemrogram muda`).

2. **Impor Database**  
   Jalankan MySQL/MariaDB, lalu impor file `DB/crud_ujikom.sql` melalui phpMyAdmin, HeidiSQL, atau terminal MySQL:
   ```sql
   SOURCE DB/crud_ujikom.sql;
   ```

3. **Konfigurasi Environment (`.env`)**  
   Pastikan file `.env` di root proyek sesuai dengan kredensial database lokal Anda:
   ```env
   DB_HOST=localhost
   DB_NAME=crud_ujikom
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan Aplikasi**
   - **Menggunakan Laragon / Apache (`mod_rewrite` aktif)**:  
     Buka browser dan akses:
     ```text
     http://localhost/ujikom_pemrogram%20muda/index.php
     ```
   - **Menggunakan PHP Built-in Server**:  
     Jalankan perintah berikut dari root proyek, lalu buka `http://localhost:8000`:
     ```bash
     php -S localhost:8000 -t public
     ```

---

## Daftar Rute Web

Konfigurasi rute didefinisikan di [Routes/web.php](Routes/web.php):

| Rute URL | Handler | Keterangan |
| :--- | :--- | :--- |
| `/` atau `/index.php` atau `/dashboard` | `app/backend/dashboard.php` | Halaman Dashboard utama |
| `/pengguna` | `app/backend/pengguna/index.php` | Daftar & pencarian data pengguna |
| `/pengguna/create` | `app/backend/pengguna/create.php` | Proses tambah pengguna (`POST`) |
| `/pengguna/edit` | `app/backend/pengguna/edit.php` | Form edit pengguna |
| `/pengguna/update` | `app/backend/pengguna/update.php` | Proses perbarui pengguna (`POST`) |
| `/pengguna/delete` | `app/backend/pengguna/delete.php` | Proses hapus pengguna (`POST`) |
| `/produk` | `app/backend/produk/index.php` | Daftar, pencarian & filter stok produk |
| `/produk/create` | `app/backend/produk/create.php` | Proses tambah produk (`POST`) |
| `/produk/edit` | `app/backend/produk/edit.php` | Form edit produk |
| `/produk/update` | `app/backend/produk/update.php` | Proses perbarui produk (`POST`) |
| `/produk/delete` | `app/backend/produk/delete.php` | Proses hapus produk (`POST`) |
| `/update_pengguna.php`, `/update_produk.php`, `/delete.php` | Handler terkait | Alias kompatibilitas pengujian |

---

Copyright &copy; 2026 by [Stevanus Andika Galih](https://github.com/StevanusAndika/)

Apabila ingin mengubah atau mengembangkan sistem ini, silakan hubungi saya melalui email: `stevanusstudent.com`. Dilarang mengubah atau mengembangkan tanpa izin.
