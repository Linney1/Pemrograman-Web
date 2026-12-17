# Requirements — Pertemuan 14 (Tugas 12): Membuat Laporan PDF dengan Library FPDF

## 1. Informasi Tugas
- **Pertemuan:** 14 (Tugas 12)
- **Topik:** Pembuatan Laporan PDF Dinamis dari Database MySQL menggunakan Library FPDF
- **Studi Kasus:** PPDB Online SMK Nusantara — Laporan Rekap Pendaftar & Bukti Pendaftaran Siswa
- **Teknologi:** PHP 8+, Library **FPDF** (`fpdf.php` + `font/`), MySQL
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [Membuat Laporan PDF — Pak Fajar Baskoro](https://fajarbaskoro.blogspot.com/2022/11/membuat-laporan-pdf.html) *(menggunakan **FPDF**)*
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/12/membuat-laporan-pdf.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/12/pemweb-14-membuat-laporan-pdf.html`
  - Jonathan Evan Roestamadji (5025251026): `https://pemrogramanweb026.blogspot.com/2026/12/membuat-laporan-pdf-dengan-library-fpdf.html`

## 3. Kebutuhan Fungsional & Teknis
1. **Integrasi Library FPDF:**
   - Unduh dan sertakan `fpdf.php` beserta direktori `font/` secara lokal di dalam proyek (`vendor/fpdf/` atau `fpdf/`).
   - Buat subclass `class PDF extends FPDF` untuk mendefinisikan `Header()` (kop surat SMK Nusantara, judul laporan, garis pemisah, header kolom tabel berulang) dan `Footer()` (nomor halaman `Halaman {nb}` dan tanggal cetak).
2. **Dua Output Dokumen PDF dari MySQL:**
   - **Laporan Daftar Pendaftar (Admin — A4 Landscape):**
     - Mengambil data pendaftar dari MySQL (mendukung filter berdasarkan jurusan dan/atau status verifikasi).
     - Mencetak tabel terformat (No, No. Registrasi, Nama, Sekolah Asal, Jurusan, Status, Tanggal Daftar) dan ringkasan rekap + blok tanda tangan panitia.
   - **Bukti Pendaftaran Siswa (A4 Portrait):**
     - Mencetak kartu/surat bukti pendaftaran individu berdasarkan `id` siswa, menampilkan biodata, jurusan pilihan, status verifikasi, dan **pas foto 3×4** yang disisipkan lewat `$pdf->Image(...)`.
3. **Mode Output Preview & Download:**
   - Mendukung pratinjau langsung di browser (`$pdf->Output('I', 'nama_file.pdf')`) dan unduh langsung (`$pdf->Output('D', 'nama_file.pdf')`) melalui parameter URL (mis. `?mode=download`).
   - Pastikan akses cetak laporan/bukti dilindungi session & role dari P13.

## 4. Rencana Struktur Berkas
```text
P14/
├── requirements.md
├── README.md
├── schema.sql
├── fpdf/
│   ├── fpdf.php
│   └── font/
├── config/
│   └── database.php
├── laporan_pendaftar.php   # Generate PDF Laporan Daftar Pendaftar (Landscape)
├── bukti_pendaftaran.php   # Generate PDF Bukti Pendaftaran + Pas Foto (Portrait)
└── output_samples/         # Contoh hasil PDF (opsional untuk dokumentasi)
```

## 5. Deliverables
- Aplikasi PHP PPDB lengkap dengan fitur ekspor PDF berbasis **FPDF** (tidak boleh ada output/spasi HTML sebelum `$pdf->Output()`).
- Dokumentasi penjelasan method FPDF yang digunakan (`AddPage`, `SetFont`, `Cell`, `MultiCell`, `Image`, `Output`) serta screenshot hasil PDF di `README.md` / blog.
