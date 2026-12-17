# Pertemuan 14: Laporan PDF dinamis PPDB dengan FPDF

Snapshot mandiri ini memperluas aplikasi **PPDB Online SMK Nusantara** dari Pertemuan 13 dengan fitur pembuatan laporan PDF dinamis dari database MySQL menggunakan library lokal **FPDF 1.86**.

## Arsitektur berkas

Daftar berikut menunjukkan berkas utama pada direktori `P14/`:

```text
P14/
	admin/
		users.php
	assets/
		css/
			ppdb.css
	config/
		database.php
	fpdf/
		font/
		fpdf.php
		license.txt
	includes/
		auth_guard.php
		footer.php
		functions.php
		header.php
	uploads/
		foto/
			.gitkeep
			.htaccess
	bukti_pendaftaran.php
	daftar.php
	dashboard_admin.php
	dashboard_pegawai.php
	dashboard_pengurus.php
	dashboard_siswa.php
	edit.php
	hapus.php
	index.php
	laporan_pendaftar.php
	login.php
	logout.php
	pendaftar.php
	README.md
	requirements.md
	schema.sql
```

## Dokumen PDF yang dihasilkan

Aplikasi menyediakan dua endpoint generator PDF yang terintegrasi dengan proteksi sesi dan role dari `includes/auth_guard.php`:

1. **`laporan_pendaftar.php` (A4 Landscape)**:
   - Dapat diakses oleh role `admin`, `pegawai`, dan `pengurus`.
   - Menerima parameter filter opsional `jurusan_id` dan `status` (`Menunggu`, `Diterima`, `Ditolak`).
   - Menampilkan kop surat SMK Nusantara, garis pemisah ganda, header kolom tabel yang berulang pada setiap halaman baru, tabel pendaftar, kotak ringkasan rekapitulasi, blok tanda tangan ketua panitia, dan footer nomor halaman `Halaman X dari {nb}` beserta tanggal cetak.
2. **`bukti_pendaftaran.php` (A4 Portrait)**:
   - Dapat diakses oleh `admin`, `pegawai`, `pengurus`, serta `siswa` pemilik data (`user_id` cocok dengan sesi login).
   - Menerima parameter `id` pendaftar. Jika akun `siswa` membuka endpoint tanpa `id`, sistem memuat data pendaftaran miliknya sendiri.
   - Menampilkan nomor registrasi, badge status verifikasi, biodata lengkap, pas foto 3x4 melalui `$pdf->Image(...)` (atau kotak placeholder jika foto belum diunggah), catatan verifikasi panitia, ketentuan daftar ulang, dan blok tanda tangan ganda.

## Mode output PDF

Kedua endpoint menerima parameter query `mode`:

- `?mode=preview` (nilai bawaan): menampilkan PDF langsung di browser dengan `$pdf->Output('I', $filename)`.
- `?mode=download`: memaksa browser mengunduh berkas PDF dengan `$pdf->Output('D', $filename)`.

## Ringkasan method FPDF yang digunakan

| Method FPDF | Fungsi dalam proyek | Lokasi penggunaan |
| :--- | :--- | :--- |
| `AliasNbPages()` | Mendaftarkan token `{nb}` untuk total halaman di footer | `laporan_pendaftar.php`, `bukti_pendaftaran.php` |
| `AddPage()` | Menambah halaman baru dan memicu `Header()` secara otomatis | `laporan_pendaftar.php`, `bukti_pendaftaran.php` |
| `SetFont()` | Mengatur jenis font (`Helvetica`), gaya (`B`, `I`, `BU`), dan ukuran | `Header()`, `Footer()`, isi tabel, biodata |
| `Cell()` | Mencetak sel teks satu baris dengan batas, perataan, dan warna latar | Header tabel, baris data pendaftar, blok tanda tangan |
| `MultiCell()` | Mencetak teks panjang dengan pembungkusan baris otomatis | Alamat lengkap, catatan verifikasi, ketentuan daftar ulang |
| `Image()` | Menyisipkan file pas foto JPG atau PNG berukuran 30x40 mm | `bukti_pendaftaran.php` |
| `Line()` dan `Rect()` | Menggambar garis kop surat dan bingkai pas foto | `Header()`, `Footer()`, bingkai pas foto |
| `Output()` | Mengirim stream PDF ke browser (`I`) atau unduhan (`D`) | Akhir `laporan_pendaftar.php` dan `bukti_pendaftaran.php` |

## Cara menjalankan di XAMPP atau Laragon

1. Salin folder `P14` ke direktori web server Anda (`C:\xampp\htdocs\P14` atau `C:\laragon\www\P14`).
2. Jalankan layanan **Apache** dan **MySQL** di XAMPP atau Laragon.
3. Impor berkas `P14/schema.sql` ke database `ppdb_smk` melalui **phpMyAdmin**.
4. Pastikan direktori `P14/fpdf/fpdf.php` dan `P14/fpdf/font/` tersedia utuh (sudah disertakan dalam repositori).
5. Buka `http://localhost/P14/login.php` dan masuk menggunakan salah satu akun demo (`admin`, `pegawai`, `pengurus`, atau `siswa` dengan password `password`).
6. Klik tombol **Preview PDF** atau **Download PDF** pada dashboard, halaman `pendaftar.php`, atau `dashboard_siswa.php`.

## Daftar periksa requirements

- [x] Library **FPDF 1.86** lokal tersedia di `P14/fpdf/fpdf.php` dan `P14/fpdf/font/`.
- [x] Subclass `LaporanPendaftarPDF extends FPDF` dan `BuktiPendaftaranPDF extends FPDF` mengimplementasikan `Header()` dan `Footer()` dengan `Halaman {nb}` dan tanggal cetak.
- [x] `laporan_pendaftar.php` mendukung filter `?jurusan_id=` dan `?status=`, mencetak rekapitulasi dan blok tanda tangan dalam format A4 Landscape.
- [x] `bukti_pendaftaran.php` mencetak kartu bukti individu A4 Portrait lengkap dengan pas foto 3x4 via `$pdf->Image(...)` dan fallback placeholder.
- [x] Mendukung `?mode=preview` (`Output('I', ...)`) dan `?mode=download` (`Output('D', ...)`) tanpa output HTML atau spasi sebelum `<?php` dan `$pdf->Output()`.
- [x] Dilindungi autentikasi dan RBAC melalui `includes/auth_guard.php`.
