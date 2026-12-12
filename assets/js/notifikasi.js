// Menghitung barang yang perlu diperhatikan dan menampilkannya pada halaman.
window.StockwiseNotifications = {
    renderDashboard: function (barang) {
        // Memisahkan barang kosong dari barang yang sudah mencapai batas minimum.
        // Menjaga nama barang dan kode tampil sebagai tulisan biasa.
        const escapeHtml = value => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

        const habis = barang.filter(item => Number(item.stok) <= 0);
        const menipis = barang.filter(item =>
            Number(item.stok) > 0 && Number(item.stok) <= Number(item.stok_minimum)
        );

        const ringkasan = {
            habis: ['notif_ringkas_habis', 'notif_total_habis', 'notif_sub_habis'],
            menipis: ['notif_ringkas_menipis', 'notif_total_menipis', 'notif_sub_menipis']
        };
        [[habis, ringkasan.habis], [menipis, ringkasan.menipis]].forEach(([items, ids]) => {
            ids.forEach(id => {
                const node = document.getElementById(id);
                if (node) node.textContent = items.length;
            });
        });

        // Menampilkan daftar barang atau pesan jika tidak ada yang perlu diperhatikan.
        function renderList(containerId, items, status, emptyText) {
            const container = document.getElementById(containerId);
            if (!container) return;
            if (items.length === 0) {
                container.innerHTML = `<div class="sw-notif-item"><div class="sw-modal-text mb-0">${emptyText}</div></div>`;
                return;
            }
            container.innerHTML = items.map(item => `
                <div class="sw-notif-item item-${status}">
                    <div class="flex-grow-1">
                        <div class="sw-notif-name">${escapeHtml(item.nama_barang)}</div>
                        <div class="sw-notif-code">Kode: ${escapeHtml(item.kode_barang)}</div>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok saat ini</span>
                        <span class="sw-notif-val val-${status}">${escapeHtml(item.stok)} unit</span>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok minimum</span>
                        <span class="sw-notif-val">${escapeHtml(item.stok_minimum)} unit</span>
                    </div>
                    <span class="badge-status status-${status}">Stok ${status === 'habis' ? 'Habis' : 'Menipis'}</span>
                </div>
            `).join('');
        }

        renderList('list_stok_habis', habis, 'habis', 'Tidak ada barang dengan stok habis.');
        renderList('list_stok_menipis', menipis, 'menipis', 'Tidak ada barang dengan stok menipis.');
    }
};
