// Mengatur pilihan barang, riwayat, dan formulir transaksi masuk/keluar.
document.addEventListener('DOMContentLoaded', async function () {
    if (window.stockwiseAuthReady && !(await window.stockwiseAuthReady)) return;
    // Menjaga nama barang dan catatan tetap tampil sebagai tulisan biasa.
    const escapeHtml = value => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    // Menyimpan daftar terbaru yang dipakai di kedua formulir transaksi.
    const daftarBarang = [];
    // Memeriksa apakah halaman ini juga memiliki bagian barang keluar.
    const barangKeluarAktif = Boolean(document.querySelector('#keluar #btn_tambah_keluar'));
    const forms = {
        masuk: document.getElementById('form_tambah_masuk'),
        keluar: barangKeluarAktif ? document.getElementById('form_tambah_keluar') : null
    };

    // Mengambil tanggal sekarang untuk isian awal transaksi.
    function hariIni() {
        const now = new Date();
        const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
        return local.toISOString().slice(0, 10);
    }

    // Menampilkan tanggal transaksi dengan nama bulan yang mudah dibaca.
    function formatTanggal(value) {
        if (!value) return '-';
        const date = new Date(value + 'T00:00:00');
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric'
        }).format(date);
    }

    // Membuat nomor yang mudah dikenali untuk setiap transaksi.
    function kodeTransaksi(jenis, item) {
        const tanggal = String(item.tanggal || '').replace(/-/g, '').slice(2, 6);
        const nomor = String(item.id).padStart(3, '0');
        return (jenis === 'masuk' ? 'BM-' : 'BK-') + tanggal + '-' + nomor;
    }

    // Berpindah dari satu pop-up ke pop-up berikutnya.
    function switchModal(from, to) {
        const target = bootstrap.Modal.getOrCreateInstance(to);
        if (from.classList.contains('show')) {
            from.addEventListener('hidden.bs.modal', function () {
                target.show();
            }, { once: true });
            bootstrap.Modal.getOrCreateInstance(from).hide();
        } else {
            target.show();
        }
    }

    // Mengisi tanggal hari ini dan mencegah tanggal masa depan dipilih.
    function setTanggalDefault() {
        ['masuk_tanggal', 'keluar_tanggal'].forEach(function (id) {
            const input = document.getElementById(id);
            if (input) {
                input.value = hariIni();
                input.max = hariIni();
                input.required = true;
            }
        });
    }

    // Mengisi pilihan barang pada formulir transaksi.
    function isiPilihanBarang() {
        const pilihanBarang = barangKeluarAktif
            ? ['masuk_pilih_barang', 'keluar_pilih_barang']
            : ['masuk_pilih_barang'];
        pilihanBarang.forEach(function (id) {
            const select = document.getElementById(id);
            if (!select) return;
            const nilaiLama = select.value;
            select.innerHTML = '<option value="">Pilih barang</option>' + daftarBarang.map(item =>
                `<option value="${escapeHtml(item.kode_barang)}">${escapeHtml(item.kode_barang)} - ${escapeHtml(item.nama_barang)}</option>`
            ).join('');
            if (daftarBarang.some(item => item.kode_barang === nilaiLama)) {
                select.value = nilaiLama;
            }
            select.required = true;
        });
        perbaruiStokKeluar();
    }

    // Menampilkan stok tersedia dan memberi tahu jika jumlah keluar terlalu besar.
    function perbaruiStokKeluar() {
        if (!barangKeluarAktif) return;
        const select = document.getElementById('keluar_pilih_barang');
        const jumlah = document.getElementById('keluar_jumlah');
        const stokInput = document.getElementById('keluar_stok_tersedia');
        const hint = document.getElementById('keluar_jumlah_hint');
        const error = document.getElementById('keluar_jumlah_error');
        if (!select || !jumlah || !stokInput || !hint || !error) return;
        const item = daftarBarang.find(row => row.kode_barang === select.value);
        const stok = item ? Number(item.stok) : 0;

        stokInput.value = item ? stok + ' unit' : '—';
        jumlah.max = item ? String(stok) : '';
        jumlah.required = true;
        hint.textContent = item ? 'Maksimal ' + stok + ' unit' : 'Pilih barang terlebih dahulu';
        jumlah.setCustomValidity(Number(jumlah.value) > stok && jumlah.value !== ''
            ? 'Jumlah keluar melebihi stok tersedia (' + stok + ' unit).'
            : '');
        error.classList.toggle('d-none', !(jumlah.value && Number(jumlah.value) > stok));
        if (error.classList.contains('d-none')) {
            error.textContent = '';
        } else {
            error.textContent = 'Jumlah keluar melebihi stok tersedia (' + stok + ' unit).';
        }
    }

    // Mengambil daftar barang terbaru agar pilihan dan jumlah stok tetap sesuai.
    async function muatBarang() {
        const response = await fetch('api/get_barang.php');
        const result = await response.json();
        if (result.status !== 'success') {
            throw new Error(result.message || 'Gagal mengambil daftar barang.');
        }
        daftarBarang.splice(0, daftarBarang.length, ...(Array.isArray(result.data) ? result.data : []));
        isiPilihanBarang();
    }

    // Menampilkan catatan transaksi pada tabel masuk atau keluar.
    function tampilRiwayat(jenis, rows) {
        const tbody = document.getElementById('tbody_barang_' + jenis);
        if (!rows.length) {
            tbody.innerHTML = `<tr><td colspan="6" class="text-center">Belum ada transaksi barang ${jenis}.</td></tr>`;
            return;
        }
        tbody.innerHTML = rows.map(item => `
            <tr>
                <td>${escapeHtml(kodeTransaksi(jenis, item))}</td>
                <td>${escapeHtml(formatTanggal(item.tanggal))}</td>
                <td>${escapeHtml(item.kode_barang)}</td>
                <td>${escapeHtml(item.nama_barang)}</td>
                <td>${escapeHtml(item.jumlah)}</td>
                <td>${escapeHtml(item.catatan || '-')}</td>
            </tr>
        `).join('');
    }

    // Mengambil riwayat dan angka ringkas untuk jenis transaksi yang dipilih.
    async function muatRiwayat(jenis) {
        const response = await fetch('api/barang_' + jenis + '.php');
        const result = await response.json();
        if (result.status !== 'success') {
            throw new Error(result.message || 'Gagal mengambil riwayat barang ' + jenis + '.');
        }

        tampilRiwayat(jenis, Array.isArray(result.data) ? result.data : []);
        const summary = result.summary || {};
        document.getElementById(jenis + '_transaksi_bulan').textContent = summary.transaksi_bulan || 0;
        document.getElementById(jenis + '_total_unit').textContent = summary.total_unit_bulan || 0;
        document.getElementById(jenis + '_transaksi_hari').textContent = summary.transaksi_hari || 0;
    }

    // Memeriksa formulir dan menampilkan rincian sebelum transaksi disimpan.
    function siapkanKonfirmasi(jenis) {
        const form = forms[jenis];
        const select = document.getElementById(jenis + '_pilih_barang');
        const item = daftarBarang.find(row => row.kode_barang === select.value);
        const jumlahInput = document.getElementById(jenis + '_jumlah');
        const jumlah = Number(jumlahInput.value);

        if (jenis === 'keluar') perbaruiStokKeluar();
        jumlahInput.required = true;
        jumlahInput.min = '1';
        select.setCustomValidity('');
        if (!form.reportValidity()) return;
        if (!item) {
            select.setCustomValidity('Pilih barang yang terdaftar.');
            form.reportValidity();
            select.setCustomValidity('');
            return;
        }
        if (jenis === 'keluar' && jumlah > Number(item.stok)) {
            perbaruiStokKeluar();
            form.reportValidity();
            return;
        }

        document.getElementById('konfirmasi_' + jenis + '_nama').textContent = item.nama_barang;
        document.getElementById('konfirmasi_' + jenis + '_jumlah').textContent = jumlah + ' unit';

        if (jenis === 'keluar') {
            document.getElementById('konfirmasi_keluar_stok_sebelum').textContent = Number(item.stok) + ' unit';
            document.getElementById('konfirmasi_keluar_sisa').textContent = (Number(item.stok) - jumlah) + ' unit';
        } else {
            document.getElementById('konfirmasi_masuk_tanggal').textContent = formatTanggal(
                document.getElementById('masuk_tanggal').value
            );
            document.getElementById('konfirmasi_masuk_catatan').textContent =
                document.getElementById('masuk_catatan').value.trim() || '-';
        }

        switchModal(
            document.getElementById('modal_tambah_' + jenis),
            document.getElementById('modal_konfirmasi_' + jenis)
        );
    }

    // Menyimpan transaksi, lalu memuat ulang stok dan riwayat terbaru.
    async function simpanTransaksi(jenis, button) {
        const form = forms[jenis];
        const data = new FormData(form);
        button.disabled = true;

        try {
            const response = await fetch('api/barang_' + jenis + '.php', {
                method: 'POST',
                body: data
            });
            const result = await response.json();
            if (result.status !== 'success') {
                throw new Error(result.message || 'Transaksi gagal disimpan.');
            }

            form.reset();
            setTanggalDefault();
            await Promise.all([muatBarang(), muatRiwayat(jenis)]);
            switchModal(
                document.getElementById('modal_konfirmasi_' + jenis),
                document.getElementById('modal_berhasil_' + jenis)
            );
        } catch (error) {
            window.alert(error.message || 'Gagal menyimpan transaksi.');
        } finally {
            button.disabled = false;
        }
    }

    document.getElementById('masuk_pilih_barang').addEventListener('change', function () {
        this.setCustomValidity('');
    });
    const pilihBarangKeluar = document.getElementById('keluar_pilih_barang');
    if (barangKeluarAktif && pilihBarangKeluar) {
        pilihBarangKeluar.addEventListener('change', function () {
            this.setCustomValidity('');
            perbaruiStokKeluar();
        });
    }
    const jumlahKeluar = document.getElementById('keluar_jumlah');
    if (barangKeluarAktif && jumlahKeluar) jumlahKeluar.addEventListener('input', perbaruiStokKeluar);

    document.getElementById('btn_simpan_masuk').addEventListener('click', function (event) {
        event.preventDefault();
        siapkanKonfirmasi('masuk');
    });
    const tombolSimpanKeluar = document.getElementById('btn_simpan_keluar');
    if (barangKeluarAktif && tombolSimpanKeluar) {
        tombolSimpanKeluar.addEventListener('click', function (event) {
            event.preventDefault();
            siapkanKonfirmasi('keluar');
        });
    }
    document.getElementById('btn_ya_simpan_masuk').addEventListener('click', function () {
        simpanTransaksi('masuk', this);
    });
    const tombolKonfirmasiKeluar = document.getElementById('btn_ya_simpan_keluar');
    if (barangKeluarAktif && tombolKonfirmasiKeluar) {
        tombolKonfirmasiKeluar.addEventListener('click', function () {
            simpanTransaksi('keluar', this);
        });
    }

    setTanggalDefault();
    const muatData = [muatBarang(), muatRiwayat('masuk')];
    if (barangKeluarAktif) muatData.push(muatRiwayat('keluar'));
    Promise.all(muatData)
        .catch(error => window.alert(error.message || 'Gagal memuat data transaksi.'));
});
