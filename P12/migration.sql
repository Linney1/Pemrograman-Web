-- ============================================================================
-- Migrasi Database: P11 -> P12 (Upload Pas Foto 3x4)
-- Jalankan file ini jika database ppdb_smk sudah dibuat dari P11/schema.sql.
-- ============================================================================

USE ppdb_smk;

ALTER TABLE calon_siswa
  ADD COLUMN pas_foto VARCHAR(255) NULL AFTER nilai_rata_rata;
