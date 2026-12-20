<?php
/**
 * Koneksi Database MySQLi & Utilitas Clean Code SIMASET (Koneksi.php).
 *
 * Menyediakan koneksi database terpusat serta kumpulan fungsi pembantu
 * untuk sanitasi input, pencegahan XSS, resolusi URL, pengalihan halaman,
 * validasi data Pengguna dan Produk, pengecekan email unik, serta rendering view.
 */

// Menandai waktu mulai eksekusi aplikasi untuk menghitung total waktu proses di footer
if (!defined('SIMASET_WAKTU_MULAI')) {
    define('SIMASET_WAKTU_MULAI', microtime(true));
}

// Menandai bahwa file konfigurasi utama telah dimuat agar view tidak diakses langsung
if (!defined('SIMASET_LOADED')) {
    define('SIMASET_LOADED', true);
}

// Memulai session PHP untuk menyimpan pesan flash dan input lama saat bukan mode CLI
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Mengaktifkan pelaporan error MySQLi sebagai exception agar mudah ditangani blok try-catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Memuat pasangan kunci=nilai dari file .env ke variabel environment PHP ($_ENV dan $_SERVER).
 * Mengabaikan baris kosong, komentar (#), serta mendukung nilai diapit tanda kutip tunggal/ganda.
 *
 * @param string $pathFileEnv Lokasi absolut file .env
 * @return void
 */
function muat_file_env(string $pathFileEnv): void
{
    // Lewati proses apabila file .env tidak ditemukan atau tidak dapat dibaca
    if (!is_file($pathFileEnv) || !is_readable($pathFileEnv)) {
        return;
    }

    // Baca seluruh baris file .env sambil mengabaikan baris kosong
    $daftarBarisEnv = file($pathFileEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($daftarBarisEnv === false) {
        return;
    }

    foreach ($daftarBarisEnv as $barisMentah) {
        $barisBersih = trim($barisMentah);

        // Lewati baris komentar (#) atau baris yang tidak memiliki pemisah '='
        if ($barisBersih === '' || str_starts_with($barisBersih, '#') || !str_contains($barisBersih, '=')) {
            continue;
        }

        // Pisahkan nama variabel dan nilainya hanya pada tanda '=' pertama
        [$namaVariabel, $nilaiVariabel] = explode('=', $barisBersih, 2);
        $namaVariabel  = trim($namaVariabel);
        $nilaiVariabel = trim($nilaiVariabel);

        // Lepaskan tanda kutip pembungkus ('...' atau "...") jika ada
        $panjangNilai = strlen($nilaiVariabel);
        if ($panjangNilai >= 2) {
            $karakterAwal  = $nilaiVariabel[0];
            $karakterAkhir = $nilaiVariabel[$panjangNilai - 1];
            if (($karakterAwal === '"' && $karakterAkhir === '"') || ($karakterAwal === "'" && $karakterAkhir === "'")) {
                $nilaiVariabel = substr($nilaiVariabel, 1, -1);
            }
        }

        // Simpan ke $_ENV, $_SERVER, dan environment proses apabila belum didefinisikan
        if ($namaVariabel !== '' && !array_key_exists($namaVariabel, $_ENV)) {
            $_ENV[$namaVariabel]    = $nilaiVariabel;
            $_SERVER[$namaVariabel] = $nilaiVariabel;
            if (function_exists('putenv')) {
                putenv($namaVariabel . '=' . $nilaiVariabel);
            }
        }
    }
}

/**
 * Mengambil nilai variabel environment berdasarkan kunci dengan nilai cadangan (default).
 *
 * @param string $kunciEnv     Nama variabel pada file .env
 * @param string $nilaiBawaan Nilai default apabila kunci tidak tersedia
 * @return string Nilai konfigurasi yang ditemukan
 */
function ambil_env(string $kunciEnv, string $nilaiBawaan = ''): string
{
    if (array_key_exists($kunciEnv, $_ENV)) {
        return (string) $_ENV[$kunciEnv];
    }
    if (array_key_exists($kunciEnv, $_SERVER)) {
        return (string) $_SERVER[$kunciEnv];
    }
    $nilaiProses = getenv($kunciEnv);
    return $nilaiProses !== false ? (string) $nilaiProses : $nilaiBawaan;
}

// Memuat konfigurasi environment dari file .env di root proyek
muat_file_env(__DIR__ . '/.env');

// Mengambil konfigurasi kredensial database MySQL dari file .env
$databaseHost     = ambil_env('DB_HOST', 'localhost');
$databaseName     = ambil_env('DB_NAME', 'crud_ujikom');
$databaseUsername = ambil_env('DB_USERNAME', 'root');
$databasePassword = ambil_env('DB_PASSWORD', '');

// Membuka koneksi ke database MySQL menggunakan ekstensi MySQLi
$koneksiDatabase = mysqli_connect($databaseHost, $databaseUsername, $databasePassword, $databaseName);

// Mengatur charset koneksi menjadi utf8mb4 agar mendukung karakter Unicode secara penuh
mysqli_set_charset($koneksiDatabase, 'utf8mb4');

/**
 * Membersihkan nilai input dari karakter null-byte dan spasi di awal/akhir teks.
 *
 * @param mixed $nilaiInput Nilai mentah yang diterima dari request pengguna
 * @return string Teks hasil pembersihan
 */
function bersihkan($nilaiInput): string
{
    // Hapus karakter null-byte untuk keamanan lalu pangkas spasi berlebih
    return trim(str_replace("\0", '', (string) $nilaiInput));
}

/**
 * Melakukan escape karakter khusus HTML untuk mencegah serangan XSS saat menampilkan data.
 *
 * @param mixed $teksMentah Nilai yang akan ditampilkan pada halaman HTML
 * @return string Teks yang aman untuk dirender di HTML
 */
function e($teksMentah): string
{
    // Konversi karakter HTML berbahaya menjadi entitas HTML yang aman
    return htmlspecialchars((string) $teksMentah, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghitung URL absolut aplikasi relatif terhadap root folder public/.
 * Mendukung akses baik melalui public/index.php, Apache rewrite, maupun PHP built-in server.
 *
 * @param string $pathTujuan Path relatif tujuan di dalam aplikasi
 * @return string URL absolut yang siap digunakan pada tautan atau header Location
 */
function base_url(string $pathTujuan = ''): string
{
    // Jika dijalankan menggunakan PHP built-in server, cukup kembalikan path berawalan '/'
    if (PHP_SAPI === 'cli-server') {
        $pathBersih = ltrim($pathTujuan, '/');
        return '/' . $pathBersih;
    }

    // Normalisasi path filesystem folder public dan skrip yang sedang dieksekusi
    $direktoriPublicFs = str_replace('\\', '/', realpath(__DIR__ . '/public') ?: (__DIR__ . '/public'));
    $fileSkripFs       = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $namaSkripUrl      = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');

    // Ambil direktori dasar URL dari nama skrip yang sedang dijalankan
    $urlDasarPublic = rtrim(dirname($namaSkripUrl), '/');

    // Sesuaikan URL dasar apabila skrip berada di dalam subfolder public/
    if ($fileSkripFs !== '' && str_starts_with($fileSkripFs, $direktoriPublicFs)) {
        $pathRelatifDalamPublic = substr($fileSkripFs, strlen($direktoriPublicFs));
        if ($pathRelatifDalamPublic !== '' && str_ends_with($namaSkripUrl, $pathRelatifDalamPublic)) {
            $urlDasarPublic = substr($namaSkripUrl, 0, -strlen($pathRelatifDalamPublic));
        }
    }

    // Tangani kasus akses melalui root proyek (.htaccess rewrite ke public/) agar '/public' tidak ganda
    $pathPermintaanUrl = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (str_ends_with($urlDasarPublic, '/public')) {
        $urlInduk = substr($urlDasarPublic, 0, -strlen('/public'));
        if ($pathPermintaanUrl !== $urlDasarPublic && !str_starts_with($pathPermintaanUrl, $urlDasarPublic . '/')) {
            $urlDasarPublic = $urlInduk;
        }
    }

    // Encode setiap segmen URL dasar agar spasi pada nama folder proyek tetap valid di browser
    $urlDasarTerformat = ($urlDasarPublic === '' || $urlDasarPublic === '/')
        ? ''
        : '/' . implode('/', array_map('rawurlencode', explode('/', ltrim($urlDasarPublic, '/'))));

    // Gabungkan URL dasar dengan path tujuan yang diminta
    $pathBersih = ltrim($pathTujuan, '/');
    return $urlDasarTerformat . ($pathBersih !== '' ? '/' . $pathBersih : '/');
}

/**
 * Menyimpan pesan flash notifikasi SweetAlert2 ke session dan mengalihkan halaman (redirect).
 *
 * @param string      $pathTujuan      Rute atau URL tujuan pengalihan
 * @param string|null $ikonNotifikasi  Jenis ikon SweetAlert2 (success, error, warning, info)
 * @param string|null $judulNotifikasi Judul dialog notifikasi
 * @param string|null $pesanNotifikasi Isi pesan notifikasi
 * @return never
 */
function redirect_to(
    string $pathTujuan,
    ?string $ikonNotifikasi = null,
    ?string $judulNotifikasi = null,
    ?string $pesanNotifikasi = null
): never {
    // Simpan data notifikasi ke session hanya jika seluruh parameter pesan disediakan
    if ($ikonNotifikasi !== null && $judulNotifikasi !== null && $pesanNotifikasi !== null) {
        $_SESSION['flash'] = [
            'icon'    => $ikonNotifikasi,
            'title'   => $judulNotifikasi,
            'message' => $pesanNotifikasi,
        ];
    }

    // Kirim header Location menuju URL tujuan dan hentikan eksekusi skrip
    header('Location: ' . base_url($pathTujuan));
    exit;
}

/**
 * Memeriksa dan mengonversi ID mentah menjadi bilangan bulat positif yang valid (> 0).
 *
 * @param mixed $idMentah Nilai ID yang berasal dari parameter GET/POST/REQUEST
 * @return int ID numerik valid (> 0), atau 0 jika format tidak valid
 */
function parse_valid_id($idMentah): int
{
    // Bersihkan input ID terlebih dahulu
    $teksId = bersihkan($idMentah);

    // Pastikan seluruh karakter hanya berupa digit angka positif tanpa tanda atau huruf
    if (preg_match('/^\d+$/', $teksId) !== 1) {
        return 0;
    }

    // Konversi ke integer dan pastikan nilainya lebih besar dari 0
    $idNumerik = (int) $teksId;
    return $idNumerik > 0 ? $idNumerik : 0;
}

/**
 * Memvalidasi input entitas Pengguna secara terpusat (digunakan pada proses tambah & ubah).
 *
 * @param string $namaMentah  Input nama pengguna dari form
 * @param string $emailMentah Input email pengguna dari form
 * @return array{valid: bool, errors: string[], nama: string, email: string} Hasil validasi dan nilai bersih
 */
function validasi_pengguna(string $namaMentah, string $emailMentah): array
{
    // Bersihkan input nama dan email serta siapkan penampung daftar kesalahan
    $namaBersih  = bersihkan($namaMentah);
    $emailBersih = bersihkan($emailMentah);
    $daftarError = [];

    // Validasi kolom nama: wajib diisi dan panjang maksimal 100 karakter
    if ($namaBersih === '') {
        $daftarError[] = 'Nama pengguna wajib diisi.';
    } elseif (mb_strlen($namaBersih, 'UTF-8') > 100) {
        $daftarError[] = 'Nama pengguna maksimal 100 karakter.';
    }

    // Validasi kolom email: wajib diisi, format email valid, dan panjang maksimal 100 karakter
    if ($emailBersih === '') {
        $daftarError[] = 'Email pengguna wajib diisi.';
    } elseif (!filter_var($emailBersih, FILTER_VALIDATE_EMAIL)) {
        $daftarError[] = 'Format email tidak valid (contoh: nama@domain.com).';
    } elseif (mb_strlen($emailBersih, 'UTF-8') > 100) {
        $daftarError[] = 'Email pengguna maksimal 100 karakter.';
    }

    // Kembalikan status validasi, daftar pesan error, dan nilai yang sudah dibersihkan
    return [
        'valid'  => empty($daftarError),
        'errors' => $daftarError,
        'nama'   => $namaBersih,
        'email'  => $emailBersih,
    ];
}

/**
 * Memvalidasi input entitas Produk secara terpusat (nama wajib diisi, harga & stok wajib > 0).
 *
 * @param string $namaProdukMentah Input nama produk dari form
 * @param string $hargaMentah      Input harga produk dari form
 * @param string $stokMentah       Input stok produk dari form
 * @return array{valid: bool, errors: string[], nama_produk: string, harga: string, stok: string} Hasil validasi dan nilai bersih
 */
function validasi_produk(string $namaProdukMentah, string $hargaMentah, string $stokMentah): array
{
    // Bersihkan seluruh input produk dan siapkan penampung daftar kesalahan
    $namaProdukBersih = bersihkan($namaProdukMentah);
    $hargaBersih      = bersihkan($hargaMentah);
    $stokBersih       = bersihkan($stokMentah);
    $daftarError      = [];

    // Validasi nama produk: wajib diisi dan maksimal 100 karakter
    if ($namaProdukBersih === '') {
        $daftarError[] = 'Nama produk wajib diisi.';
    } elseif (mb_strlen($namaProdukBersih, 'UTF-8') > 100) {
        $daftarError[] = 'Nama produk maksimal 100 karakter.';
    }

    // Validasi harga produk: wajib diisi, berupa angka bulat, dan lebih besar dari 0
    if ($hargaBersih === '') {
        $daftarError[] = 'Harga produk wajib diisi.';
    } elseif (preg_match('/^-?\d+$/', $hargaBersih) !== 1) {
        $daftarError[] = 'Harga harus berupa angka bulat.';
    } elseif ((int) $hargaBersih <= 0) {
        $daftarError[] = 'Harga produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0 atau negatif).';
    }

    // Validasi stok produk: wajib diisi, berupa angka bulat, tidak boleh minus, dan lebih besar dari 0
    if ($stokBersih === '') {
        $daftarError[] = 'Stok produk wajib diisi.';
    } elseif (preg_match('/^-?\d+$/', $stokBersih) !== 1) {
        $daftarError[] = 'Stok harus berupa angka bulat.';
    } elseif ((int) $stokBersih < 0) {
        $daftarError[] = 'Tidak boleh input stok dalam minus.';
    } elseif ((int) $stokBersih === 0) {
        $daftarError[] = 'Stok produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0).';
    }

    // Kembalikan status validasi, daftar error, serta data input yang sudah dibersihkan
    return [
        'valid'       => empty($daftarError),
        'errors'      => $daftarError,
        'nama_produk' => $namaProdukBersih,
        'harga'       => $hargaBersih,
        'stok'        => $stokBersih,
    ];
}

/**
 * Memeriksa apakah alamat email sudah terdaftar pada tabel pengguna menggunakan Prepared Statement.
 *
 * @param mysqli $koneksiDatabase        Objek koneksi database MySQLi
 * @param string $alamatEmail            Alamat email yang akan diperiksa keunikannya
 * @param int    $idPenggunaDikecualikan ID pengguna yang dikecualikan saat proses update (> 0)
 * @return bool True jika email sudah digunakan oleh pengguna lain, false jika belum
 */
function email_sudah_terdaftar(mysqli $koneksiDatabase, string $alamatEmail, int $idPenggunaDikecualikan = 0): bool
{
    // Jika sedang memperbarui data pengguna, kecualikan ID pengguna itu sendiri dari pengecekan
    if ($idPenggunaDikecualikan > 0) {
        $pernyataanCekEmail = $koneksiDatabase->prepare(
            'SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna <> ? LIMIT 1'
        );
        $pernyataanCekEmail->bind_param('si', $alamatEmail, $idPenggunaDikecualikan);
    } else {
        // Saat menambah pengguna baru, periksa ke seluruh baris pada tabel pengguna
        $pernyataanCekEmail = $koneksiDatabase->prepare(
            'SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1'
        );
        $pernyataanCekEmail->bind_param('s', $alamatEmail);
    }

    // Jalankan query dan periksa apakah ada minimal satu baris yang cocok
    $pernyataanCekEmail->execute();
    $apakahEmailTerdaftar = $pernyataanCekEmail->get_result()->num_rows > 0;
    $pernyataanCekEmail->close();

    return $apakahEmailTerdaftar;
}

/**
 * Merender halaman view lengkap beserta template header, navbar, konten utama, dan footer.
 *
 * @param string               $pathRelatifView Path file view relatif terhadap folder views/
 * @param array<string, mixed> $dataUntukView   Data variabel yang dikirimkan ke template view
 * @return void
 */
function render_view(string $pathRelatifView, array $dataUntukView = []): void
{
    // Ambil data flash notifikasi, input sebelumnya, dan modal yang perlu dibuka ulang dari session
    $pesanFlash      = $_SESSION['flash'] ?? null;
    $inputSebelumnya = $_SESSION['old_input'] ?? [];
    $idModalTerbuka  = $_SESSION['open_modal'] ?? null;

    // Hapus data sementara dari session setelah dibaca agar tidak muncul berulang kali saat refresh
    unset($_SESSION['flash'], $_SESSION['old_input'], $_SESSION['open_modal']);

    // Ekstrak array data menjadi variabel lokal view tanpa menimpa variabel yang sudah ada
    extract($dataUntukView, EXTR_SKIP);

    // Muat template secara berurutan: header, navbar, konten view utama, dan footer
    require __DIR__ . '/views/template/header.php';
    require __DIR__ . '/views/template/navbar.php';
    require __DIR__ . '/views/' . ltrim($pathRelatifView, '/');
    require __DIR__ . '/views/template/footer.php';
}

// Memuat kelas-kelas Model OOP untuk entitas CRUD (BaseModel, Produk, Pengguna)
require_once __DIR__ . '/app/models/BaseModel.php';
require_once __DIR__ . '/app/models/Produk.php';
require_once __DIR__ . '/app/models/Pengguna.php';
?>
