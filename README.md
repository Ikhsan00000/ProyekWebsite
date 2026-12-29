# Aplikasi Perpustakaan Sederhana

Proyek Akhir Mata Kuliah **Pemrograman Web Dasar**
## 1. Deskripsi Proyek
Aplikasi Perpustakaan Sederhana merupakan aplikasi berbasis web yang dikembangkan untuk membantu pengelolaan data perpustakaan, meliputi data buku, kategori, anggota, serta transaksi peminjaman dan pengembalian. Aplikasi ini juga menyediakan katalog buku yang dapat diakses oleh pengunjung tanpa melalui proses autentikasi.

## 2. Fitur Aplikasi
### 2.1 Katalog Buku Publik (`Main/index.php`)
Pengunjung dapat melihat koleksi buku, melakukan pencarian berdasarkan judul, penulis, atau kode buku, serta menyaring buku berdasarkan kategori.
### 2.2 Autentikasi Pengguna (`Auth/`)
Tersedia fitur registrasi, *login*, dan *logout* berbasis *session*. Kata sandi disimpan dalam bentuk *hash* menggunakan `password_hash()` dan diverifikasi menggunakan `password_verify()`. Akun yang dibuat melalui halaman registrasi memperoleh peran **petugas**.
### 2.3 Manajemen Buku (`pages/dashboard.php`, `tambah.php`, `edit.php`, `hapus.php`)
Halaman *dashboard* menampilkan ringkasan statistik perpustakaan, yaitu jumlah buku, kategori, anggota aktif, dan peminjaman yang sedang berlangsung. Pengelola dapat menambah, melihat, mengubah, dan menghapus data buku, termasuk mengunggah gambar sampul berformat JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
### 2.4 Manajemen Kategori (`pages/kategori.php`)
Pengelolaan data kategori buku. Setiap kategori dapat memiliki banyak buku (relasi *one-to-many*).
### 2.5 Manajemen Anggota (`pages/anggota.php`)
Pengelolaan data anggota perpustakaan, dilengkapi pencarian berdasarkan kode, nama, atau nomor telepon.
### 2.6 Peminjaman dan Pengembalian (`pages/peminjaman.php`)
Pencatatan transaksi dengan penyesuaian stok buku secara otomatis. Peminjaman hanya dapat dilakukan oleh anggota berstatus aktif dan selama stok mencukupi. Keterlambatan pengembalian dikenakan denda sebesar **Rp1.000 per hari**.

## 3. Aspek Keamanan dan Integritas Data
- Query yang menerima masukan pengguna menggunakan *prepared statements* untuk mencegah *SQL Injection*.
- Data yang ditampilkan ke halaman disaring menggunakan `htmlspecialchars()` untuk mencegah *Cross-Site Scripting* (XSS).
- ID *session* diperbarui setelah *login* berhasil.
- Berkas unggahan divalidasi berdasarkan ekstensi, ukuran, dan isi gambar.
- Transaksi peminjaman, pengembalian, dan penghapusan riwayat menggunakan *database transaction*.
- Buku, kategori, dan anggota yang masih digunakan oleh data lain tidak dapat dihapus.

## 4. Struktur Basis Data

Basis data `proyek_web` terdiri atas lima tabel.

| Tabel | Keterangan |
| :--- | :--- |
| `users` | Akun admin dan petugas |
| `kategori` | Data kategori buku |
| `buku` | Data buku, stok, dan nama berkas sampul |
| `anggota` | Data anggota perpustakaan |
| `peminjaman` | Transaksi peminjaman dan pengembalian |

## 5. Struktur Direktori

```
Proyek UAS/
├── Auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── config/
│   ├── config.php
│   └── function.php
├── Main/
│   └── index.php
├── pages/
│   ├── dashboard.php
│   ├── tambah.php
│   ├── edit.php
│   ├── hapus.php
│   ├── kategori.php
│   ├── anggota.php
│   └── peminjaman.php
├── resource/
│   ├── image/
│   └── Style/
│       └── style.css
├── database.sql
├── proyek_web.sql
├── index.php
└── README.md
```

Berkas `database.sql` digunakan untuk instalasi awal, sedangkan `proyek_web.sql` merupakan hasil ekspor basis data dari phpMyAdmin.

## 6. Panduan Instalasi

1. Tempatkan folder proyek di dalam direktori `htdocs` pada instalasi XAMPP, misalnya `D:\xampp\htdocs\Website\Proyek UAS`.
2. Buka **XAMPP Control Panel**, kemudian jalankan **Apache** dan **MySQL**.
3. Akses `http://localhost/phpmyadmin` melalui peramban.
4. Buka tab **Import**, pilih berkas `database.sql`, kemudian klik **Import** atau **Go**. Basis data beserta data awal akan dibuat secara otomatis.
5. Sesuaikan konfigurasi pada `config/config.php` dengan pengaturan MySQL yang digunakan. Konfigurasi bawaan: *host* `localhost`, *user* `root`, kata sandi kosong, dan basis data `proyek_web`.
6. Akses aplikasi melalui `http://localhost/Website/Proyek%20UAS/`. Alamat ini menyesuaikan lokasi folder proyek.

> **Perhatian:** Mengimpor `database.sql` akan menghapus dan membuat ulang tabel pada basis data `proyek_web`. Cadangkan data terlebih dahulu apabila diperlukan.

## 7. Akun Demonstrasi

| Peran | *Username* | Kata Sandi |
| :--- | :--- | :--- |
| Admin | `admin` | `admin123` |
| Petugas | `petugas1` | `petugas123` |
