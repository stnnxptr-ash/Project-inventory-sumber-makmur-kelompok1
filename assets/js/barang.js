
document.addEventListener("DOMContentLoaded", function () {

    const topbarUser = document.getElementById("topbar_user_name");
    const savedUsername = localStorage.getItem("username_admin");
    if (topbarUser && savedUsername) {
        topbarUser.textContent = savedUsername;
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

    const tbody = document.getElementById("tbody_barang");
    const cari = document.getElementById("cari_barang");
    const filter = document.getElementById("filter_kategori");

    const formTambah = document.getElementById("form_tambah_barang");
    const formEdit = document.getElementById("form_edit_barang");

    const modalTambahEl = document.getElementById("modal_tambah_barang");
    const modalKonfirmasiEl = document.getElementById("modal_konfirmasi_tambah");
    const modalBerhasilEl = document.getElementById("modal_berhasil_tambah");
    const modalEditEl = document.getElementById("modal_edit_barang");
    const modalHapusEl = document.getElementById("modal_hapus_barang");

    const inputKodeTambah = document.getElementById("kode_barang");
    const inputNamaTambah = document.getElementById("nama_barang");
    const inputNamaEdit = document.getElementById("edit_nama_barang");

    let daftarBarang = [];
    let dataTampil = [];
    let kodeHapus = "";

    function escapeHtml(value) {
        return String(value ?? "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function generateKodeBerikutnya(list) {
        let maxNomor = 0;
        list.forEach(function (item) {
            const match = /^ELK-(\d+)$/i.exec(String(item.kode_barang ?? "").trim());
            if (match) {
                const nomor = parseInt(match[1], 10);
                if (nomor > maxNomor) {
                    maxNomor = nomor;
                }
            }
        });
        return "ELK-" + String(maxNomor + 1).padStart(3, "0");
    }

    function setKodeBarangOtomatis() {
        if (inputKodeTambah) {
            inputKodeTambah.value = generateKodeBerikutnya(daftarBarang);
        }
    }

    function switchModal(fromEl, toEl) {
        const targetModal = bootstrap.Modal.getOrCreateInstance(toEl);
        if (fromEl && fromEl.classList.contains("show")) {
            fromEl.addEventListener("hidden.bs.modal", function () {
                targetModal.show();
            }, { once: true });
            bootstrap.Modal.getOrCreateInstance(fromEl).hide();
        } else {
            targetModal.show();
        }
    }

    function validasiFormBarang(form, namaInput) {
        if (namaInput) {
            if (namaInput.value.trim() === "") {
                namaInput.setCustomValidity("Nama barang wajib diisi!");
            } else {
                namaInput.setCustomValidity("");
            }
        }
        return form.reportValidity();
    }

    [inputNamaTambah, inputNamaEdit].forEach(function (inputEl) {
        if (inputEl) {
            inputEl.addEventListener("input", function () {
                inputEl.setCustomValidity("");
            });
        }
    });

    // Mengambil data barang dari database
    async function tampilBarang() {
        try {
            const response = await fetch("api/get_barang.php");
            const hasil = await response.json();

            if (hasil.status === "success") {
                daftarBarang = Array.isArray(hasil.data) ? hasil.data : [];
                setKodeBarangOtomatis();

                if (cari.value.trim() !== "" || filter.value !== "") {
                    await cariBarang();
                } else {
                    dataTampil = daftarBarang;
                    tampilTabel(dataTampil);
                }
            } else {
                alert(hasil.message || "Gagal mengambil data barang.");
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

            if (Number(barang.stok) <= 0) {
                status = "Habis";
                kelas = "status-habis";
            } else if (Number(barang.stok) <= Number(barang.stok_minimum)) {
                status = "Menipis";
                kelas = "status-menipis";
            }

            const kodeAman = escapeHtml(barang.kode_barang);

            tbody.innerHTML += `
                <tr>
                    <td>${kodeAman}</td>
                    <td>${escapeHtml(barang.nama_barang)}</td>
                    <td>${escapeHtml(barang.nama_kategori)}</td>
                    <td>${escapeHtml(barang.stok)}</td>
                    <td>${escapeHtml(barang.stok_minimum)}</td>
                    <td>
                        <span class="badge-status ${kelas}">
                            ${status}
                        </span>
                    </td>
                    <td>
                        <button type="button"
                            class="btn-aksi btn-edit"
                            aria-label="Edit"
                            data-kode="${kodeAman}"
                            data-bs-toggle="modal"
                            data-bs-target="#modal_edit_barang">
                            <i class="bi bi-pencil-square"></i>
                        </button>

                        <button type="button"
                            class="btn-aksi btn-hapus"
                            aria-label="Hapus"
                            data-kode="${kodeAman}"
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
            cari: cari.value.trim(),
            kategori: filter.value
        });

        try {
            const response = await fetch(
                "api/get_barang.php?" + params
            );

            const hasil = await response.json();

            if (hasil.status === "success") {
                dataTampil = Array.isArray(hasil.data) ? hasil.data : [];
                tampilTabel(dataTampil);
            } else {
                alert(hasil.message || "Pencarian barang gagal.");
            }
        } catch (error) {
            alert("Pencarian barang gagal.");
        }
    }

    cari.addEventListener("input", cariBarang);
    filter.addEventListener("change", cariBarang);

    // Siapkan form tambah barang saat tombol Tambah Barang diklik
    document.getElementById("btn_tambah_barang")
        .addEventListener("click", function () {
            formTambah.reset();
            if (inputNamaTambah) {
                inputNamaTambah.setCustomValidity("");
            }
            setKodeBarangOtomatis();
        });

    // Menyiapkan data untuk edit dan hapus
    tbody.addEventListener("click", function (event) {
        const tombolEdit = event.target.closest(".btn-edit");
        const tombolHapus = event.target.closest(".btn-hapus");

        if (tombolEdit) {
            const kodeTarget = tombolEdit.dataset.kode;
            const barang = daftarBarang.find(item => item.kode_barang === kodeTarget)
                || dataTampil.find(item => item.kode_barang === kodeTarget);

            if (barang) {
                document.getElementById("edit_id_barang").value = barang.id;
                document.getElementById("edit_kode_barang").value = barang.kode_barang;
                document.getElementById("edit_nama_barang").value = barang.nama_barang;
                document.getElementById("edit_kategori_barang").value = barang.nama_kategori;
                document.getElementById("edit_stok_barang").value = barang.stok;
                document.getElementById("edit_stok_minimum_barang").value = barang.stok_minimum;
                if (inputNamaEdit) {
                    inputNamaEdit.setCustomValidity("");
                }
            }
        }

        if (tombolHapus) {
            const kodeTarget = tombolHapus.dataset.kode;
            const barang = daftarBarang.find(item => item.kode_barang === kodeTarget)
                || dataTampil.find(item => item.kode_barang === kodeTarget);

            if (barang) {
                kodeHapus = barang.kode_barang;
                document.getElementById("hapus_nama").textContent = barang.nama_barang;
                document.getElementById("hapus_kode").textContent = barang.kode_barang;
            }
        }
    });

    // Menambahkan barang (validasi sebelum buka modal konfirmasi)
    document.getElementById("btn_simpan_barang")
        .addEventListener("click", function () {
            if (!validasiFormBarang(formTambah, inputNamaTambah)) {
                return;
            }

            document.getElementById("konfirmasi_kode").textContent =
                document.getElementById("kode_barang").value.trim();

            document.getElementById("konfirmasi_nama").textContent =
                document.getElementById("nama_barang").value.trim();

            document.getElementById("konfirmasi_kategori").textContent =
                document.getElementById("kategori_barang").value;

            document.getElementById("konfirmasi_stok").textContent =
                document.getElementById("stok_barang").value + " unit";

            document.getElementById("konfirmasi_stok_minimum").textContent =
                document.getElementById("stok_minimum_barang").value + " unit";

            switchModal(modalTambahEl, modalKonfirmasiEl);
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
                    formTambah.reset();
                    await tampilBarang();
                    switchModal(modalKonfirmasiEl, modalBerhasilEl);
                } else {
                    alert(hasil.message || "Gagal menambahkan barang.");
                }
            } catch (error) {
                alert("Gagal menambahkan barang.");
            } finally {
                btn.disabled = false;
            }
        });

    // Mengedit barang
    formEdit.addEventListener("submit", async function (event) {
        event.preventDefault();

        if (!validasiFormBarang(formEdit, inputNamaEdit)) {
            return;
        }

        const btn = document.getElementById("btn_simpan_perubahan");
        btn.disabled = true;
        const data = new FormData(formEdit);

        try {
            const response = await fetch("api/update_barang.php", {
                method: "POST",
                body: data
            });

            const hasil = await response.json();

            alert(hasil.message);

            if (hasil.status === "success") {
                bootstrap.Modal.getOrCreateInstance(modalEditEl).hide();
                await tampilBarang();
            }
        } catch (error) {
            alert("Gagal mengedit barang.");
        } finally {
            btn.disabled = false;
        }
    });

    // Menghapus barang
    document.getElementById("btn_ya_hapus")
        .addEventListener("click", async function () {
            if (!kodeHapus) return;

            const btn = this;
            btn.disabled = true;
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
                    kodeHapus = "";
                    bootstrap.Modal.getOrCreateInstance(modalHapusEl).hide();
                    await tampilBarang();
                }
            } catch (error) {
                alert("Gagal menghapus barang.");
            } finally {
                btn.disabled = false;
            }
        });

    // Memuat data saat halaman dibuka
    tampilBarang();

});
