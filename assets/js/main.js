
document.addEventListener("DOMContentLoaded", function () {
    ambilDataDashboard();
});

async function ambilDataDashboard() {
    try {
        const response = await fetch("api/get_barang.php");
        const hasil = await response.json();

        if (hasil.status !== "success") {
            console.error("Gagal mengambil data barang");
            return;
        }

        const barang = hasil.data;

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

    barang.slice(-5).reverse().forEach(function (item) {
        tabel.innerHTML += `
            <tr>
                <td>${item.kode_barang}</td>
                <td>${item.nama_barang}</td>
                <td>${item.nama_kategori}</td>
                <td>${item.stok}</td>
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

    const listHabis = document.getElementById("list_stok_habis");
    const listMenipis = document.getElementById("list_stok_menipis");

    if (listHabis) {
        listHabis.innerHTML = habis.map(item =>
            `<li>${item.nama_barang} - Stok: ${item.stok}</li>`
        ).join("");
    }

    if (listMenipis) {
        listMenipis.innerHTML = menipis.map(item =>
            `<li>${item.nama_barang} - Stok: ${item.stok}</li>`
        ).join("");
    }
}
