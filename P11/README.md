# Pertemuan 11: CRUD 2.0 PPDB Online SMK Nusantara

Aplikasi web PHP 8+, MySQL (PDO), dan Bootstrap 5 untuk mengelola pendaftaran calon peserta didik baru (PPDB) di SMK Nusantara. Snapshot ini berfokus pada operasi Create, Read, Update, dan Delete (CRUD 2.0) dengan validasi berlapis dan proteksi keamanan dasar.

## Prasyarat

- PHP 8.0 atau lebih baru dengan ekstensi `pdo_mysql`.
- MySQL 8.0 atau MariaDB 10.4+ (melalui XAMPP atau Laragon).
- Browser modern dengan akses internet untuk memuat Bootstrap 5.3.3, Bootstrap Icons 1.11.3, dan Google Fonts.

## Struktur berkas

```text
P11/
├── assets/
│   └── css/
│       └── ppdb.css
├── config/
│   └── database.php
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
├── daftar.php
├── edit.php
├── hapus.php
├── index.php
├── pendaftar.php
├── README.md
├── requirements.md
└── schema.sql
```

## Cara menjalankan di localhost

1. Salin folder `P11` ke direktori web server Anda (`htdocs/P11` pada XAMPP atau `www/P11` pada Laragon).
2. Jalankan layanan Apache dan MySQL dari panel kontrol XAMPP atau Laragon.
3. Impor berkas `P11/schema.sql` melalui phpMyAdmin atau CLI MySQL untuk membuat database `ppdb_smk` beserta data awal:

```bash
mysql -u root < schema.sql
```

4. Sesuaikan konstanta `DB_HOST`, `DB_USER`, dan `DB_PASS` pada `P11/config/database.php` jika konfigurasi MySQL lokal Anda berbeda dari bawaan (`root` tanpa password).
5. Buka `http://localhost/P11/index.php` di browser.

## Skema database

Database `ppdb_smk` memiliki tiga tabel utama:

| Tabel | Peran | Kolom kunci |
|---|---|---|
| `users` | Data akun admin, pegawai, pengurus, dan siswa. | `id`, `username` (unik), `email` (unik), `role` |
| `jurusan` | Daftar lima kompetensi keahlian (`RPL`, `TKJ`, `DKV`, `AKL`, `TKR`) beserta kuota. | `id`, `kode_jurusan` (unik), `kuota` |
| `calon_siswa` | Data biodata pendaftar, nilai rapor, pilihan jurusan, dan status verifikasi. | `id`, `no_registrasi` (unik), `nisn` (unik), `jurusan_id` (FK) |

Kolom `pas_foto` tidak disertakan pada `P11/schema.sql` agar migrasi `P12/migration.sql` dapat menambahkan kolom tersebut tanpa konflik.

## Alur CRUD 2.0

- **Beranda (`index.php`)**: Menampilkan total pendaftar, rincian status verifikasi (`Diterima`, `Menunggu`, `Ditolak`), keterisian kuota per jurusan, dan lima pendaftar terbaru.
- **Create (`daftar.php`)**: Menerima input biodata dan pilihan jurusan, menjalankan validasi client-side dan server-side, lalu membuat nomor registrasi otomatis berformat `PPDB-YYYY-XXXX`.
- **Read (`pendaftar.php`)**: Menampilkan tabel pendaftar dengan pencarian kata kunci (nama, NISN, nomor registrasi, sekolah asal) serta filter berdasarkan jurusan dan status verifikasi.
- **Update (`edit.php`)**: Memperbarui biodata calon siswa, mengganti jurusan, serta mengatur `status_verifikasi`, `verified_by`, dan `catatan_verifikasi`.
- **Delete (`hapus.php`)**: Menghapus data pendaftar melalui modal konfirmasi yang mengirim permintaan `POST` beserta CSRF token.

## Kontrol keamanan

- **Prepared statements**: Semua query dinamis menggunakan `PDO::prepare()` dengan `PDO::ATTR_EMULATE_PREPARES => false` untuk mencegah SQL injection.
- **Output escaping**: Seluruh data yang dicetak ke HTML melewati helper `e()` (`htmlspecialchars` dengan `ENT_QUOTES | ENT_SUBSTITUTE` dan `UTF-8`) untuk mencegah XSS.
- **Proteksi CSRF**: Setiap form `POST` (`daftar.php`, `edit.php`, dan modal hapus di `pendaftar.php`) menyertakan token sesi melalui `csrf_field()` yang diverifikasi dengan `hash_equals()`.
- **Flash notification**: Status hasil operasi disimpan sementara di `$_SESSION['flash']` dan ditampilkan satu kali setelah redirect (pola Post-Redirect-Get).
