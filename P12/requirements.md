# Requirements — Pertemuan 12 (Tugas 10): Upload Pas Foto 3x4 (Pelengkap PPDB)

## 1. Informasi Tugas
- **Pertemuan:** 12 (Tugas 10)
- **Topik:** Fitur Upload File & Gambar (`$_FILES`) sebagai Pelengkap Aplikasi CRUD PPDB
- **Studi Kasus:** PPDB Online SMK Nusantara (lanjutan dari P11)
- **Teknologi:** PHP 8+ (`$_FILES`, `finfo` / `getimagesize`), MySQL, HTML5 (`multipart/form-data`), JavaScript (image preview), Bootstrap 5
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [PWeb - 0 Pengantar Web Programming (Bagian 10: Latihan Membuat Upload Foto)](https://fajarbaskoro.blogspot.com/2018/02/pweb-0-pengantar-web-programming.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/11/membuat-upload-pas-foto-pelengkap.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/11/pemweb-12-membuat-upload-pas-foto.html`
  - I Dewa Gede Putra Susila (5025251196): `https://dewasusila.blogspot.com/2026/12/tugas-ppdb-pas-foto.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Migrasi Database (`migration.sql`):**
   - Menambahkan kolom `pas_foto VARCHAR(255)` (atau `foto`) pada tabel `calon_siswa` / `pendaftar` untuk menyimpan nama file foto.
2. **Form Upload & Preview Client-Side:**
   - Form menggunakan `enctype="multipart/form-data"` dengan `<input type="file" name="pas_foto" accept="image/jpeg,image/png">`.
   - Preview gambar langsung di browser sebelum form dikirim.
3. **Validasi & Penyimpanan Server-Side (`$_FILES`):**
   - Cek error upload (`UPLOAD_ERR_OK`), ukuran maksimal file (mis. `<= 2 MB`), dan tipe MIME asli menggunakan `finfo_file()` / `getimagesize()` (hanya izinkan JPG/PNG).
   - Generate nama file unik (mis. timestamp + random bytes) dan simpan ke folder `uploads/foto/` via `move_uploaded_file()`.
   - Lindungi folder `uploads/` (`.htaccess` agar tidak mengeksekusi script PHP).
4. **Integrasi ke Seluruh Operasi CRUD:**
   - **Create:** Simpan data siswa + nama file foto.
   - **Read:** Tampilkan thumbnail pas foto 3×4 di tabel pendaftar dan halaman detail siswa.
   - **Update:** Pertahankan foto lama jika user tidak mengunggah foto baru; jika mengganti foto, hapus file lama dengan `unlink()`.
   - **Delete:** Hapus file foto fisik di `uploads/foto/` dengan `unlink()` saat data pendaftar dihapus.

## 4. Rencana Struktur Berkas
```text
P12/
├── requirements.md
├── README.md
├── migration.sql
├── uploads/
│   └── foto/
│       └── .htaccess
├── config/
│   └── database.php
├── index.php
├── daftar.php
├── pendaftar.php
├── edit.php
└── hapus.php
```

## 5. Deliverables
- Aplikasi PPDB dari P11 yang sudah mendukung upload, tampil, edit, dan hapus pas foto 3×4.
- File SQL migrasi/skema lengkap dan dokumentasi alur validasi `$_FILES` beserta screenshot.
