# Pertemuan 10 (Tugas 8): Pemilihan Database Backend & Desain PPDB Online SMK Nusantara

Dokumen ini menganalisis perbandingan **RDBMS (MySQL)** dan **NoSQL (MongoDB)** untuk kebutuhan backend, menetapkan alasan pemilihan MySQL pada studi kasus **PPDB Online SMK Nusantara**, serta menyediakan skema kanonis `ppdb_smk` dan skrip uji koneksi PDO.

Spesifikasi produk lengkap dan kamus data tersedia pada [SPESIFIKASI.md](SPESIFIKASI.md).

## Perbandingan RDBMS (MySQL) dan NoSQL (MongoDB)

Tabel berikut merangkum perbedaan arsitektur antara MySQL dan MongoDB:

| Aspek | RDBMS (MySQL / MariaDB) | NoSQL (MongoDB) |
| :--- | :--- | :--- |
| Model penyimpanan | Tabel dua dimensi berisi baris (row) dan kolom (column). | Koleksi (collection) berisi dokumen JSON/BSON bersarang. |
| Struktur skema | Skema ketat (strict schema) yang didefinisikan lewat DDL (`CREATE TABLE`). | Skema dinamis (schema-less) sehingga tiap dokumen boleh memiliki field berbeda. |
| Relasi dan `JOIN` | Relasi antar tabel ditegakkan lewat Foreign Key dan digabung secara efisien dengan `JOIN`. | Data terkait umumnya disematkan (embedded) di dalam dokumen; `$lookup` tersedia tetapi kurang optimal untuk relasi berat. |
| Integritas transaksi (ACID) | Kepatuhan ACID penuh secara bawaan pada engine `InnoDB` untuk transaksi lintas baris dan lintas tabel. | Atomik pada level satu dokumen; transaksi multi-dokumen tersedia tetapi menambah overhead performa. |
| Skalabilitas | Umumnya vertical scaling (menambah CPU/RAM) ditambah read replica. | Dirancang untuk horizontal scaling (sharding) di banyak node. |
| Bahasa kueri | SQL standar untuk agregasi, penyaringan, dan pelaporan kompleks. | API kueri berbasis JSON dan Aggregation Pipeline. |
| Cocok untuk | Sistem transaksi terstruktur, keuangan, akademik, ERP, dan PPDB. | Katalog produk heterogen, log aktivitas, konten CMS, dan analitik real-time berskala besar. |

## Justifikasi pemilihan MySQL untuk PPDB Online SMK Nusantara

Sistem PPDB Online SMK Nusantara memilih **MySQL (engine InnoDB)** berdasarkan empat pertimbangan teknis:

1. **Struktur data tetap dan terprediksi**: Setiap pendaftar wajib mengisi atribut yang seragam (`no_registrasi`, `nisn`, `jurusan_id`, `nilai_rata_rata`, dan `status_verifikasi`). Skema ketat mencegah masuknya data kosong atau tipe data yang keliru.
2. **Relasi terikat antar entitas**: Data `calon_siswa` bergantung pada tabel `jurusan` dan `users` (baik pemilik akun maupun petugas verifikasi). Foreign key pada InnoDB menjamin tidak ada pendaftar yang merujuk ke jurusan yang tidak ada.
3. **Kepatuhan ACID untuk kuota dan keunikan**: Batasan `UNIQUE` pada `nisn` dan `no_registrasi` serta transaksi ACID mencegah pendaftaran ganda dan menjaga konsistensi hitungan kuota jurusan saat banyak panitia melakukan verifikasi bersamaan.
4. **Kemudahan pelaporan dan agregasi**: Laporan rekapitulasi pendaftar per jurusan, rata-rata nilai, dan filter status dapat dijalankan dengan kueri `JOIN` dan `GROUP BY` standar tanpa duplikasi data.

## Pemodelan data pendaftar: SQL relasional vs dokumen JSON MongoDB

Contoh berikut membandingkan cara menyimpan satu pendaftar yang sama (`Raka Pratama`, nomor registrasi `PPDB-2026-0001`) pada MySQL dan MongoDB.

### Model relasional di MySQL (`ppdb_smk`)

Data dipisahkan menjadi tiga tabel ternormalisasi (`users`, `jurusan`, dan `calon_siswa`) lalu digabungkan saat dibaca:

```sql
-- Baris pada tabel jurusan
INSERT INTO jurusan (id, kode_jurusan, nama_jurusan, kuota)
VALUES (1, 'RPL', 'Rekayasa Perangkat Lunak', 72);

-- Baris pada tabel calon_siswa yang merujuk jurusan_id = 1 dan verified_by = 2
INSERT INTO calon_siswa (
	no_registrasi, user_id, jurusan_id, nama_lengkap, nisn,
	jenis_kelamin, tempat_lahir, tanggal_lahir, agama, alamat,
	no_hp, sekolah_asal, nilai_rata_rata, status_verifikasi, verified_by
) VALUES (
	'PPDB-2026-0001', 4, 1, 'Raka Pratama', '0091234501',
	'Laki-laki', 'Surabaya', '2010-04-12', 'Islam', 'Jl. Darmo Permai No. 21, Surabaya',
	'081234567801', 'SMP Negeri 1 Surabaya', 91.50, 'Diterima', 2
);

-- Membaca data gabungan pendaftar, jurusan, dan nama verifikator
SELECT
	c.no_registrasi,
	c.nama_lengkap,
	c.nisn,
	j.kode_jurusan,
	j.nama_jurusan,
	c.nilai_rata_rata,
	c.status_verifikasi,
	v.nama_lengkap AS nama_verifikator
FROM calon_siswa c
JOIN jurusan j ON j.id = c.jurusan_id
LEFT JOIN users v ON v.id = c.verified_by
WHERE c.no_registrasi = 'PPDB-2026-0001';
```

### Model dokumen JSON di MongoDB

Pada MongoDB, biodata siswa, detail jurusan, dan informasi verifikasi biasanya disematkan dalam satu dokumen pada koleksi `calon_siswa`:

```json
{
	"_id": "6640a9f2c8b1e42a10000001",
	"no_registrasi": "PPDB-2026-0001",
	"user_id": 4,
	"nama_lengkap": "Raka Pratama",
	"nisn": "0091234501",
	"jenis_kelamin": "Laki-laki",
	"kelahiran": {
		"tempat": "Surabaya",
		"tanggal": "2010-04-12"
	},
	"agama": "Islam",
	"alamat": "Jl. Darmo Permai No. 21, Surabaya",
	"no_hp": "081234567801",
	"sekolah_asal": "SMP Negeri 1 Surabaya",
	"nilai_rata_rata": 91.5,
	"pas_foto": null,
	"jurusan": {
		"kode_jurusan": "RPL",
		"nama_jurusan": "Rekayasa Perangkat Lunak",
		"kuota": 72
	},
	"verifikasi": {
		"status": "Diterima",
		"catatan": "Berkas ijazah sementara dan rapor semester 1-5 lengkap serta memenuhi syarat nilai.",
		"verified_by": {
			"id": 2,
			"nama_lengkap": "Rina Wulandari",
			"role": "pegawai"
		}
	},
	"created_at": "2026-05-01T08:15:00Z",
	"updated_at": "2026-05-01T09:30:00Z"
}
```

Perhatikan bahwa jika `nama_jurusan` atau `kuota` berubah di MongoDB, aplikasi harus memperbarui seluruh dokumen pendaftar yang menyematkan sub-dokumen `jurusan`. Di MySQL, perubahan cukup dilakukan pada satu baris di tabel `jurusan`.

## Diagram ERD database `ppdb_smk`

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

    USERS ||--o{ CALON_SISWA : "user_id"
    USERS ||--o{ CALON_SISWA : "verified_by"
    JURUSAN ||--o{ CALON_SISWA : "jurusan_id"
```

## Struktur berkas

Direktori `P10/` berisi berkas berikut:

```text
P10/
├── config/
│   └── database.php       # Koneksi PDO ke ppdb_smk dan uji koneksi CLI/browser
├── README.md              # Analisis RDBMS vs NoSQL, ERD, dan panduan setup
├── requirements.md        # Spesifikasi tugas Pertemuan 10
├── schema.sql             # DDL database ppdb_smk dan seed data awal
└── SPESIFIKASI.md         # PRD, peran RBAC, modul, dan kamus data PPDB SMK
```

## Cara setup di XAMPP atau Laragon

Ikuti langkah berikut untuk membuat database `ppdb_smk` dan menguji koneksi PHP:

1. Jalankan layanan **Apache** dan **MySQL** melalui XAMPP atau Laragon.
2. Impor berkas `P10/schema.sql` melalui tab **Import** di phpMyAdmin (`http://localhost/phpmyadmin`), atau jalankan perintah berikut di terminal:

```bash
mysql -u root < schema.sql
```

3. Pastikan database `ppdb_smk` memiliki tiga tabel (`users`, `jurusan`, `calon_siswa`) dengan 4 akun demo, 5 jurusan, dan 5 data contoh pendaftar.
4. Uji koneksi melalui peramban dengan menyalin folder `P10` ke web root lalu membuka `http://localhost/P10/config/database.php`, atau jalankan lewat PHP CLI:

```bash
php config/database.php
```

Jika koneksi berhasil, skrip menampilkan versi server MySQL/MariaDB serta jumlah baris pada tabel `users`, `jurusan`, dan `calon_siswa`.

### Kredensial akun demo (`schema.sql`)

Seluruh akun demo menggunakan kata sandi `password` (disimpan sebagai hash bcrypt):

| Peran | Username | Email |
| :--- | :--- | :--- |
| `admin` | `admin` | `admin@smknusantara.sch.id` |
| `pegawai` | `pegawai` | `pegawai@smknusantara.sch.id` |
| `pengurus` | `pengurus` | `pengurus@smknusantara.sch.id` |
| `siswa` | `siswa` | `siswa@smknusantara.sch.id` |

## Daftar cek pemenuhan kebutuhan

- [x] Tabel perbandingan RDBMS (MySQL) vs NoSQL (MongoDB) beserta justifikasi pemilihan MySQL untuk PPDB Online SMK Nusantara.
- [x] Pemodelan berdampingan satu pendaftar dalam tabel relasional SQL dan dokumen JSON MongoDB.
- [x] Dokumen PRD, RBAC, ERD Mermaid, dan kamus data lengkap di `SPESIFIKASI.md`.
- [x] Skema kanonis `ppdb_smk` di `schema.sql` mencakup `users` (4 akun demo), `jurusan` (5 jurusan SMK), dan `calon_siswa` (5 data contoh) yang selaras dengan Pertemuan 11–14.
- [x] Skrip koneksi PDO `config/database.php` yang dapat diuji langsung melalui CLI maupun peramban.
