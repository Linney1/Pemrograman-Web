# Requirements — Pertemuan 11 (Tugas 9): Melanjutkan CRUD 2.0 (PPDB Online SMK Nusantara)

## 1. Informasi Tugas
- **Pertemuan:** 11 (Tugas 9)
- **Topik:** Pengembangan Aplikasi CRUD Lanjutan (CRUD 2.0) dengan PHP, MySQL & Bootstrap 5
- **Studi Kasus:** PPDB Online SMK Nusantara (lanjutan dari P9 & P10)
  *(Catatan: Sebagian mahasiswa menggunakan studi kasus alternatif `LaundryCrafty`, namun mayoritas kelas melanjutkan `PPDB Online SMK Nusantara` agar terhubung langsung ke P12–P14.)*
- **Teknologi:** PHP 8+, MySQL (`PDO`/`mysqli`), Bootstrap 5, HTML5/CSS3
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [CRUD 2 - Pendaftaran Siswa Baru](https://fajarbaskoro.blogspot.com/2022/11/crud-2-pendaftaran-siswa-baru.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/11/crud-2-pendaftaran-siswa-baru.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/11/pemweb-p11-crud-20.html`
  - Jonathan Evan Roestamadji (5025251026): `https://pemrogramanweb026.blogspot.com/2026/11/melanjutkan-crud-pendaftaran-siswa-baru.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Upgrade UI & Pengalaman Pengguna:**
   - Menggunakan Bootstrap 5 yang rapi dan responsif untuk halaman utama PPDB, form pendaftaran, tabel daftar pendaftar, dan form edit.
2. **Fitur CRUD 2.0:**
   - **Create:** Pendaftaran calon siswa lengkap (nomor registrasi otomatis, biodata, pilihan jurusan dari tabel `jurusan`, nilai/sekolah asal).
   - **Read:** Tabel pendaftar dengan pencarian/filter berdasarkan nama/jurusan/status dan ringkasan statistik pendaftar.
   - **Update:** Edit data calon siswa + pembaruan status verifikasi (`Menunggu`, `Diterima`, `Ditolak`).
   - **Delete:** Hapus data dengan dialog konfirmasi sebelum eksekusi.
3. **Validasi & Keamanan:**
   - Validasi input server-side dan client-side, pesan error/sukses (flash notification).
   - Prepared statements, `htmlspecialchars()`, dan CSRF token pada form POST.

## 4. Rencana Struktur Berkas
```text
P11/
├── requirements.md
├── README.md
├── schema.sql
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   └── functions.php
├── index.php
├── daftar.php
├── pendaftar.php
├── edit.php
└── hapus.php
```

## 5. Deliverables
- Aplikasi PHP + MySQL CRUD 2.0 **PPDB Online SMK Nusantara** yang berjalan di localhost.
- Skema database `.sql` terbaru, source code di GitHub, dan blog/README berisi alur CRUD serta screenshot fitur Create, Read, Update, Delete.
