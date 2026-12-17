# Pertemuan 12: Upload Pas Foto 3x4 (PPDB Online SMK Nusantara)

Snapshot mandiri lanjutan dari Pertemuan 11 yang menambahkan fitur unggah, preview client-side, tampilan detail, penggantian, dan penghapusan pas foto 3x4 menggunakan `$_FILES`, `finfo_file()`, `getimagesize()`, dan proteksi direktori `.htaccess`.

## Prasyarat

- PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql` dan `fileinfo` aktif pada `php.ini`.
- MySQL 8.0 atau MariaDB 10.4+ (melalui XAMPP atau Laragon).
- Direktori `P12/uploads/foto/` memiliki izin tulis bagi proses web server.

## Struktur berkas

```text
P12/
├── assets/
│   ├── css/
│   │   └── ppdb.css
│   └── js/
│       └── upload-preview.js
├── config/
│   └── database.php
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── uploads/
│   └── foto/
│       ├── .gitkeep
│       └── .htaccess
├── daftar.php
├── detail.php
├── edit.php
├── hapus.php
├── index.php
├── migration.sql
├── pendaftar.php
├── README.md
├── requirements.md
└── schema.sql
```

## Cara instalasi di XAMPP atau Laragon

1. Salin folder `P12` ke `htdocs/P12` (XAMPP) atau `www/P12` (Laragon).
2. Aktifkan ekstensi `extension=fileinfo` pada `php.ini` jika belum aktif, lalu restart Apache.
3. Pilih salah satu langkah database berikut:
   - **Upgrade dari P11** (database `ppdb_smk` sudah ada): jalankan `P12/migration.sql` untuk menambahkan kolom `pas_foto`:
     ```bash
     mysql -u root < migration.sql
     ```
   - **Instalasi baru**: impor `P12/schema.sql` untuk membuat seluruh tabel dan data awal:
     ```bash
     mysql -u root < schema.sql
     ```
4. Sesuaikan kredensial pada `P12/config/database.php` jika diperlukan.
5. Buka `http://localhost/P12/index.php` di browser.

## Pipeline validasi `$_FILES`

Fungsi `upload_pas_foto()` pada `P12/includes/functions.php` memproses setiap berkas unggahan melalui tujuh tahap berurutan:

1. **Pemeriksaan status unggah**: Memastikan `$_FILES['pas_foto']['error'] === UPLOAD_ERR_OK` dan menampilkan pesan spesifik untuk `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_FORM_SIZE`, atau `UPLOAD_ERR_PARTIAL`.
2. **Validasi ukuran berkas**: Menolak berkas kosong atau lebih besar dari `2 MB` (`2097152` byte).
3. **Verifikasi sumber unggah**: Memanggil `is_uploaded_file($tmpPath)` untuk memastikan berkas berasal dari HTTP POST upload.
4. **Deteksi MIME asli**: Membaca isi berkas menggunakan `finfo_file()` (`FILEINFO_MIME_TYPE`) dan hanya menerima `image/jpeg` atau `image/png`.
5. **Verifikasi header gambar**: Memanggil `getimagesize($tmpPath)` dan memastikan tipe gambar adalah `IMAGETYPE_JPEG` atau `IMAGETYPE_PNG`.
6. **Penamaan file unik**: Membentuk nama baru `foto_YYYYMMDD_HHMMSS_<16-hex>.<ext>` memakai `bin2hex(random_bytes(8))` agar nama berkas asli dari pengguna tidak dipakai langsung.
7. **Pemindahan berkas**: Memindahkan berkas ke `uploads/foto/` menggunakan `move_uploaded_file()`.

## Keamanan direktori unggahan

Berkas `P12/uploads/foto/.htaccess` memblokir eksekusi skrip di dalam folder foto dengan aturan berikut:

- `Options -Indexes` menonaktifkan daftar direktori.
- `php_flag engine off` mematikan interpreter PHP pada folder tersebut.
- `<FilesMatch "\.(php|phtml|phar|php[0-9])$">Require all denied</FilesMatch>` menolak akses langsung ke berkas ber-ekstensi PHP.

Fungsi `delete_pas_foto()` menerapkan `basename()` sebelum memanggil `unlink()` sehingga nilai kolom tidak dapat melakukan path traversal keluar dari `uploads/foto/`.

## Integrasi pada operasi CRUD

- **Create (`daftar.php`)**: Form menggunakan `enctype="multipart/form-data"` dengan preview 3x4 langsung dari `assets/js/upload-preview.js`. Jika query `INSERT` gagal, berkas yang baru diunggah langsung dihapus kembali.
- **Read (`pendaftar.php` & `detail.php`)**: Tabel pendaftar menampilkan thumbnail pas foto 3x4 yang terhubung ke halaman kartu detail siswa (`detail.php`).
- **Update (`edit.php`)**: Mengosongkan input foto akan mempertahankan foto lama. Mengunggah foto baru akan menyimpan berkas pengganti dan menghapus berkas lama via `unlink()`.
- **Delete (`hapus.php`)**: Menghapus baris pada tabel `calon_siswa` melalui `POST` + CSRF lalu menghapus berkas fisik pas foto di `uploads/foto/`.
