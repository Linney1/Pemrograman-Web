# Pertemuan 9 (Tugas 7): Aplikasi Pendaftaran Siswa Baru v1 (PHP & MySQL CRUD)

Aplikasi ini mengimplementasikan operasi Create, Read, Update, dan Delete (CRUD) menggunakan PHP 8+ dan MySQL melalui ekstensi `mysqli`. Proyek ini menjadi fondasi dasar untuk rangkaian sistem PPDB Online SMK Nusantara pada Pertemuan 10 hingga Pertemuan 14.

## Konsep PHP dan MySQL yang diterapkan

Setiap berkas pada direktori `P9/` menerapkan mekanisme inti pemrograman sisi server berikut:

- **Koneksi terpusat (`require_once`)**: Berkas `config.php` membuka koneksi `mysqli` ke database `pendaftaran_siswa` dengan charset `utf8mb4` dan menghentikan eksekusi dengan status HTTP 500 jika koneksi gagal. Seluruh halaman memuat berkas ini dengan `require_once`.
- **Pengiriman data `$_POST` dan `$_GET`**: Formulir pada `form-daftar.php` dan `form-edit.php` mengirim input melalui metode `POST` ke `proses-pendaftaran.php` dan `proses-edit.php`. Parameter `id` untuk membaca atau menghapus baris tertentu dikirim melalui query string `$_GET['id']`, dan status notifikasi dikirim lewat `$_GET['status']`.
- **Prepared statement (`mysqli_prepare`)**: Semua query yang menerima input pengguna (`INSERT`, `SELECT ... WHERE id = ?`, `UPDATE`, `DELETE`) mengikat parameter melalui `mysqli_stmt_bind_param` untuk mencegah SQL injection.
- **Escaping output (`htmlspecialchars`)**: Seluruh data dari database yang dicetak ke HTML dibungkus `htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8')` untuk mencegah Cross-Site Scripting (XSS).

## Struktur berkas

Direktori `P9/` berisi berkas berikut:

```text
P9/
├── assets/
│   └── css/
│       └── style.css          # Token warna, tipografi, dan gaya antarmuka
├── config.php                 # Koneksi mysqli ke database pendaftaran_siswa
├── database.sql               # Skema database pendaftaran_siswa dan 3 data awal
├── form-daftar.php            # Formulir tambah calon siswa (Create)
├── form-edit.php              # Formulir ubah data calon siswa (Update)
├── hapus.php                  # Penghapusan data berdasarkan id (Delete)
├── index.php                  # Halaman beranda, ringkasan jumlah, dan notifikasi status
├── list-siswa.php             # Tabel daftar calon siswa dan tombol aksi (Read)
├── proses-edit.php            # Pemrosesan query UPDATE dengan prepared statement
├── proses-pendaftaran.php     # Pemrosesan query INSERT dengan prepared statement
├── README.md                  # Dokumentasi proyek
└── requirements.md            # Spesifikasi tugas Pertemuan 9
```

## Cara menjalankan di localhost (XAMPP atau Laragon)

Ikuti langkah berikut untuk menjalankan aplikasi secara lokal:

1. Jalankan layanan **Apache** dan **MySQL** dari panel kontrol XAMPP atau Laragon.
2. Salin folder `P9` ke direktori web root (`C:\xampp\htdocs\P9` untuk XAMPP atau `C:\laragon\www\P9` untuk Laragon).
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu pilih berkas `P9/database.sql` dan jalankan proses impor.
4. Sesuaikan nilai `$dbHost`, `$dbUser`, `$dbPass`, dan `$dbName` di `P9/config.php` jika kredensial MySQL lokal Anda berbeda dari bawaan (`root` tanpa kata sandi).
5. Buka `http://localhost/P9/index.php` pada peramban.

Jika Anda memakai MySQL CLI, impor database dengan perintah berikut:

```bash
mysql -u root < database.sql
```

## Daftar cek pemenuhan kebutuhan

- [x] Database `pendaftaran_siswa` dan tabel `calon_siswa` (`id`, `nama`, `alamat`, `jenis_kelamin`, `agama`, `sekolah_asal`) disertai 3 data contoh di `database.sql`.
- [x] Halaman beranda `index.php` dengan navigasi ke Daftar Baru dan Pendaftar, serta notifikasi `?status=sukses` dan `?status=gagal`.
- [x] Alur Create melalui `form-daftar.php` dan `proses-pendaftaran.php` menggunakan `$_POST` dan `mysqli_prepare`.
- [x] Alur Read melalui `list-siswa.php` menampilkan tabel pendaftar dengan `htmlspecialchars()`, total pendaftar, dan aksi Edit serta Hapus.
- [x] Alur Update melalui `form-edit.php` dan `proses-edit.php` menggunakan `$_GET['id']` dan `mysqli_prepare`.
- [x] Alur Delete melalui `hapus.php` menggunakan `$_GET['id']` dan `mysqli_prepare`.

## Deliverables GitHub dan blog

- Source code PHP lengkap beserta berkas `database.sql` pada repositori GitHub di direktori `P9/`.
- Dokumentasi pada `README.md` ini dan artikel blog yang memuat penjelasan alur CRUD, konsep `mysqli_prepare`, serta tangkapan layar dari `index.php`, `form-daftar.php`, `list-siswa.php`, `form-edit.php`, dan notifikasi setelah penghapusan data.
