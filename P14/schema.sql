-- ============================================================================
-- Schema Database: PPDB Online SMK Nusantara
-- Pertemuan 14: Laporan PDF Dinamis dengan Library FPDF (Ekstensi P13)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ppdb_smk`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `ppdb_smk`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `calon_siswa`;
DROP TABLE IF EXISTS `jurusan`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- Tabel: users
-- Password demo seluruh akun: "password"
-- Bcrypt hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_lengkap` VARCHAR(120) NOT NULL,
    `username` VARCHAR(60) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'pegawai', 'pengurus', 'siswa') NOT NULL DEFAULT 'siswa',
    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_status` (`role`, `status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel: jurusan
-- ----------------------------------------------------------------------------
CREATE TABLE `jurusan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode_jurusan` VARCHAR(10) NOT NULL,
    `nama_jurusan` VARCHAR(100) NOT NULL,
    `kuota` INT UNSIGNED NOT NULL DEFAULT 36,
    `deskripsi` TEXT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_jurusan_kode` (`kode_jurusan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Tabel: calon_siswa
-- ----------------------------------------------------------------------------
CREATE TABLE `calon_siswa` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `no_registrasi` VARCHAR(30) NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `jurusan_id` INT UNSIGNED NOT NULL,
    `nama_lengkap` VARCHAR(120) NOT NULL,
    `nisn` VARCHAR(20) NOT NULL,
    `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
    `tempat_lahir` VARCHAR(80) NOT NULL,
    `tanggal_lahir` DATE NOT NULL,
    `agama` VARCHAR(30) NOT NULL,
    `alamat` TEXT NOT NULL,
    `no_hp` VARCHAR(25) NOT NULL,
    `sekolah_asal` VARCHAR(120) NOT NULL,
    `nilai_rata_rata` DECIMAL(5,2) NOT NULL,
    `pas_foto` VARCHAR(255) NULL,
    `status_verifikasi` ENUM('Menunggu', 'Diterima', 'Ditolak') NOT NULL DEFAULT 'Menunggu',
    `catatan_verifikasi` TEXT NULL,
    `verified_by` INT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_calon_siswa_no_reg` (`no_registrasi`),
    UNIQUE KEY `uq_calon_siswa_nisn` (`nisn`),
    KEY `idx_calon_siswa_jurusan` (`jurusan_id`),
    KEY `idx_calon_siswa_status` (`status_verifikasi`),
    KEY `idx_calon_siswa_user` (`user_id`),
    CONSTRAINT `fk_calon_siswa_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_calon_siswa_jurusan`
        FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_calon_siswa_verified_by`
        FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Seed Data: users (4 akun demo, password: "password")
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `email`, `password`, `role`, `status_aktif`) VALUES
(1, 'Drs. Hendra Wijaya', 'admin', 'admin@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'Siti Rahmawati, S.Kom.', 'pegawai', 'pegawai@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pegawai', 1),
(3, 'H. Bambang Sutrisno, M.Pd.', 'pengurus', 'pengurus@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pengurus', 1),
(4, 'Raka Pratama Putra', 'siswa', 'siswa@smknusantara.sch.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 1);

-- ----------------------------------------------------------------------------
-- Seed Data: jurusan (5 kompetensi keahlian)
-- ----------------------------------------------------------------------------
INSERT INTO `jurusan` (`id`, `kode_jurusan`, `nama_jurusan`, `kuota`, `deskripsi`) VALUES
(1, 'RPL', 'Rekayasa Perangkat Lunak', 72, 'Pengembangan aplikasi web, mobile, basis data, dan rekayasa sistem perangkat lunak.'),
(2, 'TKJ', 'Teknik Komputer dan Jaringan', 72, 'Administrasi infrastruktur jaringan, server Linux, keamanan jaringan, dan cloud dasar.'),
(3, 'DKV', 'Desain Komunikasi Visual', 36, 'Desain grafis, ilustrasi digital, fotografi, videografi, dan produksi media kreatif.'),
(4, 'AKL', 'Akuntansi dan Keuangan Lembaga', 72, 'Pengelolaan pembukuan, perpajakan, spreadsheet akuntansi, dan aplikasi keuangan.'),
(5, 'TKR', 'Teknik Kendaraan Ringan', 72, 'Perawatan mesin, kelistrikan otomotif, sistem sasis, dan diagnosa kendaraan modern.');

-- ----------------------------------------------------------------------------
-- Seed Data: calon_siswa (5 pendaftar contoh)
-- ----------------------------------------------------------------------------
INSERT INTO `calon_siswa` (
    `id`, `no_registrasi`, `user_id`, `jurusan_id`, `nama_lengkap`, `nisn`,
    `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `agama`, `alamat`,
    `no_hp`, `sekolah_asal`, `nilai_rata_rata`, `pas_foto`,
    `status_verifikasi`, `catatan_verifikasi`, `verified_by`, `created_at`
) VALUES
(1, 'PPDB-2026-0001', 4, 1, 'Raka Pratama Putra', '0098123401', 'Laki-laki', 'Surabaya', '2010-04-12', 'Islam', 'Jl. Ahmad Yani No. 45, Wonokromo, Surabaya', '081234560001', 'SMPN 1 Surabaya', 89.50, NULL, 'Diterima', 'Berkas rapor dan kartu keluarga lengkap. Memenuhi nilai minimum RPL.', 2, '2026-06-02 08:15:00'),
(2, 'PPDB-2026-0002', NULL, 2, 'Nadia Kusuma Dewi', '0098123402', 'Perempuan', 'Sidoarjo', '2010-07-23', 'Islam', 'Perum Taman Pinang Indah Blok C-12, Sidoarjo', '081234560002', 'SMPN 2 Sidoarjo', 86.25, NULL, 'Diterima', 'Dokumen terverifikasi oleh panitia PPDB.', 2, '2026-06-02 09:30:00'),
(3, 'PPDB-2026-0003', NULL, 3, 'Dimas Arya Nugroho', '0098123403', 'Laki-laki', 'Gresik', '2010-01-19', 'Islam', 'Jl. Dr. Wahidin Sudirohusodo No. 18, Gresik', '081234560003', 'SMPN 1 Gresik', 84.75, NULL, 'Menunggu', NULL, NULL, '2026-06-03 10:10:00'),
(4, 'PPDB-2026-0004', NULL, 4, 'Clara Angelica Tan', '0098123404', 'Perempuan', 'Surabaya', '2010-11-05', 'Kristen', 'Jl. Darmo Permai Timur IV No. 9, Surabaya', '081234560004', 'SMP Kristen Petra 3', 91.00, NULL, 'Menunggu', NULL, NULL, '2026-06-03 13:45:00'),
(5, 'PPDB-2026-0005', NULL, 5, 'Bagas Setiawan', '0098123405', 'Laki-laki', 'Mojokerto', '2010-08-30', 'Islam', 'Jl. Majapahit No. 112, Kranggan, Mojokerto', '081234560005', 'SMPN 4 Mojokerto', 72.40, NULL, 'Ditolak', 'Scan ijazah/SKL belum dilampirkan saat batas verifikasi tahap 1.', 1, '2026-06-04 11:20:00');
