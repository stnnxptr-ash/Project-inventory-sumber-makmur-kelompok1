// Mengatur pilihan laporan, memuat data, dan membuka dialog cetak.
document.addEventListener('DOMContentLoaded', async function () {
    if (window.stockwiseAuthReady && !(await window.stockwiseAuthReady)) return;
    const form = document.getElementById('form_filter_laporan');
    const inputMulai = document.getElementById('tanggal_mulai');
    const inputAkhir = document.getElementById('tanggal_akhir');
    const kategori = document.getElementById('kategori_laporan');
    const tbody = document.getElementById('tbody_laporan');
    const tombolCetak = document.getElementById('btn_ya_cetak');
    const tombolBukaCetak = document.getElementById('btn_cetak_laporan');

    // Menjaga nama barang dari database tetap tampil sebagai tulisan biasa.
    const escapeHtml = value => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    // Mengambil tanggal hari ini agar pilihan laporan punya nilai awal yang sesuai.
    function hariIni() {
        const now = new Date();
        const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
        return local.toISOString().slice(0, 10);
    }

    // Mengubah tanggal menjadi tulisan yang lebih mudah dibaca.
    function formatTanggal(value) {
        return new Intl.DateTimeFormat('id-ID', {
            day: 'numeric', month: 'long', year: 'numeric'
        }).format(new Date(value + 'T00:00:00'));
    }

    // Mengisi tabel dengan hasil laporan atau pesan jika hasilnya kosong.
    function tampilBaris(rows) {
        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center">Tidak ada barang untuk filter ini.</td></tr>';
            return;
        }
        tbody.innerHTML = rows.map(item => `
            <tr>
                <td>${escapeHtml(item.kode_barang)}</td>
                <td>${escapeHtml(item.nama_barang)}</td>
                <td>${escapeHtml(item.nama_kategori)}</td>
                <td>${escapeHtml(item.stok_awal)}</td>
                <td>${escapeHtml(item.masuk)}</td>
                <td>${escapeHtml(item.keluar)}</td>
                <td>${escapeHtml(item.stok_akhir)}</td>
                <td><span class="badge-status ${escapeHtml(item.status.kelas)}">${escapeHtml(item.status.label)}</span></td>
            </tr>
        `).join('');
    }

    // Menyiapkan judul dan keterangan yang ikut muncul pada hasil cetak.
    function setTeksCetak() {
        const kategoriLabel = kategori.value || 'semua kategori';
        const heading = document.getElementById('print_report_heading');
        if (heading) {
            heading.textContent = 'STOCKWISE - Laporan Persediaan - ' +
                formatTanggal(inputMulai.value) + ' sampai ' + formatTanggal(inputAkhir.value) +
                ' - ' + kategoriLabel;
        }
        document.querySelector('#modal_cetak_laporan .sw-modal-text').textContent =
            'Laporan persediaan ' + formatTanggal(inputMulai.value) + ' sampai ' +
            formatTanggal(inputAkhir.value) + ', ' + kategoriLabel + ', siap dicetak.';
    }

    // Meminta laporan sesuai tanggal/kategori lalu memperbarui angka dan tabel.
    async function muatLaporan() {
        if (!form.reportValidity()) return;
        if (inputMulai.value > inputAkhir.value) {
            inputAkhir.setCustomValidity('Tanggal akhir harus sama atau setelah tanggal mulai.');
            form.reportValidity();
            inputAkhir.setCustomValidity('');
            return;
        }

        const params = new URLSearchParams({
            tanggal_mulai: inputMulai.value,
            tanggal_akhir: inputAkhir.value,
            kategori: kategori.value
        });
        const tombolFilter = document.getElementById('btn_terapkan_filter');
        tombolFilter.disabled = true;
        tombolBukaCetak.disabled = true;
        try {
            const response = await fetch('api/get_laporan.php?' + params.toString());
            const result = await response.json();
            if (result.status !== 'success') {
                throw new Error(result.message || 'Gagal mengambil laporan.');
            }

            tampilBaris(Array.isArray(result.data) ? result.data : []);
            document.getElementById('laporan_total_masuk').textContent = result.summary.masuk.total_unit;
            document.getElementById('laporan_transaksi_masuk').textContent = result.summary.masuk.transaksi;
            document.getElementById('laporan_total_keluar').textContent = result.summary.keluar.total_unit;
            document.getElementById('laporan_transaksi_keluar').textContent = result.summary.keluar.transaksi;
            setTeksCetak();
            tombolBukaCetak.disabled = false;
        } catch (error) {
            window.alert(error.message || 'Gagal memuat laporan.');
        } finally {
            tombolFilter.disabled = false;
        }
    }

    // Memulai laporan dari awal bulan sampai hari ini.
    const today = hariIni();
    inputMulai.value = today.slice(0, 7) + '-01';
    inputMulai.max = today;
    inputAkhir.value = today;
    inputAkhir.max = today;
    inputAkhir.min = inputMulai.value;

    // Menjaga rentang tanggal tetap masuk akal saat pilihan diubah.
    inputMulai.addEventListener('change', function () {
        inputAkhir.min = inputMulai.value;
        tombolBukaCetak.disabled = true;
    });
    inputAkhir.addEventListener('change', function () {
        inputMulai.max = inputAkhir.value || today;
        tombolBukaCetak.disabled = true;
    });
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        muatLaporan();
    });
    kategori.addEventListener('change', function () {
        tombolBukaCetak.disabled = true;
        muatLaporan();
    });
    // Menutup pop-up lalu membuka perintah cetak dari peramban.
    tombolCetak.addEventListener('click', function () {
        const modal = document.getElementById('modal_cetak_laporan');
        modal.addEventListener('hidden.bs.modal', function () {
            window.print();
        }, { once: true });
        bootstrap.Modal.getOrCreateInstance(modal).hide();
    });

    muatLaporan();
});
