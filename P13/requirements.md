# Requirements — Pertemuan 13 (Tugas 11): PHP Manajemen User & Login Multi-User Level

## 1. Informasi Tugas
- **Pertemuan:** 13 (Tugas 11)
- **Topik:** Autentikasi Multi-User, Session Management, dan Role-Based Access Control (RBAC)
- **Studi Kasus:** Login Multi-User & Manajemen Akun pada PPDB Online SMK Nusantara
- **Teknologi:** PHP 8+ (Sessions, `password_hash`/`password_verify`), MySQL, Bootstrap 5
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [PHP - Manajemen User](https://fajarbaskoro.blogspot.com/2021/12/php-manajemen-user.html)
  - [Mengelola Hak Akses User](https://fajarbaskoro.blogspot.com/2022/12/mengelola-hak-akses-user.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/11/php-manajemen-user.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/12/pemweb-13-membuat-login-multi-user.html`
  - Jonathan Evan Roestamadji (5025251026): `https://pemrogramanweb026.blogspot.com/2026/12/membuat-login-multi-user-dengan-php-dan.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Tabel User (`users`):**
   - Kolom: `id` (INT PK AI), `nama_lengkap`, `username` / `email` (UNIQUE), `password` (hashed dengan `password_hash()`), `level` / `role` (`admin`, `pegawai`, `pengurus` — dan/atau `siswa` jika terintegrasi pendaftaran siswa), `status_aktif`, `created_at`.
2. **Alur Login & Logout:**
   - `login.php` + proses verifikasi via prepared statement dan `password_verify()`.
   - Inisialisasi session (`session_start()`, `session_regenerate_id(true)`), simpan user ID, username, dan role ke `$_SESSION`.
   - `logout.php` membersihkan session dan `session_destroy()`.
3. **Pembagian Hak Akses (RBAC) & Halaman per Level:**
   - **Admin:** Akses penuh — kelola data pendaftar PPDB + halaman **Manajemen User** (Create, Read, Update role/password, Activate/Deactivate, Delete user, dengan proteksi agar admin tidak menghapus/menurunkan level dirinya sendiri).
   - **Pegawai / Staff:** Akses operasional — melihat, mencari, dan memverifikasi data pendaftar PPDB (tanpa akses manajemen user).
   - **Pengurus:** Akses *read-only* — melihat rekap statistik dan daftar pendaftar tanpa hak edit/hapus.
   - *(Opsional `siswa`: hanya melihat status pendaftaran dan data dirinya sendiri.)*
4. **Proteksi Halaman (`auth_guard.php`):**
   - Setiap halaman terproteksi memeriksa status login dan role user; redirect ke `login.php` atau tampilkan pesan akses ditolak jika role tidak sesuai.

## 4. Rencana Struktur Berkas
```text
P13/
├── requirements.md
├── README.md
├── schema.sql
├── config/
│   └── database.php
├── includes/
│   ├── auth_guard.php
│   └── header.php
├── login.php
├── logout.php
├── dashboard_admin.php
├── dashboard_pegawai.php
├── dashboard_pengurus.php
└── admin/
    └── users.php           # CRUD Manajemen User khusus Admin
```

## 5. Deliverables
- Sistem login multi-user dan panel manajemen user yang terintegrasi dengan database PPDB.
- Skema SQL + akun demo untuk masing-masing role (Admin, Pegawai, Pengurus) di `README.md`/blog beserta screenshot uji login tiap level dan proteksi akses.
