<?php
/**
 * Kelas Model OOP Entitas Produk (app/models/Produk.php).
 *
 * Merepresentasikan entitas tabel `produk` (id_produk, nama_produk, harga, stok)
 * serta mengimplementasikan operasi CRUD (index, create, edit, update, delete)
 * sesuai rancangan Class Diagram SIMASET.
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Model OOP untuk manajemen data inventaris Produk.
 */
class Produk extends BaseModel
{
    /** @var string Nama tabel produk pada database */
    protected string $tabel = 'produk';

    /** @var string Nama kolom primary key tabel produk */
    protected string $primaryKey = 'id_produk';

    /** @var int ID unik produk */
    private int $id_produk = 0;

    /** @var string Nama produk (maksimal 100 karakter) */
    private string $nama_produk = '';

    /** @var int Harga jual produk (Rupiah, > 0) */
    private int $harga = 0;

    /** @var int Jumlah stok tersedia (> 0) */
    private int $stok = 0;

    /**
     * Mengisi seluruh atribut data produk sekaligus dengan dukungan method chaining.
     *
     * @param string $namaProduk Nama produk yang sudah dibersihkan
     * @param int    $harga      Harga produk dalam satuan bulat
     * @param int    $stok       Jumlah stok produk
     * @return self Instance Produk saat ini
     */
    public function isiData(string $namaProduk, int $harga, int $stok): self
    {
        $this->nama_produk = bersihkan($namaProduk);
        $this->harga       = $harga;
        $this->stok        = $stok;

        return $this;
    }

    /**
     * Mengambil ID produk saat ini.
     *
     * @return int ID produk
     */
    public function getIdProduk(): int
    {
        return $this->id_produk;
    }

    /**
     * Mengambil nama produk saat ini.
     *
     * @return string Nama produk
     */
    public function getNamaProduk(): string
    {
        return $this->nama_produk;
    }

    /**
     * Mengatur nama produk.
     *
     * @param string $namaProduk Nama produk baru
     * @return self Instance Produk saat ini
     */
    public function setNamaProduk(string $namaProduk): self
    {
        $this->nama_produk = bersihkan($namaProduk);
        return $this;
    }

    /**
     * Mengambil harga produk saat ini.
     *
     * @return int Harga produk
     */
    public function getHarga(): int
    {
        return $this->harga;
    }

    /**
     * Mengatur harga produk.
     *
     * @param int $harga Harga produk baru
     * @return self Instance Produk saat ini
     */
    public function setHarga(int $harga): self
    {
        $this->harga = $harga;
        return $this;
    }

    /**
     * Mengambil jumlah stok produk saat ini.
     *
     * @return int Stok produk
     */
    public function getStok(): int
    {
        return $this->stok;
    }

    /**
     * Mengatur jumlah stok produk.
     *
     * @param int $stok Jumlah stok baru
     * @return self Instance Produk saat ini
     */
    public function setStok(int $stok): self
    {
        $this->stok = $stok;
        return $this;
    }

    /**
     * Mengambil seluruh daftar produk dari database diurutkan dari ID terbaru.
     *
     * @return array<int, array<string, mixed>> Daftar seluruh data produk
     */
    public function index(): array
    {
        return $this->ambilSemuaData('id_produk, nama_produk, harga, stok');
    }

    /**
     * Menyimpan produk baru ke database berdasarkan nilai properti objek saat ini.
     *
     * @return bool True jika data produk berhasil disimpan
     */
    public function create(): bool
    {
        $stmt = $this->siapkanDanEksekusi(
            'INSERT INTO produk (nama_produk, harga, stok) VALUES (?, ?, ?)',
            'sii',
            $this->nama_produk,
            $this->harga,
            $this->stok
        );

        try {
            $this->id_produk = (int) $this->wajibKoneksi()->insert_id;
            return $this->id_produk > 0;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Mengambil detail satu produk berdasarkan ID dan mengisi properti objek jika ditemukan.
     *
     * @param int $id ID produk yang dicari
     * @return array<string, mixed>|null Data produk jika ditemukan, atau null jika tidak ada
     */
    public function edit(int $id): ?array
    {
        $dataProduk = $this->ambilDataById('id_produk, nama_produk, harga, stok', $id);
        if ($dataProduk === null) {
            return null;
        }

        $this->id_produk   = (int) $dataProduk['id_produk'];
        $this->nama_produk = (string) $dataProduk['nama_produk'];
        $this->harga       = (int) $dataProduk['harga'];
        $this->stok        = (int) $dataProduk['stok'];

        return $dataProduk;
    }

    /**
     * Memperbarui data produk di database berdasarkan ID target dan properti objek saat ini.
     *
     * @param int $id ID produk yang akan diperbarui
     * @return bool True jika data berhasil diperbarui, false jika ID tidak valid/tidak ditemukan
     */
    public function update(int $id): bool
    {
        if ($id <= 0 || !$this->apakahAda($id)) {
            return false;
        }

        $stmt = $this->siapkanDanEksekusi(
            'UPDATE produk SET nama_produk = ?, harga = ?, stok = ? WHERE id_produk = ?',
            'siii',
            $this->nama_produk,
            $this->harga,
            $this->stok,
            $id
        );

        try {
            $this->id_produk = $id;
            return true;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Menghapus satu data produk dari database berdasarkan ID.
     *
     * @param int $id ID produk yang akan dihapus
     * @return bool True jika data berhasil dihapus, false jika tidak ditemukan
     */
    public function delete(int $id): bool
    {
        return $this->hapusById($id);
    }
}
