<?php
/**
 * Kelas Dasar Abstrak Model CRUD OOP (app/models/BaseModel.php).
 *
 * Menyediakan kontrak metode CRUD standar (index, create, edit, update, delete)
 * serta pembungkus Prepared Statement MySQLi yang digunakan bersama oleh seluruh
 * kelas entitas seperti Produk dan Pengguna.
 */

declare(strict_types=1);

/**
 * Kelas induk abstrak untuk seluruh model entitas database pada aplikasi SIMASET.
 */
abstract class BaseModel
{
    /** @var mysqli|null Koneksi database MySQLi aktif */
    protected ?mysqli $db;

    /** @var string Nama tabel database yang dikelola oleh model turunan */
    protected string $tabel = '';

    /** @var string Nama kolom primary key tabel */
    protected string $primaryKey = '';

    /**
     * Menginisialisasi model dengan instance koneksi database MySQLi.
     *
     * @param mysqli|null $koneksiDatabase Instance koneksi MySQLi aktif (opsional untuk pengujian unit offline)
     */
    public function __construct(?mysqli $koneksiDatabase = null)
    {
        $this->db = $koneksiDatabase;
    }

    /**
     * Mengambil seluruh daftar data entitas dari database.
     *
     * @return array<int, array<string, mixed>> Daftar baris data entitas
     */
    abstract public function index(): array;

    /**
     * Menyimpan data entitas baru ke database dari properti objek saat ini.
     *
     * @return bool True jika penyimpanan berhasil
     */
    abstract public function create(): bool;

    /**
     * Mengambil satu baris data entitas berdasarkan ID dan mengisi properti objek.
     *
     * @param int $id Nilai primary key entitas
     * @return array<string, mixed>|null Data entitas jika ditemukan, atau null jika tidak ada
     */
    abstract public function edit(int $id): ?array;

    /**
     * Memperbarui data entitas pada database berdasarkan ID dari properti objek saat ini.
     *
     * @param int $id Nilai primary key entitas yang diperbarui
     * @return bool True jika pembaruan berhasil, false jika ID tidak valid atau tidak ditemukan
     */
    abstract public function update(int $id): bool;

    /**
     * Menghapus satu baris data entitas dari database berdasarkan ID.
     *
     * @param int $id Nilai primary key entitas yang akan dihapus
     * @return bool True jika tepat ada baris yang terhapus, false jika tidak ditemukan
     */
    abstract public function delete(int $id): bool;

    /**
     * Memeriksa apakah record dengan ID tertentu tersedia di tabel entitas.
     *
     * @param int $id Nilai primary key yang diperiksa
     * @return bool True jika record ditemukan di database, false jika tidak
     */
    public function apakahAda(int $id): bool
    {
        return $this->ambilDataById($this->primaryKey, $id) !== null;
    }

    /**
     * Memastikan objek memiliki koneksi database aktif sebelum mengeksekusi query.
     *
     * @return mysqli Instance koneksi MySQLi yang valid
     * @throws RuntimeException Apabila koneksi database belum tersedia
     */
    protected function wajibKoneksi(): mysqli
    {
        if (!$this->db instanceof mysqli) {
            throw new RuntimeException('Koneksi database MySQLi tidak tersedia.');
        }

        return $this->db;
    }

    /**
     * Menyiapkan dan mengeksekusi Prepared Statement MySQLi secara terpusat.
     *
     * @param string $sql    Query SQL dengan placeholder '?'
     * @param string $types  String tipe parameter bind_param (mis. 'sii'), kosong jika tanpa parameter
     * @param mixed  ...$params Daftar nilai parameter yang diikat ke statement
     * @return mysqli_stmt Statement yang sudah dieksekusi (pemanggil wajib menutupnya)
     */
    protected function siapkanDanEksekusi(string $sql, string $types = '', mixed ...$params): mysqli_stmt
    {
        $koneksi = $this->wajibKoneksi();
        $stmt    = $koneksi->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * Mengambil seluruh baris dari tabel model diurutkan dari ID terbaru.
     *
     * @param string $daftarKolom Daftar kolom SQL yang dipilih
     * @return array<int, array<string, mixed>> Seluruh baris hasil query
     */
    protected function ambilSemuaData(string $daftarKolom): array
    {
        $sql  = "SELECT {$daftarKolom} FROM {$this->tabel} ORDER BY {$this->primaryKey} DESC";
        $stmt = $this->siapkanDanEksekusi($sql);

        try {
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } finally {
            $stmt->close();
        }
    }

    /**
     * Mengambil satu baris data berdasarkan nilai primary key.
     *
     * @param string $daftarKolom Daftar kolom SQL yang dipilih
     * @param int    $id          Nilai primary key target
     * @return array<string, mixed>|null Baris data asosiatif atau null jika tidak ditemukan
     */
    protected function ambilDataById(string $daftarKolom, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $sql  = "SELECT {$daftarKolom} FROM {$this->tabel} WHERE {$this->primaryKey} = ? LIMIT 1";
        $stmt = $this->siapkanDanEksekusi($sql, 'i', $id);

        try {
            $baris = $stmt->get_result()->fetch_assoc();
            return $baris !== null ? $baris : null;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Menghapus satu baris data berdasarkan nilai primary key.
     *
     * @param int $id Nilai primary key target
     * @return bool True jika ada baris yang terhapus, false jika tidak ditemukan atau ID tidak valid
     */
    protected function hapusById(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql  = "DELETE FROM {$this->tabel} WHERE {$this->primaryKey} = ?";
        $stmt = $this->siapkanDanEksekusi($sql, 'i', $id);

        try {
            return $stmt->affected_rows > 0;
        } finally {
            $stmt->close();
        }
    }
}
