# Panduan Menjalankan Proyek

Panduan ini untuk menjalankan Sistem Informasi Manajemen Inventaris Barang di Windows memakai XAMPP atau Laragon. Proyek harus dibuka melalui Apache, misalnya `http://localhost/nama-folder/login.html`; jangan membuka berkas HTML langsung dengan `file://` karena PHP dan AJAX tidak akan berjalan.

## Persyaratan

- Apache dengan PHP aktif. Sintaks yang dipakai memerlukan PHP 7.0 atau lebih baru; gunakan PHP 8.x yang disertakan dalam XAMPP/Laragon bila tersedia.
- Ekstensi PHP `mysqli` aktif. Fitur JSON PHP juga diperlukan (umumnya sudah tersedia pada paket PHP modern).
- MySQL atau MariaDB aktif, mendukung InnoDB dan `utf8mb4`. Port bawaan yang dipakai konfigurasi contoh adalah `3306`.
- Git untuk clone dan sinkronisasi. Bootstrap, Bootstrap Icons, dan font Inter dimuat dari internet; tanpa internet halaman tetap dapat dibuka, tetapi beberapa gaya dan ikon eksternal mungkin tidak tampil.

Versi PHP/MySQL/MariaDB yang dipakai tim belum ditentukan dalam repository. Pastikan setiap anggota memakai versi PHP 7.0+ dan server database yang mendukung fitur di atas.

Pada audit lokal, halaman dan API diuji dengan PHP 8.3.37 dan MySQL 8.4.3. Pengujian pada XAMPP/MariaDB belum dilakukan.

## Fitur aplikasi sesuai roadmap SOP

Role aplikasi yang ditetapkan SOP adalah Admin. Aplikasi mencakup login/logout Admin, daftar barang dengan pencarian dan kategori, tambah/edit/hapus barang, transaksi masuk dan keluar dengan validasi stok, dashboard dan notifikasi stok kritis, serta laporan periode/kategori yang dapat dicetak. Data halaman dibaca dari API; transaksi stok, stok awal, dan penyesuaian stok dicatat ke riwayat untuk menjaga perhitungan laporan.

## Konfigurasi database lokal

1. Pastikan database `db_inventori` sudah dibuat dan file `database/db_inventori.sql` sudah diimpor.
2. Salin `api/config.example.php` menjadi `api/config.local.php`.
3. Buka `api/config.local.php` dan sesuaikan `host`, `port`, `user`, `password`, dan `database` dengan MySQL/MariaDB di komputer sendiri. Contoh XAMPP/Laragon umum memakai host `127.0.0.1`, port `3306`, user `root`, password kosong, dan database `db_inventori`.
4. Jangan mengubah `api/config.example.php` untuk menyimpan kredensial pribadi. `api/config.local.php` sudah diabaikan Git dan tidak boleh dikirim ke repository.

> File dump SQL membuat database jika belum ada. Untuk impor pertama, buat atau pilih database `db_inventori`, lalu impor file tersebut. Impor ulang tidak menghapus data yang ada; backup dahulu sebelum mengubah atau membangun ulang database.

Akun demo yang tercantum dalam dump adalah `admin` / `admin123`. Gunakan hanya untuk pengembangan lokal. Login membuat sesi PHP di server; password akun demo versi lama otomatis diubah menjadi hash saat login berhasil pertama kali.

## A. Menjalankan dengan XAMPP

1. Instal XAMPP dan pastikan komponen Apache, PHP, MySQL/MariaDB, serta phpMyAdmin tersedia.
2. Clone repository ke folder `htdocs` (sesuaikan drive/lokasi jika instalasi XAMPP berbeda):

   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/stnnxptr-ash/Project-inventory-sumber-makmur-kelompok1.git
   ```

   Jika repository sudah ada, jangan clone ulang di atas folder lama; masuk ke folder proyek dan jalankan `git pull` setelah menyimpan atau commit pekerjaan lokal.
3. Buat konfigurasi lokal mengikuti bagian **Konfigurasi database lokal** di atas.
4. Buka XAMPP Control Panel, lalu jalankan **Apache** dan **MySQL**.
5. Buka `http://localhost/phpmyadmin`. Buat database bernama `db_inventori` jika belum ada, pilih database itu, buka tab **Import**, lalu pilih `database/db_inventori.sql` dari folder proyek dan mulai impor.
6. Buka `http://localhost/Project-inventory-sumber-makmur-kelompok1/login.html` di browser. Jika nama folder clone berbeda, ganti bagian URL tersebut dengan nama folder yang sebenarnya.

## B. Menjalankan dengan Laragon

1. Instal Laragon dan pastikan Apache, PHP, dan MySQL/MariaDB tersedia.
2. Clone repository ke folder `www` milik Laragon (folder bawaan biasanya `C:\laragon\www`):

   ```powershell
   cd C:\laragon\www
   git clone https://github.com/stnnxptr-ash/Project-inventory-sumber-makmur-kelompok1.git
   ```

   Sesuaikan lokasi `www` jika Laragon dipasang di folder lain.
3. Buat konfigurasi lokal mengikuti bagian **Konfigurasi database lokal** di atas.
4. Buka Laragon dan klik **Start All** untuk menjalankan Apache dan MySQL/MariaDB.
5. Buka `http://localhost/phpmyadmin` jika phpMyAdmin tersedia. Buat/pilih `db_inventori`, lalu impor `database/db_inventori.sql`. Jika phpMyAdmin tidak terpasang, gunakan HeidiSQL yang disertakan Laragon untuk membuat database dan menjalankan file SQL.
6. Buka `http://localhost/Project-inventory-sumber-makmur-kelompok1/login.html`. Jika nama folder berbeda, sesuaikan URL. Laragon juga dapat menawarkan alamat virtual host; URL `localhost/nama-folder` di atas tetap bisa dipakai.

## Menyinkronkan pekerjaan dengan Git

### Clone pertama kali

Jalankan perintah clone pada panduan stack yang dipakai. Jangan clone di dalam folder proyek yang sudah ada.

### Memulai pekerjaan berikutnya

Pastikan perubahan sebelumnya sudah disimpan. Periksa `git status`; commit perubahan atau simpan salinannya sebelum menarik update:

```powershell
git status
git pull --rebase origin main
```

### Commit dan push ke branch kerja

Branch terpisah mengurangi benturan saat beberapa anggota mengubah file bersamaan:

```powershell
git switch -c fitur/nama-pekerjaan
git add api/add_barang.php
git commit -m "Jelaskan perubahan"
git push -u origin fitur/nama-pekerjaan
```

Ganti nama branch dan daftar file pada `git add` sesuai pekerjaan. Setelah itu, ajukan pull request ke `main` agar anggota lain meninjau dan menggabungkannya. Jika tim memang bekerja langsung di `main`, lakukan `git pull --rebase origin main` sebelum push dan koordinasikan agar tidak ada dua push bersamaan. Jangan memakai `git push --force` untuk menyelesaikan konflik bersama.

Saat konflik, baca perubahan kedua pihak dan gabungkan bagian yang diperlukan. Jangan menghapus pekerjaan anggota lain hanya untuk membuat konflik hilang.

## File yang dibagikan dan file lokal

- File kode, halaman, CSS/JS, `database/db_inventori.sql`, `api/config.example.php`, `.gitignore`, dan panduan adalah bagian repository. Ubah dan commit bila memang perubahan untuk semua anggota.
- `api/config.local.php` berisi konfigurasi komputer masing-masing dan diabaikan Git. File ini tidak ikut clone/pull; setiap anggota membuatnya sendiri dari contoh.
- Database yang sedang berjalan tersimpan di MySQL/MariaDB lokal, di luar Git. `git pull` tidak mengganti isi database. Dump SQL adalah berkas untuk impor awal/backup terencana; buat backup sebelum impor ulang.
- Jangan tambahkan kata sandi pribadi, hasil ekspor database lokal, atau folder server ke commit.

## Pemecahan masalah

- **URL menampilkan daftar folder atau 404:** pastikan folder proyek berada di `htdocs` (XAMPP) atau `www` (Laragon), Apache berjalan, dan nama folder di URL benar.
- **Halaman PHP tampil sebagai teks atau diunduh:** buka melalui `http://localhost/...`, pastikan Apache dan PHP dari stack sudah berjalan, lalu restart Apache.
- **Pesan ekstensi mysqli belum aktif:** aktifkan `mysqli` di `php.ini` milik stack yang sedang dipakai, lalu restart Apache.
- **Koneksi database gagal:** pastikan MySQL/MariaDB hidup; periksa `host`, `port`, `user`, `password`, dan `database` di `api/config.local.php`. Periksa juga apakah port 3306 sudah dipakai aplikasi lain.
- **API mengembalikan JSON error:** buka langsung `http://localhost/nama-folder/api/get_barang.php`. Pesan di JSON membantu membedakan koneksi gagal dengan database atau tabel yang belum tersedia.
- **Apache atau MySQL tidak mau menyala:** periksa pesan di XAMPP/Laragon dan konflik port (umumnya Apache 80/443, database 3306); tutup layanan lain yang memakai port tersebut atau sesuaikan port dan konfigurasi lokal.
- **Gaya/ikon tidak tampil lengkap:** pastikan internet tersedia karena beberapa aset memakai CDN dan Google Fonts.
- **Pull gagal atau muncul konflik:** jalankan `git status`, simpan pekerjaan lokal, lalu gabungkan konflik dengan meninjau kedua versi. Minta anggota pemilik perubahan membantu bila belum jelas.

## Catatan struktur saat ini

Halaman HTML berada di root proyek dan memanggil API serta aset dengan path relatif. Karena itu, folder proyek boleh memiliki nama atau lokasi instalasi yang berbeda selama seluruh folder tetap di bawah document root Apache. `.htaccess` dan `BASE_URL` tidak diperlukan untuk struktur saat ini. Role aplikasi yang ditentukan SOP adalah Admin. Semua API memerlukan sesi login Admin. Transaksi barang masuk/keluar memperbarui stok dan laporan membaca riwayat transaksi; stok awal dan penyesuaian saat edit barang juga dicatat agar saldo periode dapat dihitung.
