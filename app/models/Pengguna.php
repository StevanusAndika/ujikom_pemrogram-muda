<?php
/**
 * Kelas Model OOP Entitas Pengguna (app/models/Pengguna.php).
 *
 * Merepresentasikan entitas tabel `pengguna` (id_pengguna, nama, email)
 * serta mengimplementasikan operasi CRUD (index, create, edit, update, delete)
 * dan pengecekan keunikan email sesuai rancangan Class Diagram SIMASET.
 */

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Model OOP untuk manajemen data akun Pengguna.
 */
class Pengguna extends BaseModel
{
    /** @var string Nama tabel pengguna pada database */
    protected string $tabel = 'pengguna';

    /** @var string Nama kolom primary key tabel pengguna */
    protected string $primaryKey = 'id_pengguna';

    /** @var int ID unik pengguna */
    private int $id_pengguna = 0;

    /** @var string Nama lengkap pengguna (maksimal 100 karakter) */
    private string $nama = '';

    /** @var string Alamat email unik pengguna (maksimal 100 karakter) */
    private string $email = '';

    /**
     * Mengisi atribut nama dan email pengguna sekaligus dengan dukungan method chaining.
     *
     * @param string $nama  Nama lengkap pengguna
     * @param string $email Alamat email pengguna
     * @return self Instance Pengguna saat ini
     */
    public function isiData(string $nama, string $email): self
    {
        $this->nama  = bersihkan($nama);
        $this->email = bersihkan($email);

        return $this;
    }

    /**
     * Mengambil ID pengguna saat ini.
     *
     * @return int ID pengguna
     */
    public function getIdPengguna(): int
    {
        return $this->id_pengguna;
    }

    /**
     * Mengambil nama pengguna saat ini.
     *
     * @return string Nama pengguna
     */
    public function getNama(): string
    {
        return $this->nama;
    }

    /**
     * Mengatur nama pengguna.
     *
     * @param string $nama Nama lengkap pengguna baru
     * @return self Instance Pengguna saat ini
     */
    public function setNama(string $nama): self
    {
        $this->nama = bersihkan($nama);
        return $this;
    }

    /**
     * Mengambil alamat email pengguna saat ini.
     *
     * @return string Email pengguna
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * Mengatur alamat email pengguna.
     *
     * @param string $email Alamat email baru
     * @return self Instance Pengguna saat ini
     */
    public function setEmail(string $email): self
    {
        $this->email = bersihkan($email);
        return $this;
    }

    /**
     * Memeriksa apakah alamat email sudah digunakan oleh pengguna lain di database.
     *
     * @param string $email          Alamat email yang diperiksa
     * @param int    $idDikecualikan ID pengguna yang dikecualikan saat update (> 0)
     * @return bool True jika email sudah terdaftar, false jika belum
     */
    public function emailSudahTerdaftar(string $email, int $idDikecualikan = 0): bool
    {
        return email_sudah_terdaftar($this->wajibKoneksi(), $email, $idDikecualikan);
    }

    /**
     * Mengambil seluruh daftar pengguna dari database diurutkan dari ID terbaru.
     *
     * @return array<int, array<string, mixed>> Daftar seluruh data pengguna
     */
    public function index(): array
    {
        return $this->ambilSemuaData('id_pengguna, nama, email');
    }

    /**
     * Menyimpan pengguna baru ke database berdasarkan nilai properti objek saat ini.
     *
     * @return bool True jika data pengguna berhasil disimpan
     */
    public function create(): bool
    {
        $stmt = $this->siapkanDanEksekusi(
            'INSERT INTO pengguna (nama, email) VALUES (?, ?)',
            'ss',
            $this->nama,
            $this->email
        );

        try {
            $this->id_pengguna = (int) $this->wajibKoneksi()->insert_id;
            return $this->id_pengguna > 0;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Mengambil detail satu pengguna berdasarkan ID dan mengisi properti objek jika ditemukan.
     *
     * @param int $id ID pengguna yang dicari
     * @return array<string, mixed>|null Data pengguna jika ditemukan, atau null jika tidak ada
     */
    public function edit(int $id): ?array
    {
        $dataPengguna = $this->ambilDataById('id_pengguna, nama, email', $id);
        if ($dataPengguna === null) {
            return null;
        }

        $this->id_pengguna = (int) $dataPengguna['id_pengguna'];
        $this->nama        = (string) $dataPengguna['nama'];
        $this->email       = (string) $dataPengguna['email'];

        return $dataPengguna;
    }

    /**
     * Memperbarui data pengguna di database berdasarkan ID target dan properti objek saat ini.
     *
     * @param int $id ID pengguna yang akan diperbarui
     * @return bool True jika data berhasil diperbarui, false jika ID tidak valid/tidak ditemukan
     */
    public function update(int $id): bool
    {
        if ($id <= 0 || !$this->apakahAda($id)) {
            return false;
        }

        $stmt = $this->siapkanDanEksekusi(
            'UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?',
            'ssi',
            $this->nama,
            $this->email,
            $id
        );

        try {
            $this->id_pengguna = $id;
            return true;
        } finally {
            $stmt->close();
        }
    }

    /**
     * Menghapus satu data pengguna dari database berdasarkan ID.
     *
     * @param int $id ID pengguna yang akan dihapus
     * @return bool True jika data berhasil dihapus, false jika tidak ditemukan
     */
    public function delete(int $id): bool
    {
        return $this->hapusById($id);
    }
}
