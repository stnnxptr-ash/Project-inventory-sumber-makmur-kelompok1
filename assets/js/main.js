// Memuat data ringkasan setelah halaman siap dibuka.
document.addEventListener('DOMContentLoaded', async function () {
    if (window.stockwiseAuthReady && !(await window.stockwiseAuthReady)) return;

    const today = new Date();
    const dateLabel = document.getElementById('dashboard_date');
    if (dateLabel) {
        dateLabel.textContent = new Intl.DateTimeFormat('id-ID', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'
        }).format(today);
    }

    await ambilDataDashboard();
});

// Menampilkan nama barang dengan aman meski berisi tanda baca khusus.
function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// Menentukan apakah stok masih cukup, menipis, atau sudah habis.
function getStatusBarang(stok, stokMinimum) {
    const jumlahStok = Number(stok);
    const minimum = Number(stokMinimum);
    if (jumlahStok <= 0) return { label: 'Habis', kelas: 'status-habis' };
    if (jumlahStok <= minimum) return { label: 'Menipis', kelas: 'status-menipis' };
    return { label: 'Tersedia', kelas: 'status-tersedia' };
}

// Mengambil data barang dan perubahan stok untuk mengisi dashboard.
async function ambilDataDashboard() {
    try {
        const [barangResponse, dashboardResponse] = await Promise.all([
            fetch('api/get_barang.php', { cache: 'no-store' }),
            fetch('api/get_dashboard.php', { cache: 'no-store' })
        ]);
        const [barangResult, dashboardResult] = await Promise.all([
            barangResponse.json(), dashboardResponse.json()
        ]);
        if (!barangResponse.ok || barangResult.status !== 'success') {
            throw new Error(barangResult.message || 'Gagal mengambil data barang.');
        }
        if (!dashboardResponse.ok || dashboardResult.status !== 'success') {
            throw new Error(dashboardResult.message || 'Gagal mengambil data dashboard.');
        }

        const barang = Array.isArray(barangResult.data) ? barangResult.data : [];
        const counts = { tersedia: 0, menipis: 0, habis: 0 };
        barang.forEach(function (item) {
            const status = getStatusBarang(item.stok, item.stok_minimum).label;
            if (status === 'Habis') counts.habis++;
            else if (status === 'Menipis') counts.menipis++;
            else counts.tersedia++;
        });

        setText('stat_total_barang', barang.length);
        setText('stat_stok_tersedia', counts.tersedia);
        setText('stat_stok_menipis', counts.menipis);
        setText('stat_stok_habis', counts.habis);
        setText('legend_tersedia', counts.tersedia);
        setText('legend_menipis', counts.menipis);
        setText('legend_habis', counts.habis);

        tampilkanBarangTerbaru(barang);
        if (window.StockwiseNotifications) {
            window.StockwiseNotifications.renderDashboard(barang);
        }
        renderGrafikStatus(counts);
        renderGrafikMutasi(dashboardResult.data.mutasi || []);
    } catch (error) {
        console.error('Error dashboard:', error);
        [
            'stat_total_barang', 'stat_stok_tersedia', 'stat_stok_menipis', 'stat_stok_habis',
            'legend_tersedia', 'legend_menipis', 'legend_habis', 'notif_ringkas_habis',
            'notif_ringkas_menipis', 'notif_total_habis', 'notif_total_menipis',
            'notif_sub_habis', 'notif_sub_menipis'
        ].forEach(id => setText(id, '—'));
        const latestTable = document.getElementById('tabel_latest_barang');
        if (latestTable) latestTable.innerHTML = '<tr><td colspan="6" class="text-center">Data barang belum dapat dimuat.</td></tr>';
        ['chart_status', 'chart_mutasi'].forEach(function (id) {
            const container = document.getElementById(id);
            if (container) container.innerHTML = '<p class="sw-chart-message">Data dashboard belum dapat dimuat.</p>';
        });
        ['list_stok_habis', 'list_stok_menipis'].forEach(function (id) {
            const container = document.getElementById(id);
            if (container) container.textContent = 'Data notifikasi belum dapat dimuat.';
        });
    }
}

// Mengubah tulisan pada bagian halaman yang ditunjuk oleh namanya.
function setText(id, value) {
    const element = document.getElementById(id);
    if (element) element.textContent = String(value);
}

// Menampilkan paling banyak lima barang terbaru pada tabel dashboard.
function tampilkanBarangTerbaru(barang) {
    const tabel = document.getElementById('tabel_latest_barang');
    if (!tabel) return;

    const terbaru = barang.slice(0, 5);
    if (terbaru.length === 0) {
        tabel.innerHTML = '<tr><td colspan="6" class="text-center">Belum ada data barang.</td></tr>';
        return;
    }

    tabel.innerHTML = terbaru.map(function (item) {
        const status = getStatusBarang(item.stok, item.stok_minimum);
        return `<tr>
            <td>${escapeHtml(item.kode_barang)}</td>
            <td>${escapeHtml(item.nama_barang)}</td>
            <td>${escapeHtml(item.nama_kategori)}</td>
            <td>${escapeHtml(item.stok)}</td>
            <td>${escapeHtml(item.stok_minimum)}</td>
            <td><span class="badge-status ${status.kelas}">${status.label}</span></td>
        </tr>`;
    }).join('');
}

// Menggambar perbandingan jumlah barang menurut keadaan stoknya.
function renderGrafikStatus(counts) {
    const container = document.getElementById('chart_status');
    if (!container) return;

    const segments = [
        { key: 'tersedia', color: '#22c55e' },
        { key: 'menipis', color: '#f59e0b' },
        { key: 'habis', color: '#ef4444' }
    ];
    const total = segments.reduce((sum, segment) => sum + counts[segment.key], 0);
    const radius = 58;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;
    const circles = total === 0
        ? `<circle cx="100" cy="82" r="${radius}" fill="none" stroke="#e2e8f0" stroke-width="20"/>`
        : segments.filter(segment => counts[segment.key] > 0).map(segment => {
            const length = circumference * counts[segment.key] / total;
            const circle = `<circle cx="100" cy="82" r="${radius}" fill="none" stroke="${segment.color}" stroke-width="20" stroke-dasharray="${length} ${circumference - length}" stroke-dashoffset="${-offset}"/>`;
            offset += length;
            return circle;
        }).join('');

    container.innerHTML = `<svg viewBox="0 0 200 164" role="img" aria-label="${total} jenis barang: ${counts.tersedia} tersedia, ${counts.menipis} menipis, ${counts.habis} habis">
        <g transform="rotate(-90 100 82)">${circles}</g>
        <text x="100" y="80" text-anchor="middle" class="chart-total">${total}</text>
        <text x="100" y="101" text-anchor="middle" class="chart-caption">jenis barang</text>
    </svg>`;
}

// Menggambar jumlah barang masuk dan keluar selama tujuh hari terakhir.
function renderGrafikMutasi(rows) {
    const container = document.getElementById('chart_mutasi');
    if (!container) return;
    if (!Array.isArray(rows) || rows.length === 0) {
        container.innerHTML = '<p class="sw-chart-message">Belum ada data mutasi.</p>';
        return;
    }

    const width = 700;
    const height = 230;
    const top = 20;
    const baseline = 174;
    const chartHeight = baseline - top;
    const maximum = Math.max(1, ...rows.flatMap(day => [Number(day.masuk), Number(day.keluar)]));
    const scale = chartHeight / maximum;
    const groupWidth = (width - 64) / rows.length;
    const grid = [0, 1, 2, 3].map(step => {
        const y = top + (chartHeight / 3) * step;
        const value = Math.round(maximum * (3 - step) / 3);
        return `<line x1="42" y1="${y}" x2="690" y2="${y}" class="chart-grid"/><text x="34" y="${y + 4}" text-anchor="end" class="chart-axis">${value}</text>`;
    }).join('');

    const bars = rows.map((day, index) => {
        const x = 48 + index * groupWidth;
        const masuk = Number(day.masuk) || 0;
        const keluar = Number(day.keluar) || 0;
        const masukHeight = masuk ? Math.max(2, masuk * scale) : 0;
        const keluarHeight = keluar ? Math.max(2, keluar * scale) : 0;
        const label = new Intl.DateTimeFormat('id-ID', { weekday: 'short' })
            .format(new Date(day.tanggal + 'T00:00:00'));
        return `<g>
            <rect x="${x + 10}" y="${baseline - masukHeight}" width="22" height="${masukHeight}" rx="4" fill="#1e3a8a"><title>${label}: ${masuk} unit masuk</title></rect>
            <rect x="${x + 38}" y="${baseline - keluarHeight}" width="22" height="${keluarHeight}" rx="4" fill="#3b82f6"><title>${label}: ${keluar} unit keluar</title></rect>
            <text x="${x + 35}" y="202" text-anchor="middle" class="chart-axis">${escapeHtml(label)}</text>
        </g>`;
    }).join('');

    container.innerHTML = `<svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Grafik barang masuk dan keluar tujuh hari terakhir">
        ${grid}<line x1="42" y1="${baseline}" x2="690" y2="${baseline}" class="chart-baseline"/>${bars}
    </svg>`;
}
