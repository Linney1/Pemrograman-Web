-- ============================================================================
-- Pertemuan 10 (Tugas 8): Skema Kanonis Database PPDB Online SMK Nusantara
-- Database: ppdb_smk (digunakan konsisten pada Pertemuan 10–14)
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
-- 1. Tabel users: akun multi-role (admin, pegawai, pengurus, siswa)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_lengkap VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'pegawai', 'pengurus', 'siswa') NOT NULL DEFAULT 'siswa',
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabel jurusan: kompetensi keahlian SMK Nusantara dan kuota penerimaan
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
-- 3. Tabel calon_siswa: biodata pendaftar, relasi jurusan, dan status verifikasi
-- ----------------------------------------------------------------------------
CREATE TABLE calon_siswa (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    no_registrasi VARCHAR(30) NOT NULL,
    user_id INT UNSIGNED NOT NULL,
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
    nilai_rata_rata DECIMAL(5, 2) NOT NULL,
    pas_foto VARCHAR(255) NULL DEFAULT NULL,
    status_verifikasi ENUM('Menunggu', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    catatan_verifikasi TEXT NULL DEFAULT NULL,
    verified_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_calon_siswa_no_registrasi (no_registrasi),
    UNIQUE KEY uq_calon_siswa_nisn (nisn),
    KEY idx_calon_siswa_user_id (user_id),
    KEY idx_calon_siswa_jurusan_id (jurusan_id),
    KEY idx_calon_siswa_status (status_verifikasi),
    KEY idx_calon_siswa_verified_by (verified_by),
    CONSTRAINT fk_calon_siswa_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_calon_siswa_jurusan
        FOREIGN KEY (jurusan_id) REFERENCES jurusan (id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_calon_siswa_verified_by
        FOREIGN KEY (verified_by) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data Awal
-- ============================================================================

-- 4 akun demo (kata sandi untuk semua akun: "password")
INSERT INTO users (id, nama_lengkap, username, email, password, role, status_aktif) VALUES
    (1, 'Administrator PPDB', 'admin', 'admin@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
    (2, 'Rina Wulandari', 'pegawai', 'pegawai@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1),
    (3, 'Drs. Hendra Wijaya', 'pengurus', 'pengurus@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus', 1),
    (4, 'Raka Pratama', 'siswa', 'siswa@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 1);

-- 5 jurusan SMK Nusantara
INSERT INTO jurusan (id, kode_jurusan, nama_jurusan, kuota, deskripsi) VALUES
    (1, 'RPL', 'Rekayasa Perangkat Lunak', 72, 'Pengembangan aplikasi web, mobile, basis data, dan pengujian perangkat lunak.'),
    (2, 'TKJ', 'Teknik Komputer dan Jaringan', 72, 'Administrasi jaringan komputer, server Linux, keamanan siber dasar, dan infrastruktur Fiber Optik.'),
    (3, 'DKV', 'Desain Komunikasi Visual', 36, 'Desain grafis, ilustrasi digital, fotografi komersial, dan produksi multimedia.'),
    (4, 'AKL', 'Akuntansi dan Keuangan Lembaga', 72, 'Pembukuan perusahaan, perpajakan dasar, dan aplikasi komputer akuntansi.'),
    (5, 'TKR', 'Teknik Kendaraan Ringan', 72, 'Perawatan mesin otomotif, sistem kelistrikan kendaraan, dan diagnostik injeksi.');

-- 5 contoh pendaftar calon siswa
INSERT INTO calon_siswa (
    no_registrasi,
    user_id,
    jurusan_id,
    nama_lengkap,
    nisn,
    jenis_kelamin,
    tempat_lahir,
    tanggal_lahir,
    agama,
    alamat,
    no_hp,
    sekolah_asal,
    nilai_rata_rata,
    pas_foto,
    status_verifikasi,
    catatan_verifikasi,
    verified_by
) VALUES
    (
        'PPDB-2026-0001',
        4,
        1,
        'Raka Pratama',
        '0091234501',
        'Laki-laki',
        'Surabaya',
        '2010-04-12',
        'Islam',
        'Jl. Darmo Permai No. 21, Surabaya',
        '081234567801',
        'SMP Negeri 1 Surabaya',
        91.50,
        NULL,
        'Diterima',
        'Berkas ijazah sementara dan rapor semester 1-5 lengkap serta memenuhi syarat nilai.',
        2
    ),
    (
        'PPDB-2026-0002',
        4,
        2,
        'Nadia Kusuma Putri',
        '0091234502',
        'Perempuan',
        'Sidoarjo',
        '2010-07-25',
        'Islam',
        'Jl. Pahlawan No. 9, Sidoarjo',
        '081234567802',
        'SMP Negeri 2 Sidoarjo',
        88.75,
        NULL,
        'Diterima',
        'Data NISN valid dan dokumen pendukung telah diverifikasi panitia.',
        2
    ),
    (
        'PPDB-2026-0003',
        4,
        3,
        'Kevin Christian Santoso',
        '0091234503',
        'Laki-laki',
        'Malang',
        '2010-01-18',
        'Kristen',
        'Jl. Ijen Nirwana Blok B-4, Malang',
        '081234567803',
        'SMP Katolik Santa Maria Malang',
        86.20,
        NULL,
        'Menunggu',
        NULL,
        NULL
    ),
    (
        'PPDB-2026-0004',
        4,
        4,
        'Ayu Lestari Ningrum',
        '0091234504',
        'Perempuan',
        'Gresik',
        '2010-09-03',
        'Hindu',
        'Jl. Dr. Wahidin Sudirohusodo No. 45, Gresik',
        '081234567804',
        'SMP Negeri 1 Gresik',
        84.60,
        NULL,
        'Menunggu',
        NULL,
        NULL
    ),
    (
        'PPDB-2026-0005',
        4,
        5,
        'Dimas Saputra',
        '0091234505',
        'Laki-laki',
        'Mojokerto',
        '2010-11-30',
        'Islam',
        'Jl. Majapahit No. 112, Mojokerto',
        '081234567805',
        'SMP Negeri 4 Mojokerto',
        68.40,
        NULL,
        'Ditolak',
        'Nilai rata-rata rapor belum memenuhi ambang batas minimal jurusan TKR (75.00).',
        1
    );
