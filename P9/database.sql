-- ============================================================================
-- Pertemuan 9 (Tugas 7): CRUD v1 — Aplikasi Pendaftaran Siswa Baru
-- Database: pendaftaran_siswa
-- ============================================================================

CREATE DATABASE IF NOT EXISTS pendaftaran_siswa
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pendaftaran_siswa;

DROP TABLE IF EXISTS calon_siswa;

CREATE TABLE calon_siswa (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    alamat VARCHAR(255) NOT NULL,
    jenis_kelamin VARCHAR(20) NOT NULL,
    agama VARCHAR(30) NOT NULL,
    sekolah_asal VARCHAR(100) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES
    ('Ahmad Fauzan', 'Jl. Merdeka No. 14, Surabaya', 'Laki-laki', 'Islam', 'SMP Negeri 1 Surabaya'),
    ('Siti Rahmawati', 'Jl. Diponegoro No. 28, Sidoarjo', 'Perempuan', 'Islam', 'SMP Negeri 3 Sidoarjo'),
    ('Daniel Prasetyo', 'Jl. Ahmad Yani No. 7, Gresik', 'Laki-laki', 'Kristen', 'SMP Kristen Petra 2');
