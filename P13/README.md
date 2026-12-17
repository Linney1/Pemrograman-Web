# Pertemuan 13: Autentikasi multi-user dan manajemen akun PPDB

Snapshot mandiri ini mengimplementasikan autentikasi multi-user, manajemen sesi, dan Role-Based Access Control (RBAC) untuk aplikasi **PPDB Online SMK Nusantara**.

## Arsitektur berkas

Daftar berikut mencocokkan struktur direktori `P13/`:

```text
P13/
	admin/
		users.php
	assets/
		css/
			ppdb.css
	config/
		database.php
	includes/
		auth_guard.php
		footer.php
		functions.php
		header.php
	uploads/
		foto/
			.gitkeep
			.htaccess
	daftar.php
	dashboard_admin.php
	dashboard_pegawai.php
	dashboard_pengurus.php
	dashboard_siswa.php
	edit.php
	hapus.php
	index.php
	login.php
	logout.php
	pendaftar.php
	README.md
	requirements.md
	schema.sql
```

## Matriks hak akses (RBAC)

Setiap halaman terproteksi memanggil `require_login()` atau `require_role()` dari `includes/auth_guard.php`. Pengguna yang belum login diarahkan ke `login.php`, dan pengguna dengan role yang tidak diizinkan menerima halaman HTTP 403.

| Halaman | Admin | Pegawai | Pengurus | Siswa | Tamu |
| :--- | :---: | :---: | :---: | :---: | :---: |
| `index.php` | Redirect dashboard | Redirect dashboard | Redirect dashboard | Redirect dashboard | Beranda publik |
| `login.php` | Redirect dashboard | Redirect dashboard | Redirect dashboard | Redirect dashboard | Form login |
| `dashboard_admin.php` | Penuh | 403 | 403 | 403 | Redirect login |
| `dashboard_pegawai.php` | Penuh | Penuh | 403 | 403 | Redirect login |
| `dashboard_pengurus.php` | Penuh | 403 | Read-only | 403 | Redirect login |
| `dashboard_siswa.php` | 403 | 403 | 403 | Status pribadi | Redirect login |
| `daftar.php` | Tambah | Tambah | 403 | Daftar sekali | Daftar baru |
| `pendaftar.php` | Lihat, edit, hapus | Lihat, edit | Read-only | 403 | Redirect login |
| `edit.php` | Edit dan verifikasi | Edit dan verifikasi | 403 | 403 | Redirect login |
| `hapus.php` | Hapus (POST + CSRF) | 403 | 403 | 403 | Redirect login |
| `admin/users.php` | CRUD user penuh | 403 | 403 | 403 | Redirect login |

## Akun demo

Berkas `schema.sql` mengisi empat akun demo ke tabel `users`. Semua akun demo menggunakan password `password`.

| Role | Username | Email | Dashboard tujuan |
| :--- | :--- | :--- | :--- |
| `admin` | `admin` | `admin@smknusantara.sch.id` | `dashboard_admin.php` |
| `pegawai` | `pegawai` | `pegawai@smknusantara.sch.id` | `dashboard_pegawai.php` |
| `pengurus` | `pengurus` | `pengurus@smknusantara.sch.id` | `dashboard_pengurus.php` |
| `siswa` | `siswa` | `siswa@smknusantara.sch.id` | `dashboard_siswa.php` |

## Pengamanan sesi dan akun

Implementasi autentikasi menerapkan langkah keamanan berikut:

- **Prepared statement PDO**: `login.php` dan seluruh query database menonaktifkan `PDO::ATTR_EMULATE_PREPARES`.
- **Verifikasi bcrypt**: `login.php` memeriksa password menggunakan `password_verify()`, dan `admin/users.php` menyimpan password baru menggunakan `password_hash($password, PASSWORD_DEFAULT)`.
- **Pemeriksaan status aktif**: Akun dengan `status_aktif = 0` ditolak pada saat login.
- **Regenerasi ID sesi**: `login.php` memanggil `session_regenerate_id(true)` setelah kredensial terverifikasi.
- **Cookie sesi aman**: `start_secure_session()` mengatur `httponly = true` dan `samesite = Lax`.
- **Pembersihan logout**: `logout.php` mengosongkan `$_SESSION`, menghapus cookie sesi, dan memanggil `session_destroy()`.
- **Proteksi CSRF**: Seluruh aksi POST (login, daftar, edit, hapus, dan manajemen user) memvalidasi token `csrf_token` dengan `hash_equals()`.
- **Proteksi diri admin**: `admin/users.php` memblokir admin yang mencoba menghapus, menurunkan role, atau menonaktifkan akunnya sendiri baik di antarmuka maupun di server.

## Cara menjalankan di XAMPP atau Laragon

1. Salin folder `P13` ke direktori web server Anda (`C:\xampp\htdocs\P13` atau `C:\laragon\www\P13`).
2. Jalankan layanan **Apache** dan **MySQL** dari panel kontrol XAMPP atau Laragon.
3. Buka **phpMyAdmin**, pilih menu **Import**, lalu unggah berkas `P13/schema.sql`. Proses ini membuat database `ppdb_smk` beserta tiga tabel (`users`, `jurusan`, `calon_siswa`) dan data awal.
4. Sesuaikan kredensial database pada `config/database.php` jika MySQL lokal Anda menggunakan password root atau port selain `3306`.
5. Buka `http://localhost/P13/login.php` di browser, lalu uji login menggunakan keempat akun demo.

## Daftar periksa requirements

- [x] Tabel `users` dengan kolom `id`, `nama_lengkap`, `username`, `email`, `password` (bcrypt), `role`, `status_aktif`, `created_at`, dan `updated_at`.
- [x] Alur `login.php` dengan prepared statement, `password_verify()`, cek `status_aktif`, dan `session_regenerate_id(true)`.
- [x] Alur `logout.php` dengan pembersihan `$_SESSION`, cookie, dan `session_destroy()`.
- [x] Pembagian dashboard per level: `dashboard_admin.php`, `dashboard_pegawai.php`, `dashboard_pengurus.php`, dan `dashboard_siswa.php`.
- [x] Modul proteksi `includes/auth_guard.php` dengan tampilan 403 Access Denied.
- [x] Panel CRUD `admin/users.php` khusus admin dengan proteksi agar admin tidak dapat menghapus, menurunkan role, atau menonaktifkan akun sendiri.
