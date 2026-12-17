# Spesifikasi Sistem (PRD) — PPDB Online SMK Nusantara

Dokumen ini mendefinisikan kebutuhan produk, peran pengguna, modul fungsional, diagram relasi entitas (ERD), dan kamus data untuk sistem **Penerimaan Peserta Didik Baru (PPDB) Online SMK Nusantara**. Skema `ppdb_smk` pada dokumen ini menjadi acuan tunggal untuk implementasi bertahap dari Pertemuan 10 hingga Pertemuan 14.

## 1. Ringkasan produk dan tujuan

SMK Nusantara membutuhkan aplikasi web untuk menggantikan formulir pendaftaran kertas dan pencatatan spreadsheet terpisah. Sistem ini bertujuan:

- Memusatkan seluruh data calon siswa, pilihan kompetensi keahlian (jurusan), dan hasil verifikasi pada satu database relasional (`ppdb_smk`).
- Menjamin keunikan identitas pendaftar melalui nomor registrasi (`no_registrasi`) dan Nomor Induk Siswa Nasional (`nisn`).
- Memisahkan hak akses antara administrator sistem, petugas verifikasi, pengurus sekolah, dan calon siswa.
- Menyediakan data terstruktur untuk pencetakan kartu pendaftaran, laporan rekapitulasi kuota, dan audit verifikasi.

## 2. Peran pengguna dan hak akses (RBAC)

Sistem membagi pengguna ke dalam empat peran pada kolom `users.role`:

| Peran (`role`) | Deskripsi | Hak akses utama |
| :--- | :--- | :--- |
| `admin` | Administrator TI sekolah | Mengelola akun pengguna, master jurusan dan kuota, seluruh data `calon_siswa`, verifikasi berkas, serta ekspor laporan. |
| `pegawai` | Panitia dan staf verifikasi PPDB | Melihat daftar pendaftar, memeriksa biodata dan pas foto, mengubah `status_verifikasi`, serta mengisi `catatan_verifikasi`. |
| `pengurus` | Kepala sekolah atau pimpinan yayasan | Melihat dasbor ringkasan, memantau keterisian kuota per jurusan, dan mencetak laporan rekapitulasi (read-only). |
| `siswa` | Calon peserta didik baru | Mendaftar akun, mengisi atau memperbarui formulir pendaftaran selama status masih `Menunggu`, mengunggah pas foto, dan memantau status verifikasi. |

## 3. Modul fungsional

Sistem terdiri atas lima modul utama:

1. **Autentikasi dan manajemen akun**: Registrasi akun siswa, login berbasis sesi PHP dengan hash kata sandi `bcrypt` (`password_verify`), serta aktivasi atau penonaktifan akun (`status_aktif`).
2. **Manajemen kompetensi keahlian (`jurusan`)**: Pemeliharaan daftar jurusan (`RPL`, `TKJ`, `DKV`, `AKL`, `TKR`), deskripsi singkat, dan kuota daya tampung per tahun ajaran.
3. **Pendaftaran calon siswa (`calon_siswa`)**: Pengisian biodata lengkap, pemilihan jurusan, pencatatan nilai rata-rata rapor, unggah berkas pas foto, dan pembuatan nomor registrasi otomatis (`PPDB-YYYY-XXXX`).
4. **Verifikasi berkas dan seleksi**: Pemeriksaan kelengkapan data oleh `pegawai` atau `admin`, perubahan status dari `Menunggu` menjadi `Diterima` atau `Ditolak`, pencatatan alasan pada `catatan_verifikasi`, dan pencatatan pemeriksa pada `verified_by`.
5. **Pelaporan dan kartu peserta**: Ringkasan jumlah pendaftar per jurusan dibandingkan kuota, filter berdasarkan status verifikasi, dan cetak bukti pendaftaran atau laporan PDF (tahap P13–P14).

## 4. Entity Relationship Diagram (ERD)

Diagram berikut menggambarkan relasi antar tabel pada database `ppdb_smk`:

```mermaid
erDiagram
    USERS {
        int id PK
        varchar nama_lengkap
        varchar username UK
        varchar email UK
        varchar password
        enum role
        tinyint status_aktif
        timestamp created_at
        timestamp updated_at
    }

    JURUSAN {
        int id PK
        varchar kode_jurusan UK
        varchar nama_jurusan
        int kuota
        text deskripsi
    }

    CALON_SISWA {
        int id PK
        varchar no_registrasi UK
        int user_id FK
        int jurusan_id FK
        varchar nama_lengkap
        varchar nisn UK
        enum jenis_kelamin
        varchar tempat_lahir
        date tanggal_lahir
        varchar agama
        text alamat
        varchar no_hp
        varchar sekolah_asal
        decimal nilai_rata_rata
        varchar pas_foto
        enum status_verifikasi
        text catatan_verifikasi
        int verified_by FK
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ CALON_SISWA : "mendaftarkan (user_id)"
    USERS ||--o{ CALON_SISWA : "memverifikasi (verified_by)"
    JURUSAN ||--o{ CALON_SISWA : "memiliki (jurusan_id)"
```

## 5. Kamus data

### Tabel `users`

| Kolom | Tipe data | Batasan | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Pengenal unik pengguna. |
| `nama_lengkap` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap pemilik akun. |
| `username` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | Nama masuk sistem. |
| `email` | `VARCHAR(120)` | `NOT NULL`, `UNIQUE` | Alamat surel unik pengguna. |
| `password` | `VARCHAR(255)` | `NOT NULL` | Hash kata sandi menggunakan `bcrypt`. |
| `role` | `ENUM('admin','pegawai','pengurus','siswa')` | `NOT NULL`, `DEFAULT 'siswa'` | Peran hak akses pengguna. |
| `status_aktif` | `TINYINT(1)` | `NOT NULL`, `DEFAULT 1` | `1` untuk akun aktif, `0` untuk akun nonaktif. |
| `created_at` | `TIMESTAMP` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Waktu pembuatan akun. |
| `updated_at` | `TIMESTAMP` | `NOT NULL`, `ON UPDATE CURRENT_TIMESTAMP` | Waktu perubahan terakhir. |

### Tabel `jurusan`

| Kolom | Tipe data | Batasan | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Pengenal unik jurusan. |
| `kode_jurusan` | `VARCHAR(10)` | `NOT NULL`, `UNIQUE` | Kode singkat jurusan (contoh: `RPL`, `TKJ`). |
| `nama_jurusan` | `VARCHAR(100)` | `NOT NULL` | Nama resmi kompetensi keahlian. |
| `kuota` | `INT UNSIGNED` | `NOT NULL`, `DEFAULT 36` | Batas maksimal siswa yang diterima. |
| `deskripsi` | `TEXT` | `NULL` | Ringkasan materi dan profil kompetensi jurusan. |

### Tabel `calon_siswa`

| Kolom | Tipe data | Batasan | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PK`, `AUTO_INCREMENT` | Pengenal unik baris pendaftar. |
| `no_registrasi` | `VARCHAR(30)` | `NOT NULL`, `UNIQUE` | Nomor pendaftaran unik (format `PPDB-YYYY-XXXX`). |
| `user_id` | `INT UNSIGNED` | `NOT NULL`, `FK -> users(id)` | Akun pengguna yang mengajukan pendaftaran (`ON DELETE CASCADE`). |
| `jurusan_id` | `INT UNSIGNED` | `NOT NULL`, `FK -> jurusan(id)` | Jurusan tujuan calon siswa (`ON DELETE RESTRICT`). |
| `nama_lengkap` | `VARCHAR(100)` | `NOT NULL` | Nama lengkap calon siswa sesuai ijazah. |
| `nisn` | `VARCHAR(20)` | `NOT NULL`, `UNIQUE` | Nomor Induk Siswa Nasional pendaftar. |
| `jenis_kelamin` | `ENUM('Laki-laki','Perempuan')` | `NOT NULL` | Jenis kelamin calon siswa. |
| `tempat_lahir` | `VARCHAR(60)` | `NOT NULL` | Kota atau kabupaten tempat lahir. |
| `tanggal_lahir` | `DATE` | `NOT NULL` | Tanggal lahir format `YYYY-MM-DD`. |
| `agama` | `VARCHAR(30)` | `NOT NULL` | Agama yang dianut calon siswa. |
| `alamat` | `TEXT` | `NOT NULL` | Alamat domisili lengkap. |
| `no_hp` | `VARCHAR(20)` | `NOT NULL` | Nomor telepon aktif siswa atau orang tua. |
| `sekolah_asal` | `VARCHAR(100)` | `NOT NULL` | Nama SMP atau MTs asal. |
| `nilai_rata_rata` | `DECIMAL(5,2)` | `NOT NULL` | Nilai rata-rata rapor (skala 0.00 sampai 100.00). |
| `pas_foto` | `VARCHAR(255)` | `NULL` | Path relatif berkas pas foto setelah diunggah. |
| `status_verifikasi` | `ENUM('Menunggu','Diterima','Ditolak')` | `NOT NULL`, `DEFAULT 'Menunggu'` | Status pemeriksaan berkas pendaftar. |
| `catatan_verifikasi` | `TEXT` | `NULL` | Catatan atau alasan verifikasi dari panitia. |
| `verified_by` | `INT UNSIGNED` | `NULL`, `FK -> users(id)` | Petugas atau admin yang memverifikasi (`ON DELETE SET NULL`). |
| `created_at` | `TIMESTAMP` | `NOT NULL`, `DEFAULT CURRENT_TIMESTAMP` | Waktu pendaftaran dibuat. |
| `updated_at` | `TIMESTAMP` | `NOT NULL`, `ON UPDATE CURRENT_TIMESTAMP` | Waktu pembaruan terakhir. |

## 6. Aturan bisnis dan integritas data

- Penghapusan baris pada `jurusan` ditolak oleh database (`ON DELETE RESTRICT`) apabila masih ada `calon_siswa` yang merujuk ke jurusan tersebut.
- Jika akun pemeriksa pada `users` dihapus, histori pendaftaran tetap terjaga karena `verified_by` otomatis diubah menjadi `NULL` (`ON DELETE SET NULL`).
- Satu `nisn` hanya dapat didaftarkan satu kali pada satu periode penerimaan melalui indeks unik `uq_calon_siswa_nisn`.
- Semua perubahan status verifikasi wajib mencantumkan `verified_by` pada lapisan aplikasi agar proses seleksi dapat diaudit.

## 7. Peta jalan implementasi (Pertemuan 10–14)

- **Pertemuan 10**: Analisis pemilihan database, perancangan PRD dan ERD, pembuatan `schema.sql`, dan uji koneksi PDO (`config/database.php`).
- **Pertemuan 11**: Implementasi modul autentikasi multi-role (`login`, `logout`, guard sesi) dan CRUD pendaftar terhubung ke `ppdb_smk`.
- **Pertemuan 12**: Unggah berkas pas foto, validasi MIME dan ukuran file, serta pratinjau dokumen pada halaman detail.
- **Pertemuan 13**: Integrasi cetak laporan rekapitulasi PDF dan kartu bukti pendaftaran.
- **Pertemuan 14**: Integrasi akhir, pengujian lintas peran, dan penyempurnaan antarmuka PPDB Online SMK Nusantara.
