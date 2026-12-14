# Flowchart STOCKWISE

Flowchart ini menggambarkan perilaku aplikasi yang saat ini ada di repositori. Alur notifikasi mengikuti aplikasi: daftar stok diperbarui saat Dashboard dimuat. Penghapusan barang juga menghapus riwayat transaksinya karena relasi database memakai `ON DELETE CASCADE`.

## 1. Login dan navigasi

```mermaid
flowchart TD
    A([Mulai]) --> B[/Buka halaman login dan isi username serta password/]
    B --> C{Kredensial valid?}
    C -- Tidak --> D[/Tampilkan pesan login gagal/]
    D --> B
    C -- Ya --> E[Server membuat sesi Admin]
    E --> F[Buka Dashboard atau halaman internal]
    F --> G{Sesi Admin masih aktif?}
    G -- Tidak --> B
    G -- Ya --> H{Pilih halaman}
    H -- Dashboard --> I[Dashboard memuat ringkasan stok dan mutasi 7 hari]
    H -- Data barang --> J[Halaman Data Barang]
    H -- Barang masuk --> K[Halaman Barang Masuk]
    H -- Barang keluar --> L[Halaman Barang Keluar]
    H -- Notifikasi --> M[Bagian Notifikasi pada Dashboard]
    H -- Laporan --> N[Halaman Laporan Persediaan]
    I --> O{Navigasi berikutnya}
    J --> O
    K --> O
    L --> O
    M --> O
    N --> O
    O -- Buka halaman lain --> F
    O -- Logout --> P[Server menghapus sesi Admin]
    P --> B
```

## 2. Data barang

```mermaid
flowchart TD
    A([Buka Data Barang]) --> B[Muat dan tampilkan daftar barang]
    B --> C{Pilih aksi}

    C -- Tambah --> D[Isi formulir barang baru]
    D --> E{Validasi formulir lolos?}
    E -- Tidak --> F[/Tampilkan validasi atau pesan error/]
    F --> D
    E -- Ya --> G{Konfirmasi tambah?}
    G -- Batal --> D
    G -- Ya --> H{Server menerima field, kategori, dan kode unik?}
    H -- Tidak --> F
    H -- Ya --> I[Simpan barang dan stok awal]
    I --> J{Stok awal lebih dari 0?}
    J -- Ya --> K[Catat stok awal sebagai barang masuk]
    J -- Tidak --> L[Selesaikan penyimpanan]
    K --> L
    L --> M[/Tampilkan berhasil dan muat ulang daftar/]
    M --> B

    C -- Edit --> N[Ubah nama, kategori, stok, atau stok minimum]
    N --> O{Validasi formulir dan data server lolos?}
    O -- Tidak --> F
    O -- Ya --> P[Simpan perubahan barang]
    P --> Q{Jumlah stok berubah?}
    Q -- Bertambah --> R[Catat selisih sebagai barang masuk]
    Q -- Berkurang --> S[Catat selisih sebagai barang keluar]
    Q -- Tetap --> T[Selesaikan perubahan]
    R --> T
    S --> T
    T --> U[/Tampilkan hasil dan muat ulang daftar/]
    U --> B

    C -- Hapus --> V[Pilih barang untuk dihapus]
    V --> W{Konfirmasi hapus?}
    W -- Batal --> B
    W -- Ya --> X[Hapus barang]
    X --> Y[Riwayat masuk dan keluar barang tersebut ikut terhapus]
    Y --> Z[/Tampilkan hasil dan muat ulang daftar/]
    Z --> B
```

## 3. Barang masuk

```mermaid
flowchart TD
    A([Buka halaman Barang Masuk]) --> B[Muat pilihan barang dan riwayat masuk]
    B --> C[Isi barang, jumlah, tanggal, dan catatan]
    C --> D{Isian valid dan jumlah minimal 1?}
    D -- Tidak --> E[/Tampilkan pesan validasi/]
    E --> C
    D -- Ya --> F{Konfirmasi transaksi?}
    F -- Batal --> C
    F -- Ya --> G{Barang terdaftar, tanggal valid, dan bukan tanggal masa depan?}
    G -- Tidak --> H[/Tampilkan pesan error/]
    H --> C
    G -- Ya --> I[Kunci baris barang untuk transaksi]
    I --> J[Simpan riwayat masuk dan tambahkan stok dalam satu transaksi database]
    J --> K{Penyimpanan berhasil?}
    K -- Tidak --> L[Batalkan transaksi database]
    L --> H
    K -- Ya --> M[Muat ulang stok dan riwayat masuk]
    M --> N[/Tampilkan pesan berhasil/]
    N --> O([Selesai])
```

## 4. Barang keluar

```mermaid
flowchart TD
    A([Buka halaman Barang Keluar]) --> B[Muat pilihan barang dan riwayat keluar]
    B --> C[Pilih barang dan isi jumlah, tanggal, serta catatan]
    C --> D{Isian valid dan jumlah minimal 1?}
    D -- Tidak --> E[/Tampilkan pesan validasi/]
    E --> C
    D -- Ya --> F{Konfirmasi transaksi?}
    F -- Batal --> C
    F -- Ya --> G{Barang terdaftar, tanggal valid, dan bukan tanggal masa depan?}
    G -- Tidak --> H[/Tampilkan pesan error/]
    H --> C
    G -- Ya --> I[Kunci baris barang dan periksa stok terbaru]
    I --> J{Jumlah tidak melebihi stok?}
    J -- Tidak --> K[/Tampilkan pesan stok tidak cukup/]
    K --> C
    J -- Ya --> L[Simpan riwayat keluar dan kurangi stok dalam satu transaksi database]
    L --> M{Penyimpanan berhasil?}
    M -- Tidak --> N[Batalkan transaksi database]
    N --> H
    M -- Ya --> O[Muat ulang stok dan riwayat keluar]
    O --> P[/Tampilkan pesan berhasil/]
    P --> Q([Selesai])
```

## 5. Notifikasi stok

```mermaid
flowchart TD
    A([Admin membuka atau memuat ulang Dashboard]) --> B[Ambil daftar barang terbaru]
    B --> C{Stok barang kurang dari atau sama dengan 0?}
    C -- Ya --> D[Kelompokkan sebagai Habis]
    C -- Tidak --> E{Stok kurang dari atau sama dengan stok minimum?}
    E -- Ya --> F[Kelompokkan sebagai Menipis]
    E -- Tidak --> G[Kelompokkan sebagai Tersedia]
    D --> H[Tampilkan jumlah dan daftar notifikasi]
    F --> H
    G --> H
    H --> I([Selesai])
```

Notifikasi dihitung ketika Dashboard dimuat. Setelah transaksi, halaman transaksi memuat ulang stok dan riwayat, tetapi tidak langsung menampilkan peringatan stok rendah.

## 6. Laporan persediaan

```mermaid
flowchart TD
    A([Buka Laporan Persediaan]) --> B[Isi awal: tanggal 1 bulan ini sampai hari ini; semua kategori]
    B --> C[Muat laporan awal]
    C --> D[Tampilkan ringkasan dan tabel laporan]
    D --> E{Ubah filter atau cetak?}
    E -- Ubah filter --> F[Atur tanggal dan kategori]
    F --> G{Tanggal valid, mulai tidak melewati akhir, dan akhir bukan masa depan?}
    G -- Tidak --> H[/Tampilkan pesan validasi/]
    H --> F
    G -- Ya --> I[Ambil dan hitung saldo awal, barang masuk, barang keluar, dan saldo akhir]
    I --> J{Data laporan berhasil dimuat?}
    J -- Tidak --> K[/Tampilkan pesan error/]
    K --> F
    J -- Ya --> D
    E -- Cetak --> L[Buka dialog cetak browser]
    L --> M([Selesai])
```
