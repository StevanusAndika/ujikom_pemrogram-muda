/**
 * Modul JavaScript Entitas Pengguna (views/pengguna/index.js).
 *
 * Menyediakan fungsi pembantu validasi dan konfirmasi penghapusan khusus
 * untuk modul Pengguna pada aplikasi SIMASET.
 */

(function (objekGlobal) {
    'use strict';

    const PenggunaModule = {
        /**
         * Memeriksa keabsahan data input Pengguna sebelum dikirimkan.
         *
         * @param {string} namaPengguna  Nama lengkap pengguna
         * @param {string} emailPengguna Alamat email pengguna
         * @returns {{valid: boolean, message: string}} Status keabsahan dan pesan error jika tidak valid
         */
        validate(namaPengguna, emailPengguna) {
            // Bersihkan nilai input dari spasi berlebih di awal dan akhir teks
            const namaPenggunaBersih  = String(namaPengguna || '').trim();
            const emailPenggunaBersih = String(emailPengguna || '').trim();

            // Pastikan nama pengguna terisi dan tidak melebihi batas 100 karakter
            if (!namaPenggunaBersih) {
                return { valid: false, message: 'Nama pengguna wajib diisi.' };
            }
            if (namaPenggunaBersih.length > 100) {
                return { valid: false, message: 'Nama pengguna maksimal 100 karakter.' };
            }

            // Periksa format alamat email dan batas panjang maksimal 100 karakter
            const polaEmailValid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
            if (!emailPenggunaBersih || !polaEmailValid.test(emailPenggunaBersih) || emailPenggunaBersih.length > 100) {
                return { valid: false, message: 'Format email tidak valid.' };
            }

            // Kembalikan status valid apabila seluruh aturan terpenuhi
            return { valid: true, message: '' };
        },

        /**
         * Memicu dialog konfirmasi hapus data pengguna melalui objek global SimasetApp.
         *
         * @param {number|string} idPengguna     ID pengguna yang akan dihapus
         * @param {string}        namaPengguna   Nama pengguna untuk teks konfirmasi
         * @param {string}        [urlHapus='pengguna/delete'] Endpoint penghapusan pengguna
         * @returns {void}
         */
        confirmDelete(idPengguna, namaPengguna, urlHapus = 'pengguna/delete') {
            // Pastikan utilitas global SimasetApp tersedia sebelum memanggil fungsi konfirmasi
            if (objekGlobal.SimasetApp && typeof objekGlobal.SimasetApp.confirmDelete === 'function') {
                objekGlobal.SimasetApp.confirmDelete(urlHapus, 'pengguna', String(idPengguna), namaPengguna);
            }
        }
    };

    // Daftarkan PenggunaModule pada objek global (window)
    objekGlobal.PenggunaModule = PenggunaModule;
})(window);
