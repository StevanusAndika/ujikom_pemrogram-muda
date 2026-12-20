<?php
/**
 * Unit Test Modul Produk & Validasi Inventaris SIMASET (test/ProdukTest.php).
 *
 * Program pengujian ini memverifikasi kebenaran fungsi-fungsi yang berhubungan dengan
 * entitas Produk pada Koneksi.php serta pemetaan rute pada Routes/web.php, meliputi:
 * 1. Validasi input nama produk, harga, dan stok (validasi_produk).
 * 2. Pengujian nilai batas (boundary testing) untuk panjang nama, harga > 0, dan stok > 0.
 * 3. Validasi ID produk (parse_valid_id) serta escape XSS pada nama produk (e).
 * 4. Kelengkapan rute web untuk modul produk dan dashboard.
 * 5. Pengujian integrasi database untuk siklus lengkap CRUD pada tabel produk.
 *
 * Cara menjalankan melalui terminal:
 * php test/ProdukTest.php
 */

declare(strict_types=1);

require_once __DIR__ . '/TestHelper.php';

/**
 * Kumpulan unit test untuk menguji logika bisnis dan integrasi modul Produk.
 */
class ProdukTest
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
     * Menguji bahwa validasi_produk menerima input yang valid serta membersihkan spasi dan null-byte.
     *
     * @return void
     */
    public function testValidasiProdukBerhasil(): void
    {
        $hasil = validasi_produk("  Laptop ThinkPad X1\0  ", '  15500000  ', '  12 ');

        TestHelper::assertBenar($hasil['valid'], 'Input produk yang valid seharusnya lolos validasi.');
        TestHelper::assertJumlah(0, $hasil['errors'], 'Tidak boleh ada pesan error pada input produk valid.');
        TestHelper::assertSama('Laptop ThinkPad X1', $hasil['nama_produk']);
        TestHelper::assertSama('15500000', $hasil['harga']);
        TestHelper::assertSama('12', $hasil['stok']);
    }

    /**
     * Menguji bahwa nama produk kosong atau hanya spasi ditolak oleh validasi_produk.
     *
     * @return void
     */
    public function testValidasiProdukNamaKosong(): void
    {
        $hasilKosong = validasi_produk('', '50000', '10');
        TestHelper::assertSalah($hasilKosong['valid'], 'Nama produk kosong harus ditolak.');
        TestHelper::assertMengandungTeks('Nama produk wajib diisi.', implode(' ', $hasilKosong['errors']));

        $hasilSpasi = validasi_produk("   \t  ", '50000', '10');
        TestHelper::assertSalah($hasilSpasi['valid'], 'Nama produk berisi spasi saja harus ditolak.');
        TestHelper::assertMengandungTeks('Nama produk wajib diisi.', implode(' ', $hasilSpasi['errors']));
    }

    /**
     * Menguji batas panjang maksimal 100 karakter pada nama produk (termasuk karakter UTF-8 multibyte).
     *
     * @return void
     */
    public function testValidasiProdukBatasPanjangNama(): void
    {
        // Tepat 100 karakter UTF-8 multibyte harus tetap valid
        $namaTepatBatas = str_repeat('ñ', 100);
        $hasilValid = validasi_produk($namaTepatBatas, '25000', '5');
        TestHelper::assertBenar($hasilValid['valid'], 'Nama produk 100 karakter UTF-8 harus valid.');

        // 101 karakter harus ditolak
        $namaTerlaluPanjang = str_repeat('P', 101);
        $hasilGagal = validasi_produk($namaTerlaluPanjang, '25000', '5');
        TestHelper::assertSalah($hasilGagal['valid'], 'Nama produk 101 karakter harus ditolak.');
        TestHelper::assertMengandungTeks('Nama produk maksimal 100 karakter.', implode(' ', $hasilGagal['errors']));
    }

    /**
     * Menguji penolakan harga produk yang kosong, non-numerik, atau berbentuk desimal.
     *
     * @return void
     */
    public function testValidasiProdukHargaKosongDanBukanBilanganBulat(): void
    {
        // Harga kosong
        $hasilKosong = validasi_produk('Mouse Wireless', '', '5');
        TestHelper::assertSalah($hasilKosong['valid'], 'Harga kosong harus ditolak.');
        TestHelper::assertMengandungTeks('Harga produk wajib diisi.', implode(' ', $hasilKosong['errors']));

        // Harga berupa huruf atau pecahan desimal
        foreach (['seribu', '15000.50', 'Rp10000', '10,000'] as $hargaSalah) {
            $hasilFormat = validasi_produk('Mouse Wireless', $hargaSalah, '5');
            TestHelper::assertSalah($hasilFormat['valid'], "Harga '{$hargaSalah}' harus ditolak.");
            TestHelper::assertMengandungTeks('Harga harus berupa angka bulat.', implode(' ', $hasilFormat['errors']));
        }
    }

    /**
     * Menguji bahwa harga produk bernilai 0 atau negatif ditolak dengan pesan yang sesuai.
     *
     * @return void
     */
    public function testValidasiProdukHargaNolAtauNegatif(): void
    {
        foreach (['0', '-1', '-50000'] as $hargaTidakValid) {
            $hasil = validasi_produk('Keyboard Mekanikal', $hargaTidakValid, '3');
            TestHelper::assertSalah($hasil['valid'], "Harga '{$hargaTidakValid}' tidak boleh diterima.");
            TestHelper::assertMengandungTeks(
                'Harga produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0 atau negatif).',
                implode(' ', $hasil['errors'])
            );
        }
    }

    /**
     * Menguji penolakan stok produk yang kosong atau bukan bilangan bulat.
     *
     * @return void
     */
    public function testValidasiProdukStokKosongDanBukanBilanganBulat(): void
    {
        // Stok kosong
        $hasilKosong = validasi_produk('Monitor LED', '1500000', '');
        TestHelper::assertSalah($hasilKosong['valid'], 'Stok kosong harus ditolak.');
        TestHelper::assertMengandungTeks('Stok produk wajib diisi.', implode(' ', $hasilKosong['errors']));

        // Stok desimal atau teks
        foreach (['3.5', 'lima', '10pcs'] as $stokSalah) {
            $hasilFormat = validasi_produk('Monitor LED', '1500000', $stokSalah);
            TestHelper::assertSalah($hasilFormat['valid'], "Stok '{$stokSalah}' harus ditolak.");
            TestHelper::assertMengandungTeks('Stok harus berupa angka bulat.', implode(' ', $hasilFormat['errors']));
        }
    }

    /**
     * Menguji bahwa stok minus dan stok bernilai 0 ditolak dengan pesan error masing-masing.
     *
     * @return void
     */
    public function testValidasiProdukStokNegatifDanNol(): void
    {
        // Stok minus
        $hasilMinus = validasi_produk('Flashdisk 64GB', '95000', '-2');
        TestHelper::assertSalah($hasilMinus['valid'], 'Stok negatif harus ditolak.');
        TestHelper::assertMengandungTeks('Tidak boleh input stok dalam minus.', implode(' ', $hasilMinus['errors']));

        // Stok tepat nol
        $hasilNol = validasi_produk('Flashdisk 64GB', '95000', '0');
        TestHelper::assertSalah($hasilNol['valid'], 'Stok 0 harus ditolak.');
        TestHelper::assertMengandungTeks(
            'Stok produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0).',
            implode(' ', $hasilNol['errors'])
        );
    }

    /**
     * Menguji nilai batas minimal valid (harga=1, stok=1) dan nilai harga besar (BIGINT).
     *
     * @return void
     */
    public function testValidasiProdukNilaiBatasValidDanAngkaBesar(): void
    {
        $hasilMinimum = validasi_produk('Kabel LAN', '1', '1');
        TestHelper::assertBenar($hasilMinimum['valid'], 'Harga 1 dan stok 1 merupakan nilai minimum valid.');

        $hasilBesar = validasi_produk('Server Enterprise', '9999999999', '1000');
        TestHelper::assertBenar($hasilBesar['valid'], 'Harga bernilai besar (BIGINT) harus tetap valid.');
    }

    /**
     * Menguji pengumpulan error ketika seluruh field produk (nama, harga, stok) tidak valid bersamaan.
     *
     * @return void
     */
    public function testValidasiProdukSemuaFieldSalahSekaligus(): void
    {
        $hasil = validasi_produk('', '0', '-10');

        TestHelper::assertSalah($hasil['valid'], 'Input dengan semua field salah harus gagal.');
        TestHelper::assertJumlah(3, $hasil['errors'], 'Harus terdapat tepat 3 pesan kesalahan.');
        TestHelper::assertSama('Nama produk wajib diisi.', $hasil['errors'][0]);
        TestHelper::assertSama(
            'Harga produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0 atau negatif).',
            $hasil['errors'][1]
        );
        TestHelper::assertSama('Tidak boleh input stok dalam minus.', $hasil['errors'][2]);
    }

    /**
     * Menguji validasi ID produk (parse_valid_id) serta escape karakter berbahaya HTML (e).
     *
     * @return void
     */
    public function testParseValidIdDanEscapeXssProduk(): void
    {
        TestHelper::assertSama(15, parse_valid_id(' 15 '));
        TestHelper::assertSama(0, parse_valid_id('0'));
        TestHelper::assertSama(0, parse_valid_id('-9'));
        TestHelper::assertSama(0, parse_valid_id('2; DROP TABLE produk'));

        $namaProdukXss = '<img src=x onerror="alert(1)">';
        $hasilEscape = e($namaProdukXss);
        TestHelper::assertTidakMengandungTeks('<img', $hasilEscape, 'Tag HTML pada nama produk wajib di-escape.');
        TestHelper::assertMengandungTeks('&lt;img src=x onerror=&quot;alert(1)&quot;&gt;', $hasilEscape);
    }

    /**
     * Menguji bahwa seluruh rute modul produk dan dashboard di Routes/web.php mengarah ke file handler yang ada.
     *
     * @return void
     */
    public function testRuteModulProdukDanDashboardTersedia(): void
    {
        $daftarRute = require __DIR__ . '/../Routes/web.php';
        $ruteWajibProduk = [
            '',
            'index.php',
            'dashboard',
            'produk',
            'produk/index.php',
            'produk/create',
            'produk/create.php',
            'produk/edit',
            'produk/edit.php',
            'produk/update',
            'produk/update.php',
            'produk/delete',
            'produk/delete.php',
            'update_produk.php',
        ];

        foreach ($ruteWajibProduk as $namaRute) {
            TestHelper::assertPunyaKunci($namaRute, $daftarRute, "Rute '{$namaRute}' wajib terdaftar di Routes/web.php.");
            TestHelper::assertBenar(
                is_file($daftarRute[$namaRute]),
                "File handler untuk rute '{$namaRute}' harus tersedia pada disk."
            );
        }
    }

    /**
     * Menguji struktur OOP kelas Produk (pewarisan dari BaseModel, getter/setter, dan proteksi koneksi null).
     *
     * @return void
     */
    public function testKelasOopProdukPewarisanDanEnkapsulasi(): void
    {
        TestHelper::assertBenar(class_exists('BaseModel'), 'Kelas abstrak BaseModel harus tersedia.');
        TestHelper::assertBenar(class_exists('Produk'), 'Kelas Produk harus tersedia.');

        $produk = new Produk(null);
        TestHelper::assertBenar($produk instanceof BaseModel, 'Produk wajib mewarisi BaseModel.');

        $produk->isiData("  Monitor 27 Inci\0  ", 3200000, 14);
        TestHelper::assertSama(0, $produk->getIdProduk());
        TestHelper::assertSama('Monitor 27 Inci', $produk->getNamaProduk());
        TestHelper::assertSama(3200000, $produk->getHarga());
        TestHelper::assertSama(14, $produk->getStok());

        $produk->setNamaProduk('  Monitor 24 Inci  ')->setHarga(2100000)->setStok(7);
        TestHelper::assertSama('Monitor 24 Inci', $produk->getNamaProduk());
        TestHelper::assertSama(2100000, $produk->getHarga());
        TestHelper::assertSama(7, $produk->getStok());

        $melemparException = false;
        try {
            $produk->index();
        } catch (RuntimeException $e) {
            $melemparException = true;
        }
        TestHelper::assertBenar($melemparException, 'Pemanggilan query tanpa koneksi MySQLi harus melempar RuntimeException.');
    }

    /**
     * Menguji alur lengkap CRUD (Create, Read, Update, Delete) tabel produk melalui kelas OOP Produk.
     *
     * @return void
     */
    public function testSiklusCrudProdukDiDatabase(): void
    {
        $db = TestHelper::wajibDatabase($this->koneksiDatabase);
        $namaProdukAwal = 'Produk Uji ' . uniqid();
        $namaProdukUbah = 'Produk Uji Diperbarui ' . uniqid();

        $db->begin_transaction();
        try {
            $produkModel = new Produk($db);

            // 1. Create: Tambahkan produk baru melalui method create()
            $produkModel->isiData($namaProdukAwal, 2500000, 8);
            TestHelper::assertBenar($produkModel->create(), 'Method create() harus mengembalikan true.');
            $idProduk = $produkModel->getIdProduk();
            TestHelper::assertBenar($idProduk > 0, 'ID produk hasil create() harus lebih dari 0.');

            // 2. Read (index & edit): Baca kembali data produk melalui method OOP
            $semuaProduk = $produkModel->index();
            TestHelper::assertBenar(count($semuaProduk) >= 1, 'Method index() harus mengembalikan minimal 1 produk.');

            $dataBaca = $produkModel->edit($idProduk);
            TestHelper::assertBenar($dataBaca !== null, 'Method edit() harus menemukan produk yang baru dibuat.');
            TestHelper::assertSama($namaProdukAwal, $dataBaca['nama_produk'] ?? null);
            TestHelper::assertSama(2500000, (int) ($dataBaca['harga'] ?? 0));
            TestHelper::assertSama(8, (int) ($dataBaca['stok'] ?? 0));

            // 3. Update: Perbarui data produk melalui method update()
            $produkModel->isiData($namaProdukUbah, 3750000, 3);
            TestHelper::assertBenar($produkModel->update($idProduk), 'Method update() harus mengembalikan true.');

            $dataSetelahUbah = $produkModel->edit($idProduk);
            TestHelper::assertSama($namaProdukUbah, $dataSetelahUbah['nama_produk'] ?? null);
            TestHelper::assertSama(3750000, (int) ($dataSetelahUbah['harga'] ?? 0));
            TestHelper::assertSama(3, (int) ($dataSetelahUbah['stok'] ?? 0));
            TestHelper::assertSalah($produkModel->update(0), 'Method update(0) harus mengembalikan false.');

            // 4. Delete: Hapus produk melalui method delete()
            TestHelper::assertBenar($produkModel->delete($idProduk), 'Method delete() harus menghapus tepat 1 baris.');
            TestHelper::assertSalah($produkModel->delete($idProduk), 'Penghapusan ulang ID yang sudah terhapus harus false.');
            TestHelper::assertSama(null, $produkModel->edit($idProduk), 'Produk yang dihapus tidak boleh ditemukan lagi.');
        } finally {
            // Batalkan perubahan transaksi agar database tetap bersih seperti kondisi awal
            $db->rollback();
        }
    }
}

// Jalankan suite pengujian secara otomatis apabila file ini dieksekusi langsung melalui CLI
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $koneksiDatabase = TestHelper::muatAplikasi();
    $kodeKeluar = TestHelper::jalankanSuite(new ProdukTest($koneksiDatabase));
    exit($kodeKeluar);
}
