<?php
/**
 * Kerangka Pembantu Pengujian Unit Aplikasi SIMASET (test/TestHelper.php).
 *
 * Menyediakan fungsi pemuatan konfigurasi aplikasi (Koneksi.php), kumpulan
 * fungsi asersi (assertion) untuk memverifikasi hasil pengujian, serta pelapor
 * ringkasan eksekusi unit test dalam Bahasa Indonesia tanpa bergantung pada
 * paket pihak ketiga.
 */

declare(strict_types=1);

/**
 * Pengecualian khusus yang dilemparkan ketika suatu asersi unit test gagal terpenuhi.
 */
class KegagalanPengujian extends RuntimeException
{
}

/**
 * Pengecualian khusus yang dilemparkan ketika suatu pengujian harus dilewati
 * (misalnya pengujian integrasi database saat layanan MySQL sedang tidak aktif).
 */
class PengujianDilewati extends RuntimeException
{
}

/**
 * Kelas utilitas utama untuk inisialisasi aplikasi, asersi nilai, dan eksekusi suite pengujian.
 */
class TestHelper
{
    /** @var mysqli|null Menyimpan instance koneksi database aktif setelah proses bootstrap */
    private static ?mysqli $koneksiAktif = null;

    /** @var bool Penanda apakah file Koneksi.php sudah pernah dimuat pada proses saat ini */
    private static bool $sudahDimuat = false;

    /**
     * Memuat seluruh fungsi utilitas dari Koneksi.php dan menginisialisasi koneksi database jika tersedia.
     *
     * Apabila server database MySQL sedang tidak aktif atau tidak dapat dijangkau, fungsi tetap
     * memuat definisi fungsi dari Koneksi.php (validasi, sanitasi, escaping, parsing ID, env)
     * agar pengujian unit murni tetap dapat berjalan tanpa hambatan.
     *
     * @return mysqli|null Objek koneksi MySQLi apabila database terhubung, atau null jika tidak tersedia
     */
    public static function muatAplikasi(): ?mysqli
    {
        if (self::$sudahDimuat) {
            return self::$koneksiAktif;
        }

        $pathRootProyek = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
        $pathFileKoneksi = $pathRootProyek . DIRECTORY_SEPARATOR . 'Koneksi.php';

        // Periksa keterjangkauan server database secara cepat (batas waktu 1 detik) sebelum memuat Koneksi.php
        if (self::apakahDatabaseSiap($pathRootProyek)) {
            try {
                require_once $pathFileKoneksi;
                if (isset($koneksiDatabase) && $koneksiDatabase instanceof mysqli) {
                    self::$koneksiAktif = $koneksiDatabase;
                }
                self::$sudahDimuat = true;
                return self::$koneksiAktif;
            } catch (Throwable $kesalahan) {
                // Jika koneksi gagal di tengah pemuatan, lanjutkan ke mode pemuatan fungsi tanpa koneksi DB
            }
        }

        // Mode cadangan: muat fungsi-fungsi murni dari Koneksi.php tanpa mengeksekusi mysqli_connect()
        self::muatFungsiKoneksiTanpaDatabase($pathRootProyek, $pathFileKoneksi);
        self::$koneksiAktif = null;
        self::$sudahDimuat = true;

        return null;
    }

    /**
     * Memeriksa secara cepat apakah server MySQL pada konfigurasi .env dapat dihubungi.
     *
     * @param string $pathRootProyek Path absolut direktori root proyek
     * @return bool True jika koneksi MySQL berhasil dibuat dalam 1 detik, false jika tidak
     */
    private static function apakahDatabaseSiap(string $pathRootProyek): bool
    {
        $konfigEnv = self::bacaKonfigEnvSementara($pathRootProyek . DIRECTORY_SEPARATOR . '.env');
        $host      = $konfigEnv['DB_HOST'] ?? 'localhost';
        $database  = $konfigEnv['DB_NAME'] ?? 'crud_ujikom';
        $username  = $konfigEnv['DB_USERNAME'] ?? 'root';
        $password  = $konfigEnv['DB_PASSWORD'] ?? '';

        $modeLaporanSebelumnya = mysqli_report(MYSQLI_REPORT_OFF);
        try {
            $koneksiCek = mysqli_init();
            if ($koneksiCek === false) {
                return false;
            }

            // Batasi waktu tunggu koneksi maksimal 1 detik agar suite test tidak menunggu terlalu lama
            mysqli_options($koneksiCek, MYSQLI_OPT_CONNECT_TIMEOUT, 1);
            $berhasil = @mysqli_real_connect($koneksiCek, $host, $username, $password, $database);

            if ($berhasil) {
                mysqli_close($koneksiCek);
                return true;
            }

            return false;
        } finally {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        }
    }

    /**
     * Membaca pasangan kunci=nilai dari file .env secara ringan untuk pengecekan koneksi awal.
     *
     * @param string $pathFileEnv Lokasi absolut file .env
     * @return array<string, string> Daftar konfigurasi yang terbaca
     */
    private static function bacaKonfigEnvSementara(string $pathFileEnv): array
    {
        if (!is_file($pathFileEnv)) {
            return [];
        }

        $barisList = file($pathFileEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($barisList === false) {
            return [];
        }

        $hasil = [];
        foreach ($barisList as $baris) {
            $barisBersih = trim($baris);
            if ($barisBersih === '' || str_starts_with($barisBersih, '#') || !str_contains($barisBersih, '=')) {
                continue;
            }
            [$kunci, $nilai] = explode('=', $barisBersih, 2);
            $hasil[trim($kunci)] = trim($nilai, " \t\n\r\0\x0B\"'");
        }

        return $hasil;
    }

    /**
     * Memuat seluruh fungsi yang didefinisikan pada Koneksi.php ketika server MySQL tidak tersedia.
     *
     * @param string $pathRootProyek  Path absolut direktori root proyek
     * @param string $pathFileKoneksi Path absolut file Koneksi.php
     * @return void
     */
    private static function muatFungsiKoneksiTanpaDatabase(string $pathRootProyek, string $pathFileKoneksi): void
    {
        if (function_exists('validasi_pengguna') && function_exists('validasi_produk')) {
            return;
        }

        $isiKoneksi = file_get_contents($pathFileKoneksi);
        if ($isiKoneksi === false) {
            throw new RuntimeException('Gagal membaca file Koneksi.php.');
        }

        // Ganti panggilan koneksi langsung agar file dapat dimuat tanpa server MySQL aktif
        $isiKoneksi = str_replace(
            '__DIR__',
            var_export($pathRootProyek, true),
            $isiKoneksi
        );
        $isiKoneksi = preg_replace(
            '/^\$koneksiDatabase\s*=\s*mysqli_connect\([^\n]+\);\s*$/m',
            '$koneksiDatabase = null;',
            $isiKoneksi
        ) ?? $isiKoneksi;
        $isiKoneksi = preg_replace(
            '/^mysqli_set_charset\(\$koneksiDatabase[^\n]+\);\s*$/m',
            '// mysqli_set_charset dilewati pada mode pengujian tanpa database',
            $isiKoneksi
        ) ?? $isiKoneksi;

        $fileSementara = tempnam(sys_get_temp_dir(), 'simaset_koneksi_test_');
        if ($fileSementara === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk pemuatan Koneksi.php.');
        }

        try {
            file_put_contents($fileSementara, $isiKoneksi);
            require_once $fileSementara;
        } finally {
            @unlink($fileSementara);
        }
    }

    /**
     * Memastikan koneksi database tersedia sebelum menjalankan pengujian integrasi database.
     *
     * @param mysqli|null $koneksiDatabase Instance koneksi MySQLi hasil muatAplikasi()
     * @return mysqli Instance koneksi MySQLi yang siap dipakai
     * @throws PengujianDilewati Apabila koneksi database tidak tersedia
     */
    public static function wajibDatabase(?mysqli $koneksiDatabase): mysqli
    {
        if (!$koneksiDatabase instanceof mysqli) {
            throw new PengujianDilewati('Koneksi database MySQL tidak tersedia pada lingkungan saat ini.');
        }

        return $koneksiDatabase;
    }

    /**
     * Memeriksa bahwa dua nilai sama persis secara nilai dan tipe data (strict equality ===).
     *
     * @param mixed  $nilaiDiharapkan Nilai ekspektasi yang benar
     * @param mixed  $nilaiAktual     Nilai aktual hasil eksekusi program
     * @param string $pesan           Pesan penjelasan apabila asersi gagal
     * @return void
     * @throws KegagalanPengujian Jika nilai aktual tidak identik dengan nilai yang diharapkan
     */
    public static function assertSama($nilaiDiharapkan, $nilaiAktual, string $pesan = ''): void
    {
        if ($nilaiDiharapkan !== $nilaiAktual) {
            $awalan = $pesan !== '' ? $pesan . ' — ' : '';
            throw new KegagalanPengujian(
                $awalan . 'Diharapkan ' . var_export($nilaiDiharapkan, true)
                . ', tetapi diperoleh ' . var_export($nilaiAktual, true) . '.'
            );
        }
    }

    /**
     * Memeriksa bahwa kondisi bernilai boolean true.
     *
     * @param bool   $kondisi Nilai boolean hasil evaluasi
     * @param string $pesan   Pesan penjelasan apabila kondisi bernilai false
     * @return void
     * @throws KegagalanPengujian Jika kondisi tidak bernilai true
     */
    public static function assertBenar(bool $kondisi, string $pesan = ''): void
    {
        if ($kondisi !== true) {
            throw new KegagalanPengujian($pesan !== '' ? $pesan : 'Kondisi diharapkan bernilai true, tetapi bernilai false.');
        }
    }

    /**
     * Memeriksa bahwa kondisi bernilai boolean false.
     *
     * @param bool   $kondisi Nilai boolean hasil evaluasi
     * @param string $pesan   Pesan penjelasan apabila kondisi bernilai true
     * @return void
     * @throws KegagalanPengujian Jika kondisi tidak bernilai false
     */
    public static function assertSalah(bool $kondisi, string $pesan = ''): void
    {
        if ($kondisi !== false) {
            throw new KegagalanPengujian($pesan !== '' ? $pesan : 'Kondisi diharapkan bernilai false, tetapi bernilai true.');
        }
    }

    /**
     * Memeriksa bahwa sebuah teks mengandung potongan string tertentu.
     *
     * @param string $potonganTeks Substring yang diharapkan muncul
     * @param string $teksUtuh     String lengkap hasil eksekusi program
     * @param string $pesan        Pesan penjelasan apabila potongan teks tidak ditemukan
     * @return void
     * @throws KegagalanPengujian Jika potongan teks tidak ditemukan dalam teks utuh
     */
    public static function assertMengandungTeks(string $potonganTeks, string $teksUtuh, string $pesan = ''): void
    {
        if (!str_contains($teksUtuh, $potonganTeks)) {
            $awalan = $pesan !== '' ? $pesan . ' — ' : '';
            throw new KegagalanPengujian(
                $awalan . 'Teks "' . $teksUtuh . '" tidak mengandung "' . $potonganTeks . '".'
            );
        }
    }

    /**
     * Memeriksa bahwa sebuah teks tidak mengandung potongan string tertentu.
     *
     * @param string $potonganTeks Substring yang seharusnya tidak muncul
     * @param string $teksUtuh     String lengkap hasil eksekusi program
     * @param string $pesan        Pesan penjelasan apabila potongan teks justru ditemukan
     * @return void
     * @throws KegagalanPengujian Jika potongan teks ditemukan dalam teks utuh
     */
    public static function assertTidakMengandungTeks(string $potonganTeks, string $teksUtuh, string $pesan = ''): void
    {
        if (str_contains($teksUtuh, $potonganTeks)) {
            $awalan = $pesan !== '' ? $pesan . ' — ' : '';
            throw new KegagalanPengujian(
                $awalan . 'Teks "' . $teksUtuh . '" seharusnya tidak mengandung "' . $potonganTeks . '".'
            );
        }
    }

    /**
     * Memeriksa jumlah elemen di dalam sebuah array.
     *
     * @param int          $jumlahDiharapkan Jumlah elemen yang diharapkan
     * @param array<mixed> $daftarData       Array yang diperiksa jumlah elemennya
     * @param string       $pesan            Pesan penjelasan apabila jumlah tidak sesuai
     * @return void
     * @throws KegagalanPengujian Jika jumlah elemen array tidak cocok
     */
    public static function assertJumlah(int $jumlahDiharapkan, array $daftarData, string $pesan = ''): void
    {
        $jumlahAktual = count($daftarData);
        if ($jumlahDiharapkan !== $jumlahAktual) {
            $awalan = $pesan !== '' ? $pesan . ' — ' : '';
            throw new KegagalanPengujian(
                $awalan . "Diharapkan berjumlah {$jumlahDiharapkan} elemen, tetapi diperoleh {$jumlahAktual} elemen."
            );
        }
    }

    /**
     * Memeriksa bahwa sebuah kunci tersedia di dalam array asosiatif.
     *
     * @param string|int   $kunci      Nama kunci yang diperiksa
     * @param array<mixed> $daftarData Array asosiatif target
     * @param string       $pesan      Pesan penjelasan apabila kunci tidak ditemukan
     * @return void
     * @throws KegagalanPengujian Jika kunci tidak ditemukan di dalam array
     */
    public static function assertPunyaKunci($kunci, array $daftarData, string $pesan = ''): void
    {
        if (!array_key_exists($kunci, $daftarData)) {
            $awalan = $pesan !== '' ? $pesan . ' — ' : '';
            throw new KegagalanPengujian($awalan . "Kunci '{$kunci}' tidak ditemukan pada array.");
        }
    }

    /**
     * Menjalankan seluruh metode pengujian di dalam objek suite test dan mencetak hasilnya.
     *
     * Metode yang dijalankan adalah seluruh metode publik pada objek test yang namanya
     * diawali dengan kata "test".
     *
     * @param object $objekSuiteTest Instance kelas pengujian (mis. UserTest atau ProdukTest)
     * @return int Kode keluar (0 jika seluruh pengujian lulus/dilewati, 1 jika ada yang gagal)
     */
    public static function jalankanSuite(object $objekSuiteTest): int
    {
        $namaKelas = get_class($objekSuiteTest);
        $daftarMetode = get_class_methods($objekSuiteTest);
        $metodePengujian = array_values(array_filter(
            $daftarMetode,
            static fn (string $namaMetode): bool => str_starts_with($namaMetode, 'test')
        ));

        $jumlahLulus    = 0;
        $jumlahGagal    = 0;
        $jumlahDilewati = 0;

        echo "====================================================================\n";
        echo "MENJALANKAN UNIT TEST: {$namaKelas}\n";
        echo "====================================================================\n";

        foreach ($metodePengujian as $namaMetode) {
            try {
                $objekSuiteTest->{$namaMetode}();
                $jumlahLulus++;
                echo " [LULUS]  {$namaMetode}\n";
            } catch (PengujianDilewati $alasanLewat) {
                $jumlahDilewati++;
                echo " [LEWAT]  {$namaMetode} -> {$alasanLewat->getMessage()}\n";
            } catch (Throwable $kegagalan) {
                $jumlahGagal++;
                echo " [GAGAL]  {$namaMetode}\n";
                echo "          Alasan: {$kegagalan->getMessage()}\n";
            }
        }

        $total = count($metodePengujian);
        echo "--------------------------------------------------------------------\n";
        echo "Ringkasan {$namaKelas}: Total={$total}, Lulus={$jumlahLulus}, Gagal={$jumlahGagal}, Dilewati={$jumlahDilewati}\n";
        echo "====================================================================\n\n";

        return $jumlahGagal > 0 ? 1 : 0;
    }
}
