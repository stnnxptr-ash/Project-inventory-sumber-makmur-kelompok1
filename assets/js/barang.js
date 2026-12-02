
document.addEventListener("DOMContentLoaded", function () {

    const tbody = document.getElementById("tbody_barang");
    const cari = document.getElementById("cari_barang");
    const filter = document.getElementById("filter_kategori");

    const formTambah = document.getElementById("form_tambah_barang");
    const formEdit = document.getElementById("form_edit_barang");

    let daftarBarang = [];
    let kodeHapus = "";

    // Mengambil data barang dari database
    async function tampilBarang() {
        try {
            const response = await fetch("api/get_barang.php");
            const hasil = await response.json();

            if (hasil.status === "success") {
                daftarBarang = hasil.data;
                tampilTabel(daftarBarang);
            } else {
                alert(hasil.message);
            }
        } catch (error) {
            alert("Gagal mengambil data barang.");
        }
    }

    // Menampilkan data ke tabel
    function tampilTabel(data) {
        tbody.innerHTML = "";

        if (data.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center">
                        Data barang tidak ditemukan
                    </td>
                </tr>`;
            return;
        }

        data.forEach(function (barang) {
            let status = "Tersedia";
            let kelas = "status-tersedia";

            if (Number(barang.stok) === 0) {
                status = "Habis";
                kelas = "status-habis";
            } else if (Number(barang.stok) <= Number(barang.stok_minimum)) {
                status = "Menipis";
                kelas = "status-menipis";
            }

            tbody.innerHTML += `
                <tr>
                    <td>${barang.kode_barang}</td>
                    <td>${barang.nama_barang}</td>
                    <td>${barang.nama_kategori}</td>
                    <td>${barang.stok}</td>
                    <td>${barang.stok_minimum}</td>
                    <td>
                        <span class="badge-status ${kelas}">
                            ${status}
                        </span>
                    </td>
                    <td>
                        <button type="button"
                            class="btn-aksi btn-edit"
                            data-kode="${barang.kode_barang}"
                            data-bs-toggle="modal"
                            data-bs-target="#modal_edit_barang">
                            <i class="bi bi-pencil-square"></i>
                        </button>

                        <button type="button"
                            class="btn-aksi btn-hapus"
                            data-kode="${barang.kode_barang}"
                            data-bs-toggle="modal"
                            data-bs-target="#modal_hapus_barang">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>`;
        });
    }

    // Pencarian dan filter kategori
    async function cariBarang() {
        const params = new URLSearchParams({
            cari: cari.value,
            kategori: filter.value
        });

        try {
            const response = await fetch(
                "api/get_barang.php?" + params
            );

            const hasil = await response.json();

            if (hasil.status === "success") {
                tampilTabel(hasil.data);
            }
        } catch (error) {
            alert("Pencarian barang gagal.");
        }
    }

    cari.addEventListener("input", cariBarang);
    filter.addEventListener("change", cariBarang);

    // Menyiapkan data untuk edit dan hapus
    tbody.addEventListener("click", function (event) {
        const tombolEdit = event.target.closest(".btn-edit");
        const tombolHapus = event.target.closest(".btn-hapus");

        if (tombolEdit) {
            const barang = daftarBarang.find(
                item => item.kode_barang === tombolEdit.dataset.kode
            );

            if (barang) {
                document.getElementById("edit_kode_barang").value =
                    barang.kode_barang;

                document.getElementById("edit_nama_barang").value =
                    barang.nama_barang;

                document.getElementById("edit_kategori_barang").value =
                    barang.nama_kategori;

                document.getElementById("edit_stok_barang").value =
                    barang.stok;

                document.getElementById("edit_stok_minimum_barang").value =
                    barang.stok_minimum;
            }
        }

        if (tombolHapus) {
            const barang = daftarBarang.find(
                item => item.kode_barang === tombolHapus.dataset.kode
            );

            if (barang) {
                kodeHapus = barang.kode_barang;

                document.getElementById("hapus_nama").textContent =
                    barang.nama_barang;

                document.getElementById("hapus_kode").textContent =
                    barang.kode_barang;
            }
        }
    });

    // Menambahkan barang
    document.getElementById("btn_simpan_barang")
        .addEventListener("click", function () {

            if (!formTambah.reportValidity()) {
                return;
            }

            document.getElementById("konfirmasi_kode").textContent =
                document.getElementById("kode_barang").value;

            document.getElementById("konfirmasi_nama").textContent =
                document.getElementById("nama_barang").value;

            document.getElementById("konfirmasi_kategori").textContent =
                document.getElementById("kategori_barang").value;

            document.getElementById("konfirmasi_stok").textContent =
                document.getElementById("stok_barang").value + " unit";

            document.getElementById("konfirmasi_stok_minimum").textContent =
                document.getElementById("stok_minimum_barang").value + " unit";
        });

    document.getElementById("btn_ya_simpan")
        .addEventListener("click", async function () {
            const btn = this;
            btn.disabled = true; // Proteksi klik ganda
            const data = new FormData(formTambah);

            try {
                const response = await fetch("api/add_barang.php", {
                    method: "POST",
                    body: data
                });

                const hasil = await response.json();

                if (hasil.status === "success") {
                    bootstrap.Modal.getInstance(
                        document.getElementById("modal_konfirmasi_tambah")
                    ).hide();

                    bootstrap.Modal.getInstance(
                        document.getElementById("modal_tambah_barang")
                    ).hide();

                    bootstrap.Modal.getOrCreateInstance(
                        document.getElementById("modal_berhasil_tambah")
                    ).show();

                    formTambah.reset();
                    tampilBarang();
                } else {
                    alert(hasil.message);
                }
            } catch (error) {
                alert("Gagal menambahkan barang.");
            }
        });

    // Mengedit barang
    formEdit.addEventListener("submit", async function (event) {
        event.preventDefault();

        const data = new FormData(formEdit);

        try {
            const response = await fetch("api/update_barang.php", {
                method: "POST",
                body: data
            });

            const hasil = await response.json();

            alert(hasil.message);

            if (hasil.status === "success") {
                bootstrap.Modal.getInstance(
                    document.getElementById("modal_edit_barang")
                ).hide();

                tampilBarang();
            }
        } catch (error) {
            alert("Gagal mengedit barang.");
        }
    });

    // Menghapus barang
    document.getElementById("btn_ya_hapus")
        .addEventListener("click", async function () {

            const data = new FormData();
            data.append("kode_barang", kodeHapus);

            try {
                const response = await fetch("api/delete_barang.php", {
                    method: "POST",
                    body: data
                });

                const hasil = await response.json();

                alert(hasil.message);

                if (hasil.status === "success") {
                    bootstrap.Modal.getInstance(
                        document.getElementById("modal_hapus_barang")
                    ).hide();

                    tampilBarang();
                }
            } catch (error) {
                alert("Gagal menghapus barang.");
            }
        });

    // Memuat data saat halaman dibuka
    tampilBarang();

});
