/**
 * Modul JavaScript Entitas Produk (views/produk/index.js).
 *
 * Menyediakan fungsi pembantu validasi dan konfirmasi penghapusan khusus
 * untuk modul Produk pada aplikasi SIMASET.
 */

(function (objekGlobal) {
    'use strict';

    const ProdukModule = {
        /**
         * Memeriksa keabsahan data input Produk sebelum dikirimkan.
         *
         * @param {string}        namaProduk  Nama produk
         * @param {string|number} hargaProduk Harga produk (bilangan bulat > 0)
         * @param {string|number} stokProduk  Stok produk (bilangan bulat > 0)
         * @returns {{valid: boolean, message: string}} Status keabsahan dan pesan error jika tidak valid
         */
        validate(namaProduk, hargaProduk, stokProduk) {
            // Bersihkan seluruh input dari spasi berlebih sebelum diperiksa
            const namaProdukBersih  = String(namaProduk || '').trim();
            const hargaProdukBersih = String(hargaProduk ?? '').trim();
            const stokProdukBersih  = String(stokProduk ?? '').trim();
            const polaBilanganBulat = /^-?\d+$/;

            // Validasi nama produk: wajib diisi dan maksimal 100 karakter
            if (!namaProdukBersih) {
                return { valid: false, message: 'Nama produk wajib diisi.' };
            }
            if (namaProdukBersih.length > 100) {
                return { valid: false, message: 'Nama produk maksimal 100 karakter.' };
            }

            // Validasi harga produk: wajib diisi, bilangan bulat, dan lebih besar dari 0
            if (!hargaProdukBersih) {
                return { valid: false, message: 'Harga produk wajib diisi.' };
            }
            if (!polaBilanganBulat.test(hargaProdukBersih)) {
                return { valid: false, message: 'Harga harus berupa angka bulat.' };
            }
            if (parseInt(hargaProdukBersih, 10) <= 0) {
                return {
                    valid: false,
                    message: 'Harga produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0 atau negatif).'
                };
            }

            // Validasi stok produk: wajib diisi, bilangan bulat, dan lebih besar dari 0
            if (!stokProdukBersih) {
                return { valid: false, message: 'Stok produk wajib diisi.' };
            }
            if (!polaBilanganBulat.test(stokProdukBersih)) {
                return { valid: false, message: 'Stok harus berupa angka bulat.' };
            }
            if (parseInt(stokProdukBersih, 10) < 0) {
                return {
                    valid: false,
                    message: 'Tidak boleh input stok dalam minus.'
                };
            }
            if (parseInt(stokProdukBersih, 10) === 0) {
                return {
                    valid: false,
                    message: 'Stok produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0).'
                };
            }

            // Kembalikan status valid apabila seluruh aturan terpenuhi
            return { valid: true, message: '' };
        },

        /**
         * Memicu dialog konfirmasi hapus data produk melalui objek global SimasetApp.
         *
         * @param {number|string} idProduk     ID produk yang akan dihapus
         * @param {string}        namaProduk   Nama produk untuk teks konfirmasi
         * @param {string}        [urlHapus='produk/delete'] Endpoint penghapusan produk
         * @returns {void}
         */
        confirmDelete(idProduk, namaProduk, urlHapus = 'produk/delete') {
            // Pastikan utilitas global SimasetApp tersedia sebelum memanggil fungsi konfirmasi
            if (objekGlobal.SimasetApp && typeof objekGlobal.SimasetApp.confirmDelete === 'function') {
                objekGlobal.SimasetApp.confirmDelete(urlHapus, 'produk', String(idProduk), namaProduk);
            }
        }
    };

    // Daftarkan ProdukModule pada objek global (window)
    objekGlobal.ProdukModule = ProdukModule;
})(window);
