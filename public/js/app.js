/**
 * Script Utama Aplikasi SIMASET (public/js/app.js).
 *
 * Menangani:
 * 1. Validasi formulir sisi klien untuk entitas Pengguna & Produk.
 * 2. Dialog konfirmasi penghapusan interaktif berbasis SweetAlert2 (FR-C.2, NFR-I.8).
 * 3. Kontrol buka/tutup sidebar drawer pada layar mobile & tablet.
 * 4. Filter pencarian cepat dan status stok pada tabel secara interaktif.
 */

(function () {
    'use strict';

    // Penanda ketika pengguna menekan tombol Batal/Tutup modal agar blur tidak memicu alert
    let sedangMenutupModal = false;

    /**
     * Menampilkan pesan kesalahan validasi menggunakan popup SweetAlert2 (atau alert bawaan browser).
     * Mencegah popup bertumpuk apabila dialog SweetAlert2 lain sedang tampil.
     *
     * @param {string}           pesanKesalahan     Pesan kesalahan validasi yang akan ditampilkan
     * @param {HTMLElement|null} [elemenTarget=null] Elemen input untuk difokuskan kembali setelah OK
     * @returns {void}
     */
    function showValidationError(pesanKesalahan, elemenTarget = null) {
        // Gunakan SweetAlert2 apabila library sudah dimuat dan belum ada dialog yang terbuka
        if (typeof Swal !== 'undefined') {
            if (Swal.isVisible()) {
                return;
            }
            Swal.fire({
                icon: 'error',
                title: 'Validasi Gagal',
                text: pesanKesalahan,
                confirmButtonText: 'OK',
                confirmButtonColor: '#0f172a',
                didClose: function () {
                    if (elemenTarget && typeof elemenTarget.focus === 'function') {
                        elemenTarget.focus();
                    }
                }
            });
        } else {
            alert(pesanKesalahan);
        }
    }

    /**
     * Memeriksa aturan validasi untuk satu kolom input berdasarkan atribut name-nya.
     * Digunakan bersama oleh validasi realtime (input/blur) dan validasi saat submit.
     *
     * @param {HTMLInputElement} kolomInput              Elemen input yang diperiksa
     * @param {boolean}          izinkanKosongSaatKetik  True saat pengecekan live ketika mengetik
     * @returns {string} Pesan error jika tidak valid, atau string kosong jika valid
     */
    function cekValidasiSatuKolom(kolomInput, izinkanKosongSaatKetik) {
        if (!kolomInput) {
            return '';
        }

        const namaKolom          = kolomInput.getAttribute('name') || '';
        const nilaiBersih        = kolomInput.value.trim();
        const polaFormatEmail    = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        const polaBilanganBulat  = /^-?\d+$/;

        switch (namaKolom) {
            case 'nama':
                if (!izinkanKosongSaatKetik && nilaiBersih === '') {
                    return 'Nama pengguna wajib diisi.';
                }
                if (nilaiBersih.length > 100) {
                    return 'Nama pengguna maksimal 100 karakter.';
                }
                return '';

            case 'email':
                if (!izinkanKosongSaatKetik && nilaiBersih === '') {
                    return 'Email pengguna wajib diisi.';
                }
                if (nilaiBersih !== '' && (!polaFormatEmail.test(nilaiBersih) || nilaiBersih.length > 100)) {
                    return 'Format email tidak valid (contoh: nama@domain.com).';
                }
                return '';

            case 'nama_produk':
                if (!izinkanKosongSaatKetik && nilaiBersih === '') {
                    return 'Nama produk wajib diisi.';
                }
                if (nilaiBersih.length > 100) {
                    return 'Nama produk maksimal 100 karakter.';
                }
                return '';

            case 'harga':
                if (!izinkanKosongSaatKetik && nilaiBersih === '') {
                    return 'Harga produk wajib diisi.';
                }
                if (nilaiBersih !== '' && !polaBilanganBulat.test(nilaiBersih)) {
                    return 'Harga harus berupa angka bulat.';
                }
                if (nilaiBersih !== '' && parseInt(nilaiBersih, 10) <= 0) {
                    return 'Harga produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0 atau negatif).';
                }
                return '';

            case 'stok':
                if (!izinkanKosongSaatKetik && nilaiBersih === '') {
                    return 'Stok produk wajib diisi.';
                }
                if (nilaiBersih.startsWith('-')) {
                    return 'Tidak boleh input stok dalam minus.';
                }
                if (nilaiBersih !== '' && !polaBilanganBulat.test(nilaiBersih)) {
                    return 'Stok harus berupa angka bulat.';
                }
                if (nilaiBersih !== '' && parseInt(nilaiBersih, 10) < 0) {
                    return 'Tidak boleh input stok dalam minus.';
                }
                if (nilaiBersih !== '' && parseInt(nilaiBersih, 10) === 0) {
                    return 'Stok produk wajib diisi dengan angka lebih dari 0 (tidak boleh 0).';
                }
                return '';

            default:
                return '';
        }
    }

    /**
     * Memvalidasi sekumpulan kolom input di dalam satu formulir secara berurutan.
     *
     * @param {HTMLFormElement} formulirTarget Elemen formulir yang diperiksa
     * @param {string[]}        daftarNamaKolom Daftar atribut name yang wajib diperiksa
     * @returns {boolean} True jika seluruh kolom valid, false jika ada kesalahan
     */
    function validasiDaftarKolomForm(formulirTarget, daftarNamaKolom) {
        const daftarElemenInput = daftarNamaKolom.map(function (namaKolom) {
            return formulirTarget.querySelector(`[name="${namaKolom}"]`);
        });

        // Reset tanda invalid sebelum pemeriksaan ulang
        daftarElemenInput.forEach(function (elemenInput) {
            if (elemenInput) {
                elemenInput.classList.remove('is-invalid');
            }
        });

        // Periksa setiap kolom secara berurutan; hentikan pada kesalahan pertama
        for (let indeks = 0; indeks < daftarElemenInput.length; indeks++) {
            const elemenInput = daftarElemenInput[indeks];
            const pesanError  = cekValidasiSatuKolom(elemenInput, false);

            if (pesanError !== '') {
                if (elemenInput) {
                    elemenInput.classList.add('is-invalid');
                }
                showValidationError(pesanError, elemenInput);
                return false;
            }
        }

        return true;
    }

    /**
     * Memvalidasi formulir entitas Pengguna (kolom nama dan email).
     *
     * @param {HTMLFormElement} formulirPengguna Elemen formulir pengguna yang akan diperiksa
     * @returns {boolean} True jika seluruh input valid, false jika ada kesalahan
     */
    function validatePenggunaForm(formulirPengguna) {
        return validasiDaftarKolomForm(formulirPengguna, ['nama', 'email']);
    }

    /**
     * Memvalidasi formulir entitas Produk (kolom nama_produk, harga, dan stok).
     *
     * @param {HTMLFormElement} formulirProduk Elemen formulir produk yang akan diperiksa
     * @returns {boolean} True jika seluruh input valid, false jika ada kesalahan
     */
    function validateProdukForm(formulirProduk) {
        return validasiDaftarKolomForm(formulirProduk, ['nama_produk', 'harga', 'stok']);
    }

    /**
     * Menampilkan dialog konfirmasi SweetAlert2 sebelum mengirimkan form hapus data (FR-C.2).
     *
     * @param {string} urlPenghapusan Endpoint tujuan untuk proses penghapusan entitas
     * @param {string} namaEntitas    Jenis entitas ('pengguna' atau 'produk')
     * @param {string} idRecord       ID record yang akan dihapus
     * @param {string} labelRecord    Nama atau label record agar konfirmasi lebih informatif
     * @returns {void}
     */
    function confirmDelete(urlPenghapusan, namaEntitas, idRecord, labelRecord) {
        // Ambil elemen form POST tersembunyi global beserta input ID targetnya
        const formulirHapusGlobal = document.getElementById('formDeleteGlobal');
        const inputIdHapus        = document.getElementById('deleteIdInput');

        // Hentikan proses jika elemen form global atau URL tujuan tidak ditemukan
        if (!formulirHapusGlobal || !inputIdHapus || !urlPenghapusan) {
            return;
        }

        // Susun label entitas dan nama data yang mudah dibaca pada teks konfirmasi
        const labelEntitas      = namaEntitas === 'pengguna' ? 'pengguna' : 'produk';
        const labelTampilanData = labelRecord ? `"${labelRecord}"` : `#${idRecord}`;

        // Jika SweetAlert2 tidak tersedia, gunakan dialog konfirmasi bawaan browser sebagai cadangan
        if (typeof Swal === 'undefined') {
            if (window.confirm(`Yakin ingin menghapus ${labelEntitas} ${labelTampilanData}?`)) {
                formulirHapusGlobal.action = urlPenghapusan;
                inputIdHapus.value         = idRecord;
                formulirHapusGlobal.submit();
            }
            return;
        }

        // Tampilkan dialog konfirmasi interaktif SweetAlert2 sebelum mengeksekusi penghapusan
        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: `Apakah Anda yakin ingin menghapus data ${labelEntitas} ${labelTampilanData}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
            reverseButtons: true
        }).then(function (hasilKonfirmasi) {
            // Kirim form POST penghapusan hanya jika pengguna menekan tombol konfirmasi
            if (hasilKonfirmasi.isConfirmed) {
                formulirHapusGlobal.action = urlPenghapusan;
                inputIdHapus.value         = idRecord;
                formulirHapusGlobal.submit();
            }
        });
    }

    /**
     * Menginisialisasi interaksi buka/tutup drawer sidebar pada layar mobile dan tablet.
     *
     * @returns {void}
     */
    function initSidebarDrawer() {
        const elemenSidebar  = document.getElementById('simasetSidebar');
        const elemenBackdrop = document.getElementById('simasetSidebarBackdrop');
        const tombolBuka     = document.getElementById('btnBukaSidebar');
        const tombolTutup    = document.getElementById('btnTutupSidebar');

        // Lewati inisialisasi apabila elemen sidebar tidak ada pada halaman saat ini
        if (!elemenSidebar || !elemenBackdrop) {
            return;
        }

        /**
         * Membuka atau menutup drawer sidebar beserta backdrop overlay-nya.
         *
         * @param {boolean} harusTerbuka True untuk membuka drawer, false untuk menutup
         * @returns {void}
         */
        function aturStatusDrawer(harusTerbuka) {
            elemenSidebar.classList.toggle('is-open', harusTerbuka);
            elemenBackdrop.classList.toggle('is-visible', harusTerbuka);
        }

        // Pasang event klik pada tombol buka, tombol tutup, dan area backdrop
        if (tombolBuka) {
            tombolBuka.addEventListener('click', function () {
                aturStatusDrawer(true);
            });
        }
        if (tombolTutup) {
            tombolTutup.addEventListener('click', function () {
                aturStatusDrawer(false);
            });
        }
        elemenBackdrop.addEventListener('click', function () {
            aturStatusDrawer(false);
        });
    }

    /**
     * Menginisialisasi filter pencarian cepat dan pagination (5 data/halaman)
     * untuk tabel Data Pengguna dan Data Produk secara terpadu.
     *
     * @returns {void}
     */
    function initFilterDanPaginationTabel() {
        const BATAS_DATA_PER_HALAMAN = 5;

        const inputKataKunci     = document.getElementById('filterKataKunci');
        const tombolHapusCari    = document.getElementById('btnHapusPencarian');
        const selectStatusStok   = document.getElementById('filterStatusStok');
        const tombolFilter       = document.getElementById('btnTerapkanFilter');
        const tombolReset        = document.getElementById('btnResetFilter');

        /**
         * Menampilkan atau menyembunyikan tombol silang (x) di pojok kanan input pencarian
         * berdasarkan ada tidaknya teks di dalam kolom pencarian.
         *
         * @returns {void}
         */
        function perbaruiVisibilitasTombolHapusCari() {
            if (!inputKataKunci || !tombolHapusCari) {
                return;
            }
            const adaIsiPencarian = inputKataKunci.value.length > 0;
            tombolHapusCari.classList.toggle('d-none', !adaIsiPencarian);
        }

        // Menyimpan nomor halaman aktif masing-masing tabel agar tetap independen
        const statusHalamanTabel = {
            pengguna: 1,
            produk: 1
        };

        /**
         * Membangun tombol-tombol navigasi pagination Bootstrap pada elemen <ul> target.
         * Pagination hanya ditampilkan apabila total data cocok lebih dari 5 baris.
         *
         * @param {HTMLElement} elemenPagination   Elemen <ul> penampung pagination
         * @param {number}      halamanAktif       Halaman aktif saat ini
         * @param {number}      totalHalaman       Jumlah total halaman
         * @param {Function}    onPindahHalaman    Callback ketika tombol halaman diklik
         * @returns {void}
         */
        function renderTombolPagination(elemenPagination, halamanAktif, totalHalaman, onPindahHalaman) {
            if (!elemenPagination) {
                return;
            }

            // Sembunyikan pagination apabila seluruh data muat dalam 1 halaman (<= 5 data)
            if (totalHalaman <= 1) {
                elemenPagination.innerHTML = '';
                elemenPagination.classList.add('d-none');
                return;
            }

            elemenPagination.classList.remove('d-none');
            elemenPagination.innerHTML = '';

            /**
             * Membuat satu item <li> tombol halaman pagination.
             *
             * @param {string}   labelTombol  Teks atau ikon HTML tombol
             * @param {number}   halamanTarget Nomor halaman tujuan
             * @param {boolean}  nonaktif     Apakah tombol dalam status disabled
             * @param {boolean}  aktif        Apakah tombol merupakan halaman aktif
             * @returns {HTMLLIElement} Elemen list item pagination
             */
            function buatItemHalaman(labelTombol, halamanTarget, nonaktif, aktif) {
                const itemLi   = document.createElement('li');
                itemLi.className = 'page-item' + (nonaktif ? ' disabled' : '') + (aktif ? ' active' : '');

                const tombolA  = document.createElement('button');
                tombolA.type   = 'button';
                tombolA.className = 'page-link';
                tombolA.innerHTML = labelTombol;

                if (!nonaktif && !aktif) {
                    tombolA.addEventListener('click', function () {
                        onPindahHalaman(halamanTarget);
                    });
                }

                itemLi.appendChild(tombolA);
                return itemLi;
            }

            // Tombol navigasi ke halaman sebelumnya
            elemenPagination.appendChild(
                buatItemHalaman('&laquo;', halamanAktif - 1, halamanAktif <= 1, false)
            );

            // Susun daftar nomor halaman ringkas (tampilkan elipsis '...' jika total halaman > 7)
            const daftarNomorTampil = [];
            for (let nomorHalaman = 1; nomorHalaman <= totalHalaman; nomorHalaman++) {
                const apakahTepiAtauSekitar =
                    nomorHalaman === 1 ||
                    nomorHalaman === totalHalaman ||
                    Math.abs(nomorHalaman - halamanAktif) <= 1;

                if (totalHalaman <= 7 || apakahTepiAtauSekitar) {
                    daftarNomorTampil.push(nomorHalaman);
                } else if (daftarNomorTampil[daftarNomorTampil.length - 1] !== '...') {
                    daftarNomorTampil.push('...');
                }
            }

            // Render tombol angka halaman dan elipsis pemisah
            daftarNomorTampil.forEach(function (itemNomor) {
                if (itemNomor === '...') {
                    elemenPagination.appendChild(buatItemHalaman('...', 0, true, false));
                } else {
                    elemenPagination.appendChild(
                        buatItemHalaman(String(itemNomor), itemNomor, false, itemNomor === halamanAktif)
                    );
                }
            });

            // Tombol navigasi ke halaman berikutnya
            elemenPagination.appendChild(
                buatItemHalaman('&raquo;', halamanAktif + 1, halamanAktif >= totalHalaman, false)
            );
        }

        /**
         * Menyaring baris satu tabel, memotong data per 5 baris sesuai halaman aktif,
         * memperbarui info pojok kiri bawah, dan merender kontrol pagination.
         *
         * @param {Object} konfigurasi Konfigurasi selektor dan aturan filter tabel
         * @returns {void}
         */
        function prosesSatuTabel(konfigurasi) {
            const daftarSemuaBaris = Array.from(document.querySelectorAll(konfigurasi.selektorBaris));
            const elemenEmptyFilter = document.getElementById(konfigurasi.idEmptyFilter);
            const elemenInfoJumlah  = document.getElementById(konfigurasi.idInfoJumlah);
            const elemenPagination  = document.getElementById(konfigurasi.idPagination);

            // Lewati proses apabila tabel terkait tidak ada pada halaman yang sedang dibuka
            if (!elemenInfoJumlah && daftarSemuaBaris.length === 0) {
                return;
            }

            const kataKunciBersih = inputKataKunci ? inputKataKunci.value.trim().toLowerCase() : '';
            const statusStok      = selectStatusStok ? selectStatusStok.value : 'semua';

            // Saring seluruh baris berdasarkan kata kunci dan kondisi tambahan (jika ada)
            const daftarBarisCocok = daftarSemuaBaris.filter(function (barisData) {
                const teksPencarian  = barisData.getAttribute('data-search') || '';
                const cocokKataKunci = kataKunciBersih === '' || teksPencarian.includes(kataKunciBersih);

                if (!cocokKataKunci) {
                    return false;
                }

                if (typeof konfigurasi.cekFilterTambahan === 'function') {
                    return konfigurasi.cekFilterTambahan(barisData, statusStok);
                }

                return true;
            });

            // Hitung total halaman berdasarkan hasil filter dan koreksi halaman aktif agar tetap valid
            const totalDataSemua = daftarSemuaBaris.length;
            const totalDataCocok = daftarBarisCocok.length;
            const totalHalaman   = Math.max(1, Math.ceil(totalDataCocok / BATAS_DATA_PER_HALAMAN));
            let halamanSaatIni   = statusHalamanTabel[konfigurasi.kunciState] || 1;

            if (halamanSaatIni > totalHalaman) {
                halamanSaatIni = totalHalaman;
                statusHalamanTabel[konfigurasi.kunciState] = halamanSaatIni;
            }

            // Sembunyikan seluruh baris terlebih dahulu, lalu tampilkan hanya irisan halaman aktif
            daftarSemuaBaris.forEach(function (barisData) {
                barisData.classList.add('d-none');
            });

            const indeksAwal       = (halamanSaatIni - 1) * BATAS_DATA_PER_HALAMAN;
            const indeksAkhir      = indeksAwal + BATAS_DATA_PER_HALAMAN;
            const barisHalamanIni  = daftarBarisCocok.slice(indeksAwal, indeksAkhir);

            barisHalamanIni.forEach(function (barisData, posisiDalamHalaman) {
                barisData.classList.remove('d-none');

                // Perbarui nomor urut kolom pertama agar selalu berurutan (1, 2, 3, ...)
                if (barisData.cells && barisData.cells.length > 0) {
                    barisData.cells[0].textContent = String(indeksAwal + posisiDalamHalaman + 1);
                }
            });

            // Tampilkan baris pesan kosong filter apabila total data cocok bernilai 0
            if (elemenEmptyFilter) {
                elemenEmptyFilter.classList.toggle('d-none', totalDataCocok > 0);
            }

            // Perbarui teks ringkasan di pojok kiri bawah tabel ("Menampilkan X data dari total Y data")
            if (elemenInfoJumlah) {
                elemenInfoJumlah.innerHTML =
                    `Menampilkan <strong class="text-dark">${barisHalamanIni.length}</strong> data ` +
                    `dari total <strong class="text-dark">${totalDataSemua}</strong> data`;
            }

            // Render pagination di pojok kanan bawah hanya jika data yang lolos filter > 5
            renderTombolPagination(
                elemenPagination,
                halamanSaatIni,
                totalDataCocok > BATAS_DATA_PER_HALAMAN ? totalHalaman : 1,
                function (halamanBaru) {
                    statusHalamanTabel[konfigurasi.kunciState] = halamanBaru;
                    prosesSatuTabel(konfigurasi);
                }
            );
        }

        // Definisi konfigurasi untuk tabel Pengguna dan tabel Produk
        const daftarKonfigurasiTabel = [
            {
                kunciState: 'pengguna',
                selektorBaris: '.simaset-row-pengguna',
                idEmptyFilter: 'emptyFilterPengguna',
                idInfoJumlah: 'infoJumlahDataPengguna',
                idPagination: 'paginationPengguna'
            },
            {
                kunciState: 'produk',
                selektorBaris: '.simaset-row-produk',
                idEmptyFilter: 'emptyFilterProduk',
                idInfoJumlah: 'infoJumlahDataProduk',
                idPagination: 'paginationProduk',
                cekFilterTambahan: function (barisProduk, statusStok) {
                    const nilaiStok = parseInt(barisProduk.getAttribute('data-stok') || '0', 10);
                    if (statusStok === 'aman') {
                        return nilaiStok > 5;
                    }
                    if (statusStok === 'menipis') {
                        return nilaiStok < 5;
                    }
                    return true;
                }
            }
        ];

        /**
         * Menjalankan penyaringan dan merender ulang pagination untuk seluruh tabel di halaman aktif.
         *
         * @param {boolean} resetKeHalamanSatu True untuk kembali ke halaman 1 saat filter berubah
         * @returns {void}
         */
        function terapkanPenyaringan(resetKeHalamanSatu) {
            if (resetKeHalamanSatu) {
                statusHalamanTabel.pengguna = 1;
                statusHalamanTabel.produk   = 1;
            }
            daftarKonfigurasiTabel.forEach(prosesSatuTabel);
        }

        // Jalankan pagination awal dan sinkronkan visibilitas tombol hapus pencarian
        terapkanPenyaringan(false);
        perbaruiVisibilitasTombolHapusCari();

        // Pasang listener filter pencarian & status stok apabila form filter tersedia di halaman
        if (inputKataKunci) {
            inputKataKunci.addEventListener('input', function () {
                perbaruiVisibilitasTombolHapusCari();
                terapkanPenyaringan(true);
            });
        }
        if (tombolHapusCari) {
            tombolHapusCari.addEventListener('click', function () {
                if (inputKataKunci) {
                    inputKataKunci.value = '';
                    inputKataKunci.focus();
                }
                perbaruiVisibilitasTombolHapusCari();
                terapkanPenyaringan(true);
            });
        }
        if (selectStatusStok) {
            selectStatusStok.addEventListener('change', function () {
                terapkanPenyaringan(true);
            });
        }
        if (tombolFilter) {
            tombolFilter.addEventListener('click', function () {
                terapkanPenyaringan(true);
            });
        }
        if (tombolReset) {
            tombolReset.addEventListener('click', function () {
                if (inputKataKunci) inputKataKunci.value = '';
                if (selectStatusStok) selectStatusStok.value = 'semua';
                perbaruiVisibilitasTombolHapusCari();
                terapkanPenyaringan(true);
            });
        }
    }

    /**
     * Menginisialisasi penunjuk hari, tanggal, bulan, tahun dalam Bahasa Indonesia
     * serta jam berjalan realtime setiap detik di pojok kanan topbar.
     *
     * @returns {void}
     */
    function initJamTanggalRealtime() {
        const elemenTanggal = document.getElementById('teksTanggalIndonesia');
        const elemenJam     = document.getElementById('teksJamRealtime');

        // Hentikan inisialisasi apabila elemen widget waktu tidak ditemukan di halaman
        if (!elemenTanggal || !elemenJam) {
            return;
        }

        // Daftar nama hari dan bulan baku dalam Bahasa Indonesia
        const daftarNamaHari = [
            'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'
        ];
        const daftarNamaBulan = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        /**
         * Membaca waktu sistem terbaru dan memperbarui teks tanggal & jam di DOM.
         *
         * @returns {void}
         */
        function perbaruiWaktuSaatIni() {
            const waktuSekarang   = new Date();
            const namaHari        = daftarNamaHari[waktuSekarang.getDay()];
            const tanggalDuaDigit = String(waktuSekarang.getDate()).padStart(2, '0');
            const namaBulan       = daftarNamaBulan[waktuSekarang.getMonth()];
            const tahunPenuh      = waktuSekarang.getFullYear();

            const jamDuaDigit   = String(waktuSekarang.getHours()).padStart(2, '0');
            const menitDuaDigit = String(waktuSekarang.getMinutes()).padStart(2, '0');
            const detikDuaDigit = String(waktuSekarang.getSeconds()).padStart(2, '0');

            // Tampilkan tanggal lengkap berbahasa Indonesia dan jam format 24 jam (JJ:MM:DD)
            elemenTanggal.textContent = `${namaHari}, ${tanggalDuaDigit} ${namaBulan} ${tahunPenuh}`;
            elemenJam.textContent     = `${jamDuaDigit}:${menitDuaDigit}:${detikDuaDigit}`;
        }

        // Perbarui tampilan segera saat halaman selesai dimuat, lalu ulangi setiap 1 detik
        perbaruiWaktuSaatIni();
        setInterval(perbaruiWaktuSaatIni, 1000);
    }

    /**
     * Mengisi data baris ke dalam modal pop-up Edit Pengguna & Edit Produk
     * secara otomatis ketika tombol Edit pada tabel diklik.
     *
     * @returns {void}
     */
    function initModalEditEntitas() {
        const modalEditPengguna = document.getElementById('modalEditPengguna');
        const modalEditProduk   = document.getElementById('modalEditProduk');

        // Isi kolom modal Edit Pengguna dari atribut data-* tombol yang diklik
        if (modalEditPengguna) {
            modalEditPengguna.addEventListener('show.bs.modal', function (eventModal) {
                const tombolPemicu = eventModal.relatedTarget;
                if (!tombolPemicu) {
                    return;
                }

                const idPengguna    = tombolPemicu.getAttribute('data-id') || '';
                const namaPengguna  = tombolPemicu.getAttribute('data-nama') || '';
                const emailPengguna = tombolPemicu.getAttribute('data-email') || '';

                const inputId    = document.getElementById('edit_pengguna_id');
                const inputNama  = document.getElementById('edit_pengguna_nama');
                const inputEmail = document.getElementById('edit_pengguna_email');
                const labelId    = document.getElementById('modalEditPenggunaIdLabel');

                if (inputId) inputId.value = idPengguna;
                if (inputNama) {
                    inputNama.value = namaPengguna;
                    inputNama.classList.remove('is-invalid');
                }
                if (inputEmail) {
                    inputEmail.value = emailPengguna;
                    inputEmail.classList.remove('is-invalid');
                }
                if (labelId) labelId.textContent = idPengguna ? `#${idPengguna}` : '';
            });
        }

        // Isi kolom modal Edit Produk dari atribut data-* tombol yang diklik
        if (modalEditProduk) {
            modalEditProduk.addEventListener('show.bs.modal', function (eventModal) {
                const tombolPemicu = eventModal.relatedTarget;
                if (!tombolPemicu) {
                    return;
                }

                const idProduk    = tombolPemicu.getAttribute('data-id') || '';
                const namaProduk  = tombolPemicu.getAttribute('data-nama') || '';
                const hargaProduk = tombolPemicu.getAttribute('data-harga') || '';
                const stokProduk  = tombolPemicu.getAttribute('data-stok') || '';

                const inputId    = document.getElementById('edit_produk_id');
                const inputNama  = document.getElementById('edit_produk_nama');
                const inputHarga = document.getElementById('edit_produk_harga');
                const inputStok  = document.getElementById('edit_produk_stok');
                const labelId    = document.getElementById('modalEditProdukIdLabel');

                if (inputId) inputId.value = idProduk;
                if (inputNama) {
                    inputNama.value = namaProduk;
                    inputNama.classList.remove('is-invalid');
                }
                if (inputHarga) {
                    inputHarga.value = hargaProduk;
                    inputHarga.classList.remove('is-invalid');
                }
                if (inputStok) {
                    inputStok.value = stokProduk;
                    inputStok.classList.remove('is-invalid');
                }
                if (labelId) labelId.textContent = idProduk ? `#${idProduk}` : '';
            });
        }
    }

    // Daftarkan seluruh event listener setelah struktur DOM halaman selesai dimuat
    document.addEventListener('DOMContentLoaded', function () {
        // Inisialisasi navigasi drawer mobile, filter + pagination tabel, jam realtime, dan modal edit
        initSidebarDrawer();
        initFilterDanPaginationTabel();
        initJamTanggalRealtime();
        initModalEditEntitas();

        // Tandai saat tombol tutup/batal modal ditekan agar event blur tidak memunculkan alert
        document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(function (tombolTutupModal) {
            tombolTutupModal.addEventListener('mousedown', function () {
                sedangMenutupModal = true;
            });
        });

        document.querySelectorAll('.modal').forEach(function (elemenModal) {
            elemenModal.addEventListener('hidden.bs.modal', function () {
                sedangMenutupModal = false;
                // Bersihkan status error ketika modal ditutup
                elemenModal.querySelectorAll('.is-invalid').forEach(function (elemenInvalid) {
                    elemenInvalid.classList.remove('is-invalid');
                });
            });
        });

        // Pasang validasi submit serta validasi realtime (sebelum klik simpan/update) pada setiap form SIMASET
        document.querySelectorAll('form.simaset-form').forEach(function (formulirAktif) {
            formulirAktif.addEventListener('submit', function (eventSubmit) {
                const tipeValidasiForm = formulirAktif.getAttribute('data-validate');
                let apakahFormValid    = true;

                // Jalankan fungsi validasi sesuai entitas target pada atribut data-validate
                if (tipeValidasiForm === 'pengguna') {
                    apakahFormValid = validatePenggunaForm(formulirAktif);
                } else if (tipeValidasiForm === 'produk') {
                    apakahFormValid = validateProdukForm(formulirAktif);
                }

                // Batalkan pengiriman form ke server apabila validasi sisi klien gagal
                if (!apakahFormValid) {
                    eventSubmit.preventDefault();
                    eventSubmit.stopPropagation();
                }
            });

            // Pasang validasi realtime pada setiap input (selain input hidden)
            formulirAktif.querySelectorAll('input:not([type="hidden"])').forEach(function (kolomInput) {
                const namaKolom        = kolomInput.getAttribute('name') || '';
                let timerDebounceEmail = null;

                // Bersihkan timer debounce apabila modal tempat input berada ditutup
                const modalInduk = kolomInput.closest('.modal');
                if (modalInduk) {
                    modalInduk.addEventListener('hide.bs.modal', function () {
                        if (timerDebounceEmail) {
                            clearTimeout(timerDebounceEmail);
                            timerDebounceEmail = null;
                        }
                    });
                }

                // Cek ketidaksesuaian langsung saat pengguna mengetik
                kolomInput.addEventListener('input', function () {
                    kolomInput.classList.remove('is-invalid');

                    if (timerDebounceEmail) {
                        clearTimeout(timerDebounceEmail);
                        timerDebounceEmail = null;
                    }

                    // Untuk harga, stok, nama, dan nama_produk: tampilkan alert seketika jika format/nilai salah
                    if (namaKolom !== 'email') {
                        const pesanErrorKetik = cekValidasiSatuKolom(kolomInput, true);
                        if (pesanErrorKetik !== '') {
                            kolomInput.classList.add('is-invalid');
                            showValidationError(pesanErrorKetik, kolomInput);
                        }
                        return;
                    }

                    // Untuk email: tampilkan langsung jika ada spasi / >100 karakter, atau tunda 900ms saat selesai mengetik
                    const nilaiEmail = kolomInput.value.trim();
                    if (/\s/.test(kolomInput.value) || nilaiEmail.length > 100) {
                        kolomInput.classList.add('is-invalid');
                        showValidationError('Format email tidak valid (contoh: nama@domain.com).', kolomInput);
                    } else if (nilaiEmail !== '') {
                        timerDebounceEmail = setTimeout(function () {
                            if (sedangMenutupModal || document.activeElement !== kolomInput) {
                                return;
                            }
                            const pesanErrorEmail = cekValidasiSatuKolom(kolomInput, true);
                            if (pesanErrorEmail !== '') {
                                kolomInput.classList.add('is-invalid');
                                showValidationError(pesanErrorEmail, kolomInput);
                            }
                        }, 900);
                    }
                });

                // Cek validasi penuh (termasuk kolom kosong) saat pengguna berpindah dari kolom (blur)
                kolomInput.addEventListener('blur', function (eventBlur) {
                    if (timerDebounceEmail) {
                        clearTimeout(timerDebounceEmail);
                        timerDebounceEmail = null;
                    }

                    // Jangan tampilkan alert jika modal sedang ditutup atau SweetAlert2 lain sedang aktif
                    if (sedangMenutupModal || (typeof Swal !== 'undefined' && Swal.isVisible())) {
                        return;
                    }

                    // Jangan gandakan alert jika fokus pindah langsung ke tombol Batal/Tutup atau tombol Submit
                    const targetFokusBerikutnya = eventBlur.relatedTarget;
                    if (targetFokusBerikutnya && (
                        targetFokusBerikutnya.hasAttribute('data-bs-dismiss') ||
                        targetFokusBerikutnya.type === 'submit'
                    )) {
                        return;
                    }

                    const pesanErrorBlur = cekValidasiSatuKolom(kolomInput, false);
                    if (pesanErrorBlur !== '') {
                        kolomInput.classList.add('is-invalid');
                        showValidationError(pesanErrorBlur, kolomInput);
                    }
                });
            });
        });

        // Pasang event listener konfirmasi penghapusan pada seluruh tombol Hapus di tabel
        document.querySelectorAll('.btn-delete-item').forEach(function (tombolHapus) {
            tombolHapus.addEventListener('click', function () {
                const urlTargetHapus   = tombolHapus.getAttribute('data-delete-url') || '';
                const namaTabelEntitas = tombolHapus.getAttribute('data-table') || '';
                const idDataTarget     = tombolHapus.getAttribute('data-id') || '';
                const labelDataTarget  = tombolHapus.getAttribute('data-label') || '';

                // Panggil dialog konfirmasi penghapusan dengan metadata dari atribut data-* tombol
                confirmDelete(urlTargetHapus, namaTabelEntitas, idDataTarget, labelDataTarget);
            });
        });
    });

    // Ekspos fungsi utilitas ke objek global window agar dapat digunakan modul view spesifik
    window.SimasetApp = {
        confirmDelete: confirmDelete,
        validatePenggunaForm: validatePenggunaForm,
        validateProdukForm: validateProdukForm
    };
})();
