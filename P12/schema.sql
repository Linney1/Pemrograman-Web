-- ============================================================================
-- Schema Database Lengkap: ppdb_smk (Pertemuan 12 - Upload Pas Foto 3x4)
-- Gunakan file ini untuk instalasi baru. Jika meng-upgrade dari P11, jalankan
-- P12/migration.sql saja agar data lama tetap terjaga.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS ppdb_smk
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ppdb_smk;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS calon_siswa;
DROP TABLE IF EXISTS jurusan;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Tabel users
-- ----------------------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  username VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'pegawai', 'pengurus', 'siswa') NOT NULL DEFAULT 'siswa',
  status_aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel jurusan
-- ----------------------------------------------------------------------------
CREATE TABLE jurusan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_jurusan VARCHAR(10) NOT NULL,
  nama_jurusan VARCHAR(100) NOT NULL,
  kuota INT UNSIGNED NOT NULL DEFAULT 36,
  deskripsi TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_jurusan_kode (kode_jurusan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel calon_siswa (termasuk kolom pas_foto VARCHAR(255) NULL)
-- ----------------------------------------------------------------------------
CREATE TABLE calon_siswa (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_registrasi VARCHAR(30) NOT NULL,
  user_id INT UNSIGNED NULL,
  jurusan_id INT UNSIGNED NOT NULL,
  nama_lengkap VARCHAR(100) NOT NULL,
  nisn VARCHAR(20) NOT NULL,
  jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
  tempat_lahir VARCHAR(60) NOT NULL,
  tanggal_lahir DATE NOT NULL,
  agama VARCHAR(30) NOT NULL,
  alamat TEXT NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  sekolah_asal VARCHAR(100) NOT NULL,
  nilai_rata_rata DECIMAL(5,2) NOT NULL,
  pas_foto VARCHAR(255) NULL,
  status_verifikasi ENUM('Menunggu', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
  catatan_verifikasi TEXT NULL,
  verified_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_calon_siswa_no_reg (no_registrasi),
  UNIQUE KEY uq_calon_siswa_nisn (nisn),
  KEY idx_calon_siswa_jurusan (jurusan_id),
  KEY idx_calon_siswa_status (status_verifikasi),
  KEY idx_calon_siswa_user (user_id),
  KEY idx_calon_siswa_verified_by (verified_by),
  CONSTRAINT fk_calon_siswa_user
    FOREIGN KEY (user_id) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_calon_siswa_jurusan
    FOREIGN KEY (jurusan_id) REFERENCES jurusan (id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_calon_siswa_verified_by
    FOREIGN KEY (verified_by) REFERENCES users (id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Data: users (password untuk semua akun seed adalah: password)
-- ----------------------------------------------------------------------------
INSERT INTO users (nama_lengkap, username, email, password, role, status_aktif) VALUES
  ('Budi Santoso, S.Kom.', 'admin', 'admin@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
  ('Siti Rahmawati, S.Pd.', 'pegawai1', 'pegawai@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1),
  ('Ahmad Fauzi, M.Pd.', 'pengurus1', 'pengurus@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus', 1),
  ('Nadia Putri Pratama', 'siswa1', 'nadia.putri@siswa.smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 1);

-- ----------------------------------------------------------------------------
-- Seed Data: jurusan
-- ----------------------------------------------------------------------------
INSERT INTO jurusan (kode_jurusan, nama_jurusan, kuota, deskripsi) VALUES
  ('RPL', 'Rekayasa Perangkat Lunak', 72, 'Pengembangan aplikasi web, mobile, basis data, dan rekayasa perangkat lunak modern.'),
  ('TKJ', 'Teknik Komputer dan Jaringan', 72, 'Administrasi server, jaringan komputer, keamanan siber dasar, dan infrastruktur cloud.'),
  ('DKV', 'Desain Komunikasi Visual', 36, 'Desain grafis, ilustrasi digital, tipografi, fotografi, dan produksi konten multimedia.'),
  ('AKL', 'Akuntansi dan Keuangan Lembaga', 36, 'Pembukuan perusahaan, akuntansi digital, perpajakan, dan manajemen keuangan lembaga.'),
  ('TKR', 'Teknik Kendaraan Ringan', 36, 'Perawatan mesin otomotif, sistem kelistrikan kendaraan, dan diagnostik kendaraan modern.');

-- ----------------------------------------------------------------------------
-- Seed Data: calon_siswa
-- ----------------------------------------------------------------------------
INSERT INTO calon_siswa (
  no_registrasi, user_id, jurusan_id, nama_lengkap, nisn, jenis_kelamin,
  tempat_lahir, tanggal_lahir, agama, alamat, no_hp, sekolah_asal,
  nilai_rata_rata, pas_foto, status_verifikasi, catatan_verifikasi, verified_by
) VALUES
  (
    'PPDB-2026-0001', 4, 1, 'Nadia Putri Pratama', '0098451201', 'Perempuan',
    'Surabaya', '2010-04-12', 'Islam', 'Jl. Ahmad Yani No. 45, Gayungan, Surabaya',
    '081234567801', 'SMP Negeri 12 Surabaya', 91.50, NULL, 'Diterima',
    'Berkas rapor semester 1-5 lengkap dan memenuhi kriteria seleksi RPL.', 1
  ),
  (
    'PPDB-2026-0002', NULL, 2, 'Rafi Mahendra Wijaya', '0098451202', 'Laki-laki',
    'Sidoarjo', '2010-08-23', 'Islam', 'Perum Taman Pinang Indah Blok C-14, Sidoarjo',
    '081234567802', 'SMP Negeri 1 Sidoarjo', 87.25, NULL, 'Diterima',
    'Lolos verifikasi administrasi dan nilai rata-rata di atas ambang batas.', 2
  ),
  (
    'PPDB-2026-0003', NULL, 3, 'Clara Aurelia Kusuma', '0098451203', 'Perempuan',
    'Malang', '2010-11-05', 'Katolik', 'Jl. Ijen Nirwana Blok B-08, Malang',
    '081234567803', 'SMP Katolik Santa Maria Malang', 89.00, NULL, 'Menunggu',
    NULL, NULL
  ),
  (
    'PPDB-2026-0004', NULL, 4, 'Dimas Arya Saputra', '0098451204', 'Laki-laki',
    'Gresik', '2010-02-17', 'Islam', 'Jl. Dr. Wahidin Sudirohusodo No. 88, Gresik',
    '081234567804', 'SMP Negeri 2 Gresik', 84.75, NULL, 'Menunggu',
    NULL, NULL
  ),
  (
    'PPDB-2026-0005', NULL, 5, 'Bagas Kurniawan', '0098451205', 'Laki-laki',
    'Mojokerto', '2009-12-30', 'Islam', 'Jl. Majapahit No. 112, Kota Mojokerto',
    '081234567805', 'SMP Negeri 4 Mojokerto', 72.40, NULL, 'Ditolak',
    'Nilai rata-rata rapor belum memenuhi batas minimum kompetensi keahlian.', 1
  ),
  (
    'PPDB-2026-0006', NULL, 1, 'Made Bagus Santika', '0098451206', 'Laki-laki',
    'Denpasar', '2010-06-19', 'Hindu', 'Jl. Dharmahusada Indah Timur No. 21, Surabaya',
    '081234567806', 'SMP Negeri 19 Surabaya', 93.10, NULL, 'Diterima',
    'Prestasi akademik sangat baik dan seluruh data identitas terverifikasi.', 2
  );
