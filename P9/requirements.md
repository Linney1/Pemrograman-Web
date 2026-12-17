# Requirements — Pertemuan 9 (Tugas 7): Backend & PHP Dasar (CRUD v1)

## 1. Informasi Tugas
- **Pertemuan:** 9 (Tugas 7)
- **Topik:** Pengenalan Server-Side Programming dengan PHP & MySQL (CRUD Dasar)
- **Studi Kasus:** Aplikasi Pendaftaran Siswa Baru v1 (pondasi untuk rangkaian PPDB SMK di P10–P14)
- **Teknologi:** PHP 8+, MySQL / MariaDB (`mysqli` atau `PDO`), HTML5, CSS3 / Bootstrap 5, XAMPP / Laragon
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [PWeb - 0 Pengantar Web Programming (Bagian 9 & 10)](https://fajarbaskoro.blogspot.com/2018/02/pweb-0-pengantar-web-programming.html)
  - [Pemrograman Web - Materi Ajar](https://fajarbaskoro.blogspot.com/2025/08/pemrograman-web-materi-ajar.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/11/backend-dan-php-hypertext-prepocessor.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/11/pemweb-9-php.html`
  - Jonathan Evan Roestamadji (5025251026): `https://pemrogramanweb026.blogspot.com/2026/11/backend-dan-php.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Database MySQL (`pendaftaran_siswa`):**
   - Tabel `calon_siswa`: `id` (INT PK AI), `nama` (VARCHAR), `alamat` (VARCHAR/TEXT), `jenis_kelamin` (VARCHAR), `agama` (VARCHAR), `sekolah_asal` (VARCHAR).
2. **Alur CRUD Lengkap:**
   - **Landing (`index.php`):** Menu navigasi ke Daftar Baru & Pendaftar, plus notifikasi status (`?status=sukses/gagal`).
   - **Create (`form-daftar.php` + `proses-pendaftaran.php`):** Form input via `$_POST` dan query `INSERT`.
   - **Read (`list-siswa.php`):** Menampilkan daftar pendaftar dalam tabel HTML dari query `SELECT` beserta total jumlah pendaftar.
   - **Update (`form-edit.php` + `proses-edit.php`):** Mengambil data berdasarkan `$_GET['id']`, menampilkan nilai lama, dan menyimpan perubahan (`UPDATE`).
   - **Delete (`hapus.php`):** Menghapus data berdasarkan `id` (`DELETE`).
3. **Keamanan Dasar:**
   - Gunakan prepared statements (`mysqli_prepare` / `PDO::prepare`) untuk mencegah SQL injection.
   - Gunakan `htmlspecialchars()` saat menampilkan output ke HTML untuk mencegah XSS.

## 4. Rencana Struktur Berkas
```text
P9/
├── requirements.md
├── README.md
├── database.sql
├── config.php
├── index.php
├── form-daftar.php
├── proses-pendaftaran.php
├── list-siswa.php
├── form-edit.php
├── proses-edit.php
└── hapus.php
```

## 5. Deliverables
- Source code PHP + file ekspor `.sql` database.
- Dokumentasi (`README.md` dan blog) yang menjelaskan konsep dasar PHP (`$_POST`/`$_GET`, `include`/`require`, koneksi MySQL), struktur folder, cara menjalankan di localhost (XAMPP/Laragon), serta screenshot setiap halaman CRUD.
