# 📦 STOCKWISE — Sistem Informasi Manajemen Inventaris Barang Elektronik

**STOCKWISE** adalah aplikasi web desktop untuk pengelolaan inventaris barang elektronik pada **PT Sumber Makmur**. Sistem ini dirancang untuk membantu admin gudang mencatat data barang, memantau ketersediaan stok secara *real-time*, mengelola mutasi barang masuk dan keluar, serta menyusun laporan persediaan secara terstruktur dan akurat.

## 🎯 Latar Belakang & Tujuan

Pencatatan inventaris secara manual rentan terhadap kesalahan hitung stok, keterlambatan mendeteksi barang yang menipis atau habis, serta lamanya proses rekapitulasi laporan. **STOCKWISE** hadir sebagai solusi terpusat untuk:

* Mengelola data barang elektronik per kategori dengan validasi kode unik.
* Memantau kondisi stok (**Tersedia**, **Menipis**, **Habis**) melalui *dashboard* visual.
* Mencatat transaksi barang masuk dan keluar secara otomatis dan konsisten menggunakan transaksi basis data.
* Memberikan peringatan dini stok kritis serta menyediakan rekap laporan persediaan siap cetak.

## 👥 Tim Pengembang (Kelompok 1)

| No. | Nama | NIM | Peran | Branch Git | Wilayah Kerja |
| :---: | :--- | :---: | :--- | :--- | :--- |
| 1 | **Stenni Tiara Putri** | `25011130010` | Project Manager & Backend Developer | `backend-steni` | `api/`, `database/`, `README.md` |
| 2 | **Zalfa Aulia Putri** | `25011130004` | System Analyst | `docs-cindy-lia` | `docs/` (ERD, Flowchart, UAT) |
| 3 | **Cindy Afifah** | `25011130009` | UI/UX Designer | `docs-cindy-lia` | `docs/` (Wireframe, Prototipe Figma, QA) |
| 4 | **Hilmiya Hijratul Wafa** | `25011130005` | Frontend Developer 1 | `ui-hilmiyeh` | `*.html`, `assets/css/`, `assets/img/` |
| 5 | **Siti Salwa Zaqira Hidayat** | `25011130006` | Frontend Developer 2 | `ajax-salwa` | `assets/js/` (`*.js`) |

## 🚀 Fitur Sistem & Progres Pengembangan

Proyek ini dikerjakan secara bertahap menggunakan pendekatan **Feature-by-Feature Workflow** (`UI → Database/API → AJAX → Testing`):

| No. | Fitur | Status | Keterangan |
| :---: | :--- | :---: | :--- |
| 1 | **Login & Logout Admin** | ✅ Aktif | Autentikasi sesi Admin melalui `api/auth.php`. |
| 2 | **Dashboard Stok** | ✅ Aktif | Ringkasan status stok, 5 barang terbaru, dan grafik mutasi 7 hari terakhir (`api/get_barang.php`, `api/get_dashboard.php`, `assets/js/main.js`). |
| 3 | **Data Barang (CRUD)** | ✅ Aktif | Daftar, pencarian, filter kategori, tambah, edit, dan hapus barang (`api/get_barang.php`, `api/add_barang.php`, `api/update_barang.php`, `api/delete_barang.php`). |
| 4 | **Barang Masuk** | ✅ Aktif | Riwayat & pencatatan penerimaan barang dengan penguncian baris stok `SELECT ... FOR UPDATE` (`api/barang_masuk.php`, `api/transaksi_helper.php`). |
| 5 | **Barang Keluar** | ✅ Aktif | Catat barang keluar, cek ketersediaan stok di server, simpan mutasi, dan perbarui saldo dalam satu transaksi (`api/barang_keluar.php`, `api/transaksi_helper.php`). |
| 6 | **Notifikasi Stok Kritis** | ✅ Aktif | Tampilkan barang habis dan menipis berdasarkan stok database dan batas minimum (`api/get_barang.php`, `assets/js/notifikasi.js`, `index.html#notifikasi`). |
| 7 | **Laporan Persediaan** | ✅ Aktif | Tampilkan stok awal, mutasi masuk/keluar, stok akhir, filter periode/kategori, dan cetak (`api/get_laporan.php`, `assets/js/laporan.js`, `laporan.html`). |

## 🛠️ Teknologi & Arsitektur

* **Frontend:** HTML5, CSS3, Bootstrap 5, JavaScript (Fetch API / AJAX)
* **Backend:** PHP 8 (REST-style JSON endpoints)
* **Database:** MariaDB (`db_inventori` — 5 tabel relasional: `users`, `kategori`, `barang`, `barang_masuk`, `barang_keluar`)

### Alur Komunikasi Sistem

```text
JavaScript (Browser) ──► Endpoint PHP (api/) ──► Validasi & Query MariaDB ──► Respons JSON ──► Pembaruan DOM
```

## 📂 Struktur Direktori Repositori

```text
Project-inventory-sumber-makmur-kelompok1/
├── api/                     # Endpoint PHP backend & helper transaksi
│   ├── auth.php             # Validasi sesi login Admin
│   ├── get_barang.php       # Ambil daftar, cari, dan filter barang
│   ├── get_dashboard.php    # Agregasi mutasi 7 hari terakhir
│   ├── add_barang.php       # Tambah barang + catat stok awal
│   ├── update_barang.php    # Edit barang + catat selisih mutasi
│   ├── delete_barang.php    # Hapus data barang
│   ├── barang_masuk.php     # Pintu masuk endpoint barang masuk
│   ├── barang_keluar.php    # Pintu masuk endpoint barang keluar
│   ├── get_laporan.php      # Rekap persediaan per periode/kategori
│   └── transaksi_helper.php # Handler transaksi stok (GET/POST)
├── assets/
│   ├── css/                 # Stylesheet kustom
│   ├── img/                 # Aset gambar & ikon
│   └── js/
│       ├── main.js          # Dashboard, status stok, dan grafik
│       ├── transaksi.js     # Alur AJAX barang masuk dan keluar
│       ├── notifikasi.js    # Pengelompokan stok habis/menipis
│       └── laporan.js       # Filter, render, dan cetak laporan
├── database/
│   └── db_inventori.sql     # Skema dan struktur tabel MariaDB
├── docs/                    # Dokumentasi analisis, ERD, flowchart, & QA
└── *.html                   # Halaman antarmuka aplikasi
```

## ⚙️ Cara Menjalankan Secara Lokal (Laragon / XAMPP)

1. **Clone repositori** ke direktori web server lokal (misal `C:\laragon\www\`):
   ```bash
   git clone <url-repositori-anda>
   ```
2. **Buat database** bernama `db_inventori` di phpMyAdmin / HeidiSQL, lalu impor file `database/db_inventori.sql`.
3. **Sesuaikan konfigurasi koneksi** database pada file koneksi PHP jika menggunakan username/password berbeda.
4. **Jalankan Apache & MariaDB/MySQL** di Laragon, lalu akses melalui browser:
   ```text
   http://localhost/Project-inventory-sumber-makmur-kelompok1/
   ```

### Perintah terminal (alternatif)

Jalankan perintah berikut dari Command Prompt atau terminal Laragon jika PHP dan MySQL sudah ada di `PATH`:

```bat
cd /d C:\laragon\www\Project-inventory-sumber-makmur-kelompok1
mysql -u root < database\db_inventori.sql
php -S 127.0.0.1:8000
```

Kemudian buka `http://127.0.0.1:8000/login.html`. Jika MySQL memakai kata sandi, tambahkan `-p` pada perintah `mysql`. Jika memakai server Apache Laragon, cukup impor SQL melalui HeidiSQL/phpMyAdmin dan buka URL proyek yang disebutkan di atas.

### Alur dan endpoint tiap fitur

| Fitur | Cara membuka | Permintaan AJAX/endpoint | Fungsi |
| :--- | :--- | :--- | :--- |
| Dashboard | `index.html#dashboard` | `GET api/get_barang.php`, `GET api/get_dashboard.php` | Hitung status stok, daftar terbaru, dan grafik mutasi tujuh hari. |
| Data barang | `barang.html` | `GET api/get_barang.php`; `POST api/add_barang.php`, `api/update_barang.php`, `api/delete_barang.php` | Tampilkan, cari/filter, tambah, ubah, dan hapus barang. |
| Barang masuk | `transaksi.html#masuk` | `GET` dan `POST api/barang_masuk.php` | Tambah stok dan catat riwayat penerimaan. |
| Barang keluar | `transaksi.html#keluar` | `GET` dan `POST api/barang_keluar.php` | Validasi stok tersedia, kurangi stok, dan catat riwayat pengeluaran. |
| Notifikasi stok | `index.html#notifikasi` | `GET api/get_barang.php` | Kelompokkan barang habis dan barang dengan stok pada/di bawah batas minimum. |
| Laporan persediaan | `laporan.html` | `GET api/get_laporan.php?tanggal_mulai=YYYY-MM-DD&tanggal_akhir=YYYY-MM-DD&kategori=` | Rekap saldo awal/akhir dan mutasi untuk periode/kategori, lalu cetak dari browser. |

Semua endpoint pengelolaan inventaris memerlukan sesi Admin; endpoint login, pemeriksaan sesi, dan logout dipakai sesuai alur autentikasi. Endpoint baca memakai `GET`; perubahan data memakai `POST` dan mengirimkan respons JSON. Data login demo awal: username `admin`, kata sandi `admin123`; login pertama mengubah kata sandi database dari teks lama menjadi hash.

## 📜 Aturan Kolaborasi Tim (SOP)

1. **Dilarang *direct push* ke `main`** — seluruh pekerjaan dilakukan di *branch* masing-masing lalu digabungkan via *Pull Request*.
2. **Penamaan file wajib `snake_case`** (huruf kecil tanpa spasi, contoh: `get_barang.php`).
3. **Gunakan path relatif** pada pemanggilan API di JavaScript (contoh: `fetch('api/get_barang.php')`).
4. **Respons API wajib murni JSON** (`json_encode()` tanpa output `echo` atau `var_dump()` tambahan).
5. **Jaga batas wilayah folder** masing-masing peran untuk menghindari konflik *merge*.
