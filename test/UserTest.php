<?php
/**
 * Unit Test Modul Pengguna & Utilitas Inti SIMASET (test/UserTest.php).
 *
 * Program pengujian ini memverifikasi kebenaran fungsi-fungsi yang berhubungan dengan
 * entitas Pengguna dan utilitas aplikasi pada Koneksi.php serta pemetaan rute pada
 * Routes/web.php, meliputi:
 * 1. Validasi input nama dan email pengguna (validasi_pengguna).
 * 2. Pembersihan input (bersihkan), pencegahan XSS (e), dan validasi ID (parse_valid_id).
 * 3. Pemuatan variabel konfigurasi .env (muat_file_env dan ambil_env).
 * 4. Kelengkapan rute web untuk modul pengguna.
 * 5. Pengujian integrasi database untuk pengecekan email unik dan CRUD tabel pengguna.
 *
 * Cara menjalankan melalui terminal:
 * php test/UserTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/TestHelper.php';

/**
 * Kumpulan unit test untuk menguji logika bisnis dan integrasi modul Pengguna.
 */
class UserTest
{
    /** @var mysqli|null Koneksi database aktif untuk pengujian integrasi (null jika MySQL offline) */
    private ?mysqli $koneksiDatabase;

    /**
     * Menginisialisasi lingkungan pengujian dan memuat utilitas aplikasi dari Koneksi.php.
     *
     * @param mysqli|null $koneksiDatabase Instance koneksi MySQLi hasil bootstrap TestHelper
     */
    public function __construct(?mysqli $koneksiDatabase)
    {
        $this->koneksiDatabase = $koneksiDatabase;
    }

    /**
     * Menguji bahwa validasi_pengguna menerima nama dan email yang valid serta membersihkan spasi dan null-byte.
     *
     * @return void
     */
    public function testValidasiPenggunaBerhasil(): void
    {
        $hasil = validasi_pengguna("  Stevanus Andika\0  ", '  stevanus@example.com  ');

        TestHelper::assertBenar($hasil['valid'], 'Input pengguna valid seharusnya lolos validasi.');
        TestHelper::assertJumlah(0, $hasil['errors'], 'Tidak boleh ada pesan error pada input yang valid.');
        TestHelper::assertSama('Stevanus Andika', $hasil['nama'], 'Nama harus dibersihkan dari spasi tepi dan null-byte.');
        TestHelper::assertSama('stevanus@example.com', $hasil['email'], 'Email harus dibersihkan dari spasi tepi.');
    }

    /**
     * Menguji bahwa nama pengguna yang kosong atau hanya berisi spasi ditolak oleh validasi_pengguna.
     *
     * @return void
     */
    public function testValidasiPenggunaNamaKosong(): void
    {
        $hasilKosong = validasi_pengguna('', 'budi@example.com');
        TestHelper::assertSalah($hasilKosong['valid'], 'Nama kosong harus ditolak.');
        TestHelper::assertMengandungTeks('Nama pengguna wajib diisi.', implode(' ', $hasilKosong['errors']));

        $hasilSpasi = validasi_pengguna("   \t\n  ", 'budi@example.com');
        TestHelper::assertSalah($hasilSpasi['valid'], 'Nama yang hanya berisi spasi harus ditolak.');
        TestHelper::assertMengandungTeks('Nama pengguna wajib diisi.', implode(' ', $hasilSpasi['errors']));
    }

    /**
     * Menguji batas panjang maksimal 100 karakter pada nama pengguna (termasuk karakter UTF-8 multibyte).
     *
     * @return void
     */
    public function testValidasiPenggunaBatasPanjangNama(): void
    {
        // Tepat 100 karakter UTF-8 multibyte harus tetap diterima
        $namaTepatBatas = str_repeat('é', 100);
        $hasilValid = validasi_pengguna($namaTepatBatas, 'utf8@example.com');
        TestHelper::assertBenar($hasilValid['valid'], 'Nama dengan panjang tepat 100 karakter UTF-8 harus valid.');

        // 101 karakter harus ditolak dengan pesan batas maksimal
        $namaTerlaluPanjang = str_repeat('a', 101);
        $hasilGagal = validasi_pengguna($namaTerlaluPanjang, 'panjang@example.com');
        TestHelper::assertSalah($hasilGagal['valid'], 'Nama dengan panjang 101 karakter harus ditolak.');
        TestHelper::assertMengandungTeks('Nama pengguna maksimal 100 karakter.', implode(' ', $hasilGagal['errors']));
    }

    /**
     * Menguji bahwa email kosong, format email tidak valid, dan email > 100 karakter ditolak.
     *
     * @return void
     */
    public function testValidasiPenggunaEmailTidakValid(): void
    {
        // Kasus 1: Email kosong
        $hasilKosong = validasi_pengguna('Budi Santoso', '');
        TestHelper::assertSalah($hasilKosong['valid'], 'Email kosong harus ditolak.');
        TestHelper::assertMengandungTeks('Email pengguna wajib diisi.', implode(' ', $hasilKosong['errors']));

        // Kasus 2: Format email salah (tanpa @, tanpa domain, atau mengandung spasi)
        $daftarEmailSalah = ['budi.example.com', 'budi@', '@example.com', 'budi santoso@example.com'];
        foreach ($daftarEmailSalah as $emailSalah) {
            $hasilFormat = validasi_pengguna('Budi Santoso', $emailSalah);
            TestHelper::assertSalah($hasilFormat['valid'], "Email '{$emailSalah}' seharusnya ditolak.");
            TestHelper::assertMengandungTeks(
                'Format email tidak valid (contoh: nama@domain.com).',
                implode(' ', $hasilFormat['errors'])
            );
        }

        // Kasus 3: Email valid secara sintaks (local-part <= 64, label domain <= 63) tetapi total > 100 karakter
        $emailTerlaluPanjang = str_repeat('a', 50) . '@' . str_repeat('b', 47) . '.com'; // Total 102 karakter
        $hasilPanjang = validasi_pengguna('Budi Santoso', $emailTerlaluPanjang);
        TestHelper::assertSalah($hasilPanjang['valid'], 'Email lebih dari 100 karakter harus ditolak.');
        TestHelper::assertMengandungTeks('Email pengguna maksimal 100 karakter.', implode(' ', $hasilPanjang['errors']));
    }

    /**
     * Menguji bahwa kesalahan pada nama dan email sekaligus menghasilkan seluruh pesan error terkait.
     *
     * @return void
     */
    public function testValidasiPenggunaGabunganErrorNamaDanEmail(): void
    {
        $hasil = validasi_pengguna('', 'bukan-email');

        TestHelper::assertSalah($hasil['valid'], 'Kombinasi nama kosong dan email salah harus gagal.');
        TestHelper::assertJumlah(2, $hasil['errors'], 'Harus terdapat tepat 2 pesan kesalahan.');
        TestHelper::assertSama('Nama pengguna wajib diisi.', $hasil['errors'][0]);
        TestHelper::assertSama('Format email tidak valid (contoh: nama@domain.com).', $hasil['errors'][1]);
    }

    /**
     * Menguji fungsi bersihkan() dan e() dalam membersihkan input serta mencegah serangan XSS.
     *
     * @return void
     */
    public function testSanitasiDanEscapeXssPengguna(): void
    {
        $teksKotor = "  \0<script>alert('XSS')</script>  ";
        $teksBersih = bersihkan($teksKotor);
        TestHelper::assertSama("<script>alert('XSS')</script>", $teksBersih);

        $hasilEscape = e($teksBersih);
        TestHelper::assertTidakMengandungTeks('<script>', $hasilEscape, 'Tag script harus di-escape menjadi entitas HTML.');
        TestHelper::assertMengandungTeks('&lt;script&gt;', $hasilEscape);
        TestHelper::assertMengandungTeks('&#039;XSS&#039;', $hasilEscape);
    }

    /**
     * Menguji fungsi parse_valid_id() untuk menerima ID numerik positif dan menolak input tidak valid.
     *
     * @return void
     */
    public function testParseValidIdPengguna(): void
    {
        // Input ID valid
        TestHelper::assertSama(1, parse_valid_id('1'));
        TestHelper::assertSama(42, parse_valid_id('  42  '));
        TestHelper::assertSama(999, parse_valid_id(999));

        // Input ID tidak valid (nol, negatif, huruf, desimal, atau percobaan SQL injection)
        TestHelper::assertSama(0, parse_valid_id('0'), 'ID 0 harus dianggap tidak valid.');
        TestHelper::assertSama(0, parse_valid_id('-5'), 'ID negatif harus dianggap tidak valid.');
        TestHelper::assertSama(0, parse_valid_id('abc'), 'ID huruf harus dianggap tidak valid.');
        TestHelper::assertSama(0, parse_valid_id('12.5'), 'ID desimal harus dianggap tidak valid.');
        TestHelper::assertSama(0, parse_valid_id('1 OR 1=1'), 'Percobaan SQL injection harus menghasilkan 0.');
        TestHelper::assertSama(0, parse_valid_id(''), 'ID kosong harus menghasilkan 0.');
    }

    /**
     * Menguji fungsi ambil_env() dalam membaca nilai dari $_ENV, $_SERVER, dan nilai cadangan.
     *
     * @return void
     */
    public function testAmbilEnvDariSuperglobalDanNilaiBawaan(): void
    {
        $kunciEnv      = 'SIMASET_TEST_SUPER_ENV_' . uniqid();
        $kunciServer   = 'SIMASET_TEST_SUPER_SRV_' . uniqid();
        $kunciTidakAda = 'SIMASET_TEST_TIDAK_ADA_' . uniqid();

        try {
            $_ENV[$kunciEnv]       = 'nilai_dari_env';
            $_SERVER[$kunciServer] = 'nilai_dari_server';

            TestHelper::assertSama('nilai_dari_env', ambil_env($kunciEnv));
            TestHelper::assertSama('nilai_dari_server', ambil_env($kunciServer));
            TestHelper::assertSama('nilai_default', ambil_env($kunciTidakAda, 'nilai_default'));
        } finally {
            unset($_ENV[$kunciEnv], $_SERVER[$kunciServer]);
        }
    }

    /**
     * Menguji fungsi muat_file_env() dalam mengurai komentar, baris kosong, dan tanda kutip pada file .env.
     *
     * @return void
     */
    public function testMuatFileEnvMenguraiBarisKomentarDanKutip(): void
    {
        $fileEnvSementara = tempnam(sys_get_temp_dir(), 'simaset_env_test_');
        TestHelper::assertBenar($fileEnvSementara !== false, 'File .env sementara harus berhasil dibuat.');

        $kunciKutipGanda   = 'SIMASET_TEST_ENV_GANDA_' . uniqid();
        $kunciKutipTunggal = 'SIMASET_TEST_ENV_TUNGGAL_' . uniqid();
        $kunciTidakAda     = 'SIMASET_TEST_ENV_HILANG_' . uniqid();

        $isiEnv = "# Komentar pengujian\n"
            . "\n"
            . "{$kunciKutipGanda}=\"Nilai Kutip Ganda\"\n"
            . "{$kunciKutipTunggal}='Nilai Kutip Tunggal'\n"
            . "BARIS_TANPA_SAMA_DENGAN\n";

        try {
            file_put_contents((string) $fileEnvSementara, $isiEnv);
            if (!is_readable((string) $fileEnvSementara)) {
                throw new PengujianDilewati('Pemeriksaan is_readable() tidak aktif pada lingkungan sandbox saat ini.');
            }

            muat_file_env((string) $fileEnvSementara);

            TestHelper::assertSama('Nilai Kutip Ganda', ambil_env($kunciKutipGanda));
            TestHelper::assertSama('Nilai Kutip Tunggal', ambil_env($kunciKutipTunggal));
            TestHelper::assertSama('cadangan', ambil_env($kunciTidakAda, 'cadangan'));
        } finally {
            @unlink((string) $fileEnvSementara);
            unset($_ENV[$kunciKutipGanda], $_SERVER[$kunciKutipGanda]);
            unset($_ENV[$kunciKutipTunggal], $_SERVER[$kunciKutipTunggal]);
        }
    }

    /**
     * Menguji bahwa seluruh rute modul pengguna di Routes/web.php mengarah ke file handler yang tersedia.
     *
     * @return void
     */
    public function testRuteModulPenggunaTerdaftarDanTersedia(): void
    {
        $daftarRute = require __DIR__ . '/../Routes/web.php';
        $ruteWajibPengguna = [
            'pengguna',
            'pengguna/index.php',
            'pengguna/create',
            'pengguna/create.php',
            'pengguna/edit',
            'pengguna/edit.php',
            'pengguna/update',
            'pengguna/update.php',
            'pengguna/delete',
            'pengguna/delete.php',
            'update_pengguna.php',
        ];

        foreach ($ruteWajibPengguna as $namaRute) {
            TestHelper::assertPunyaKunci($namaRute, $daftarRute, "Rute '{$namaRute}' wajib terdaftar di Routes/web.php.");
            TestHelper::assertBenar(
                is_file($daftarRute[$namaRute]),
                "File handler untuk rute '{$namaRute}' harus ada pada disk."
            );
        }
    }

    /**
     * Menguji fungsi email_sudah_terdaftar() terhadap database MySQL dengan mekanisme transaksi rollback.
     *
     * @return void
     */
    public function testKeunikanEmailPenggunaDiDatabase(): void
    {
        $db = TestHelper::wajibDatabase($this->koneksiDatabase);
        $emailUji = 'unittest.user.' . uniqid('', true) . '@example.com';

        $db->begin_transaction();
        try {
            // Sebelum data dimasukkan, email belum boleh dianggap terdaftar
            TestHelper::assertSalah(
                email_sudah_terdaftar($db, $emailUji),
                'Email baru seharusnya belum terdaftar sebelum disimpan.'
            );

            // Masukkan pengguna uji sementara ke tabel pengguna
            $stmtInsert = $db->prepare('INSERT INTO pengguna (nama, email) VALUES (?, ?)');
            $namaUji = 'Pengguna Unit Test';
            $stmtInsert->bind_param('ss', $namaUji, $emailUji);
            $stmtInsert->execute();
            $idPenggunaBaru = (int) $db->insert_id;
            $stmtInsert->close();

            // Tanpa pengecualian ID, email harus terdeteksi sudah terdaftar
            TestHelper::assertBenar(
                email_sudah_terdaftar($db, $emailUji),
                'Email yang sudah disimpan harus terdeteksi terdaftar.'
            );

            // Saat update milik pengguna itu sendiri (ID dikecualikan), harus mengembalikan false
            TestHelper::assertSalah(
                email_sudah_terdaftar($db, $emailUji, $idPenggunaBaru),
                'Email milik ID pengguna sendiri harus diizinkan saat proses update.'
            );

            // Saat pengecualian menggunakan ID pengguna lain, email tetap dianggap sudah dipakai orang lain
            $idPenggunaLain = $idPenggunaBaru + 9999;
            TestHelper::assertBenar(
                email_sudah_terdaftar($db, $emailUji, $idPenggunaLain),
                'Email yang dimiliki pengguna lain harus ditolak saat proses update.'
            );
        } finally {
            // Batalkan seluruh perubahan agar database aplikasi tetap bersih
            $db->rollback();
        }
    }

    /**
     * Menguji struktur OOP kelas Pengguna (pewarisan dari BaseModel, getter/setter, dan proteksi koneksi null).
     *
     * @return void
     */
    public function testKelasOopPenggunaPewarisanDanEnkapsulasi(): void
    {
        TestHelper::assertBenar(class_exists('BaseModel'), 'Kelas abstrak BaseModel harus tersedia.');
        TestHelper::assertBenar(class_exists('Pengguna'), 'Kelas Pengguna harus tersedia.');

        $pengguna = new Pengguna(null);
        TestHelper::assertBenar($pengguna instanceof BaseModel, 'Pengguna wajib mewarisi BaseModel.');

        $pengguna->isiData("  Budi Santoso\0  ", '  budi@example.com  ');
        TestHelper::assertSama(0, $pengguna->getIdPengguna());
        TestHelper::assertSama('Budi Santoso', $pengguna->getNama());
        TestHelper::assertSama('budi@example.com', $pengguna->getEmail());

        $pengguna->setNama('  Siti Aminah  ')->setEmail('  siti@example.com  ');
        TestHelper::assertSama('Siti Aminah', $pengguna->getNama());
        TestHelper::assertSama('siti@example.com', $pengguna->getEmail());

        $melemparException = false;
        try {
            $pengguna->index();
        } catch (RuntimeException $e) {
            $melemparException = true;
        }
        TestHelper::assertBenar($melemparException, 'Pemanggilan query tanpa koneksi MySQLi harus melempar RuntimeException.');
    }

    /**
     * Menguji alur lengkap CRUD (Create, Read, Update, Delete) tabel pengguna melalui kelas OOP Pengguna.
     *
     * @return void
     */
    public function testSiklusCrudPenggunaDiDatabase(): void
    {
        $db = TestHelper::wajibDatabase($this->koneksiDatabase);
        $emailAwal = 'crud.awal.' . uniqid('', true) . '@example.com';
        $emailUbah = 'crud.ubah.' . uniqid('', true) . '@example.com';

        $db->begin_transaction();
        try {
            $penggunaModel = new Pengguna($db);

            // 1. Create: Simpan pengguna baru melalui method create()
            $penggunaModel->isiData('Andika Uji', $emailAwal);
            TestHelper::assertBenar($penggunaModel->create(), 'Method create() harus mengembalikan true.');
            $idPengguna = $penggunaModel->getIdPengguna();
            TestHelper::assertBenar($idPengguna > 0, 'ID pengguna hasil create() harus lebih dari 0.');

            // 2. Read (index & edit): Ambil kembali pengguna melalui method OOP
            $semuaPengguna = $penggunaModel->index();
            TestHelper::assertBenar(count($semuaPengguna) >= 1, 'Method index() harus mengembalikan minimal 1 pengguna.');

            $dataBaca = $penggunaModel->edit($idPengguna);
            TestHelper::assertBenar($dataBaca !== null, 'Method edit() harus menemukan pengguna yang baru dibuat.');
            TestHelper::assertSama('Andika Uji', $dataBaca['nama'] ?? null);
            TestHelper::assertSama($emailAwal, $dataBaca['email'] ?? null);

            // 3. Update: Perbarui nama dan email pengguna melalui method update()
            $penggunaModel->isiData('Andika Diperbarui', $emailUbah);
            TestHelper::assertBenar($penggunaModel->update($idPengguna), 'Method update() harus mengembalikan true.');

            $dataSetelahUbah = $penggunaModel->edit($idPengguna);
            TestHelper::assertSama('Andika Diperbarui', $dataSetelahUbah['nama'] ?? null);
            TestHelper::assertSama($emailUbah, $dataSetelahUbah['email'] ?? null);
            TestHelper::assertSalah($penggunaModel->update(0), 'Method update(0) harus mengembalikan false.');

            // 4. Delete: Hapus pengguna melalui method delete()
            TestHelper::assertBenar($penggunaModel->delete($idPengguna), 'Method delete() harus menghapus tepat 1 baris.');
            TestHelper::assertSalah($penggunaModel->delete($idPengguna), 'Penghapusan ulang ID yang sudah terhapus harus false.');
            TestHelper::assertSama(null, $penggunaModel->edit($idPengguna), 'Pengguna yang dihapus tidak boleh ditemukan lagi.');
        } finally {
            // Kembalikan kondisi database seperti semula
            $db->rollback();
        }
    }
}

// Jalankan suite pengujian secara otomatis apabila file ini dieksekusi langsung melalui CLI
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $koneksiDatabase = TestHelper::muatAplikasi();
    $kodeKeluar = TestHelper::jalankanSuite(new UserTest($koneksiDatabase));
    exit($kodeKeluar);
}
