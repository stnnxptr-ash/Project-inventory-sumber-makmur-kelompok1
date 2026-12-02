
document.addEventListener("DOMContentLoaded", function () {
    const welcomeUser = document.getElementById("welcome_user_name");
    const savedUsername = localStorage.getItem("username_admin");
    if (welcomeUser && savedUsername) {
        welcomeUser.textContent = savedUsername;
    }

    const btnLogout = document.getElementById("btn_logout");
    if (btnLogout) {
        btnLogout.addEventListener("click", function (event) {
            event.preventDefault();
            localStorage.removeItem("user_id");
            localStorage.removeItem("username_admin");
            localStorage.removeItem("nama_admin");
            localStorage.removeItem("role_admin");
            window.location.href = "login.html";
        });
    }

    ambilDataDashboard();
});

function escapeHtml(value) {
    return String(value ?? "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#39;");
}

function getStatusBarang(stok, stokMinimum) {
    const jumlahStok = Number(stok);
    const minimum = Number(stokMinimum);

    if (jumlahStok <= 0) {
        return { label: "Habis", kelas: "status-habis" };
    }
    if (jumlahStok <= minimum) {
        return { label: "Menipis", kelas: "status-menipis" };
    }
    return { label: "Tersedia", kelas: "status-tersedia" };
}

async function ambilDataDashboard() {
    try {
        const response = await fetch("api/get_barang.php");
        const hasil = await response.json();

        if (hasil.status !== "success") {
            console.error("Gagal mengambil data barang:", hasil.message);
            return;
        }

        const barang = Array.isArray(hasil.data) ? hasil.data : [];

        let totalBarang = barang.length;
        let stokTersedia = 0;
        let stokMenipis = 0;
        let stokHabis = 0;

        barang.forEach(function (item) {
            const stok = Number(item.stok);
            const minimum = Number(item.stok_minimum);

            if (stok <= 0) {
                stokHabis++;
            } else if (stok <= minimum) {
                stokMenipis++;
            } else {
                stokTersedia++;
            }
        });

        document.getElementById("stat_total_barang").textContent = totalBarang;
        document.getElementById("stat_stok_tersedia").textContent = stokTersedia;
        document.getElementById("stat_stok_menipis").textContent = stokMenipis;
        document.getElementById("stat_stok_habis").textContent = stokHabis;

        const legendTersedia = document.getElementById("legend_tersedia");
        const legendMenipis = document.getElementById("legend_menipis");
        const legendHabis = document.getElementById("legend_habis");
        if (legendTersedia) legendTersedia.textContent = stokTersedia;
        if (legendMenipis) legendMenipis.textContent = stokMenipis;
        if (legendHabis) legendHabis.textContent = stokHabis;

        tampilkanBarangTerbaru(barang);
        tampilkanNotifikasiDashboard(barang);

    } catch (error) {
        console.error("Error dashboard:", error);
    }
}

function tampilkanBarangTerbaru(barang) {
    const tabel = document.getElementById("tabel_latest_barang");

    if (!tabel) return;

    tabel.innerHTML = "";

    // api/get_barang.php sudah mengurutkan ORDER BY b.id DESC (terbaru di awal)
    const terbaru = barang.slice(0, 5);

    if (terbaru.length === 0) {
        tabel.innerHTML = `
            <tr>
                <td colspan="6" class="text-center">Belum ada data barang</td>
            </tr>
        `;
        return;
    }

    terbaru.forEach(function (item) {
        const statusInfo = getStatusBarang(item.stok, item.stok_minimum);
        tabel.innerHTML += `
            <tr>
                <td>${escapeHtml(item.kode_barang)}</td>
                <td>${escapeHtml(item.nama_barang)}</td>
                <td>${escapeHtml(item.nama_kategori)}</td>
                <td>${escapeHtml(item.stok)}</td>
                <td>${escapeHtml(item.stok_minimum)}</td>
                <td><span class="badge-status ${statusInfo.kelas}">${statusInfo.label}</span></td>
            </tr>
        `;
    });
}

function tampilkanNotifikasiDashboard(barang) {
    const habis = barang.filter(item => Number(item.stok) <= 0);
    const menipis = barang.filter(item =>
        Number(item.stok) > 0 &&
        Number(item.stok) <= Number(item.stok_minimum)
    );

    document.getElementById("notif_ringkas_habis").textContent = habis.length;
    document.getElementById("notif_ringkas_menipis").textContent = menipis.length;
    document.getElementById("notif_total_habis").textContent = habis.length;
    document.getElementById("notif_total_menipis").textContent = menipis.length;

    const notifSubHabis = document.getElementById("notif_sub_habis");
    const notifSubMenipis = document.getElementById("notif_sub_menipis");
    if (notifSubHabis) notifSubHabis.textContent = habis.length;
    if (notifSubMenipis) notifSubMenipis.textContent = menipis.length;

    const listHabis = document.getElementById("list_stok_habis");
    const listMenipis = document.getElementById("list_stok_menipis");

    if (listHabis) {
        if (habis.length === 0) {
            listHabis.innerHTML = `
                <div class="sw-notif-item">
                    <div class="sw-modal-text mb-0">Tidak ada barang dengan stok habis.</div>
                </div>
            `;
        } else {
            listHabis.innerHTML = habis.map(item => `
                <div class="sw-notif-item item-habis">
                    <div class="flex-grow-1">
                        <div class="sw-notif-name">${escapeHtml(item.nama_barang)}</div>
                        <div class="sw-notif-code">Kode: ${escapeHtml(item.kode_barang)}</div>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok saat ini</span>
                        <span class="sw-notif-val val-habis">${escapeHtml(item.stok)} unit</span>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok minimum</span>
                        <span class="sw-notif-val">${escapeHtml(item.stok_minimum)} unit</span>
                    </div>
                    <span class="badge-status status-habis">Stok Habis</span>
                </div>
            `).join("");
        }
    }

    if (listMenipis) {
        if (menipis.length === 0) {
            listMenipis.innerHTML = `
                <div class="sw-notif-item">
                    <div class="sw-modal-text mb-0">Tidak ada barang dengan stok menipis.</div>
                </div>
            `;
        } else {
            listMenipis.innerHTML = menipis.map(item => `
                <div class="sw-notif-item item-menipis">
                    <div class="flex-grow-1">
                        <div class="sw-notif-name">${escapeHtml(item.nama_barang)}</div>
                        <div class="sw-notif-code">Kode: ${escapeHtml(item.kode_barang)}</div>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok saat ini</span>
                        <span class="sw-notif-val val-menipis">${escapeHtml(item.stok)} unit</span>
                    </div>
                    <div class="sw-notif-col">
                        <span class="sw-notif-label">Stok minimum</span>
                        <span class="sw-notif-val">${escapeHtml(item.stok_minimum)} unit</span>
                    </div>
                    <span class="badge-status status-menipis">Stok Menipis</span>
                </div>
            `).join("");
        }
    }
}
