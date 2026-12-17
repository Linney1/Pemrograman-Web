# Requirements — Pertemuan 10 (Tugas 8): Database untuk Backend (RDBMS vs NoSQL & Desain PPDB SMK Nusantara)

## 1. Informasi Tugas
- **Pertemuan:** 10 (Tugas 8)
- **Topik:** Pemilihan Database Backend (RDBMS/MySQL vs NoSQL/MongoDB) & Desain Database Relasional
- **Studi Kasus:** Sistem PPDB Online SMK Nusantara
- **Teknologi:** MySQL / MariaDB, MongoDB (konsep/perbandingan), PHP (`PDO`/`mysqli`), ERD
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [PWeb - Penggunaan dan Pemilihan Database untuk Back End](https://fajarbaskoro.blogspot.com/2018/04/pweb-penggunaan-dan-pemilihan-database.html)
  - [Mini Project - PPDB Online SMK 1](https://fajarbaskoro.blogspot.com/2026/05/mini-project-ppdb-online-smk-1.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/11/pweb-penggunaan-dan-pemilihan-database.html`
  - Jonathan Evan Roestamadji (5025251026): `https://pemrogramanweb026.blogspot.com/2026/11/latihan-database-rdbms-dan-mongodb.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/11/pemweb-10-database-untuk-backend.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Analisis Perbandingan RDBMS (MySQL) vs NoSQL (MongoDB):**
   - Penjelasan model penyimpanan (tabel relasional vs dokumen JSON/BSON), skema (strict vs dynamic), relasi/JOIN, kepatuhan ACID, skalabilitas, kelebihan & kekurangan, serta justifikasi pemilihan **MySQL** untuk kasus PPDB Online SMK Nusantara.
   - Contoh pemodelan data pendaftar yang sama dalam format SQL tabel relasional vs dokumen JSON MongoDB.
2. **Spesifikasi & Desain ERD PPDB Online SMK Nusantara:**
   - PRD/spesifikasi sistem PPDB dan Entity Relationship Diagram (ERD) relasi antar tabel (PK & FK).
3. **Implementasi Skema MySQL (`schema.sql`) & Koneksi PHP:**
   - Tabel inti yang disarankan agar selaras sampai P14:
     - `users` (akun admin/petugas/siswa)
     - `jurusan` (kode jurusan, nama jurusan, kuota)
     - `calon_siswa` / `pendaftar` (biodata siswa, relasi ke `jurusan` dan `users`, status verifikasi)
   - Seed data awal (jurusan SMK & akun admin default) dan uji koneksi PHP (`config/database.php`).

## 4. Rencana Struktur Berkas
```text
P10/
├── requirements.md
├── README.md           # Berisi analisis RDBMS vs MongoDB, ERD, dan cara setup
├── SPESIFIKASI.md      # PRD & rancangan sistem PPDB Online SMK Nusantara
├── schema.sql          # DDL CREATE DATABASE/TABLE + seed data awal
└── config/
    └── database.php    # Uji koneksi PHP ke database ppdb_smk
```

## 5. Deliverables
- Dokumen analisis RDBMS (MySQL) vs NoSQL (MongoDB) + diagram ERD.
- Skrip SQL (`schema.sql`) yang siap dijalankan di phpMyAdmin / MySQL CLI.
- Koneksi PHP yang terverifikasi ke database, beserta screenshot ERD & tabel di phpMyAdmin.
