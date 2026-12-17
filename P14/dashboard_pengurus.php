<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['pengurus', 'admin']);
$pdo  = get_pdo();

$stats = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status_verifikasi = "Ditolak" THEN 1 ELSE 0 END) AS ditolak,
            ROUND(AVG(nilai_rata_rata), 2) AS rerata_nilai
     FROM calon_siswa'
)->fetch();

$jurusanRecap = $pdo->query(
    'SELECT j.id, j.kode_jurusan, j.nama_jurusan, j.kuota,
            COUNT(c.id) AS total,
            SUM(CASE WHEN c.status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN c.status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN c.status_verifikasi = "Ditolak" THEN 1 ELSE 0 END) AS ditolak
     FROM jurusan j
     LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
     GROUP BY j.id
     ORDER BY j.id ASC'
)->fetchAll();

$registrants = $pdo->query(
    'SELECT c.id, c.no_registrasi, c.nama_lengkap, c.sekolah_asal, c.nilai_rata_rata,
            c.status_verifikasi, c.created_at, j.kode_jurusan, j.nama_jurusan
     FROM calon_siswa c
     INNER JOIN jurusan j ON j.id = c.jurusan_id
     ORDER BY c.created_at DESC'
)->fetchAll();

$pageTitle = 'Dashboard Pengurus';
$activeNav = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge-role badge-role-pengurus mb-2">Panel Pengurus &mdash; Read-Only</span>
            <h1 class="h3 fw-bold mb-1">Rekapitulasi &amp; Laporan PDF PPDB</h1>
            <p class="text-secondary mb-0">Pantau keterisian kuota dan unduh laporan resmi rekap pendaftar dalam format PDF.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener" class="btn btn-brand">
                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview Laporan PDF
            </a>
            <a href="laporan_pendaftar.php?mode=download" class="btn btn-accent">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Download PDF
            </a>
        </div>
    </div>
</div>

<section class="container">
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Total Pendaftar</div>
                <div class="ppdb-stat-value mt-1"><?= (int) ($stats['total'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Diterima</div>
                <div class="ppdb-stat-value mt-1" style="color: var(--status-success);"><?= (int) ($stats['diterima'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Menunggu / Ditolak</div>
                <div class="ppdb-stat-value mt-1">
                    <span style="color: var(--status-warning);"><?= (int) ($stats['menunggu'] ?? 0) ?></span>
                    <span class="text-secondary fs-5">/</span>
                    <span style="color: var(--status-danger);"><?= (int) ($stats['ditolak'] ?? 0) ?></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Rata-rata Nilai Rapor</div>
                <div class="ppdb-stat-value mt-1"><?= number_format((float) ($stats['rerata_nilai'] ?? 0), 2) ?></div>
            </div>
        </div>
    </div>

    <div class="ppdb-card mb-4">
        <div class="ppdb-card-header">
            <h2 class="h6 fw-bold mb-0">Rekap Keterisian Kuota per Kompetensi Keahlian</h2>
        </div>
        <div class="table-responsive">
            <table class="table ppdb-table mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Kompetensi Keahlian</th>
                        <th class="text-center">Kuota</th>
                        <th class="text-center">Total Daftar</th>
                        <th class="text-center">Diterima</th>
                        <th class="text-center">Menunggu</th>
                        <th class="text-center">Ditolak</th>
                        <th class="text-end">Cetak PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jurusanRecap as $j): ?>
                        <tr>
                            <td class="font-mono-code fw-semibold"><?= e($j['kode_jurusan']) ?></td>
                            <td><?= e($j['nama_jurusan']) ?></td>
                            <td class="text-center font-mono-code"><?= (int) $j['kuota'] ?></td>
                            <td class="text-center font-mono-code fw-semibold"><?= (int) $j['total'] ?></td>
                            <td class="text-center font-mono-code text-success fw-semibold"><?= (int) $j['diterima'] ?></td>
                            <td class="text-center font-mono-code text-warning fw-semibold"><?= (int) $j['menunggu'] ?></td>
                            <td class="text-center font-mono-code text-danger fw-semibold"><?= (int) $j['ditolak'] ?></td>
                            <td class="text-end text-nowrap">
                                <a href="laporan_pendaftar.php?jurusan_id=<?= (int) $j['id'] ?>&mode=preview" target="_blank" rel="noopener" class="btn btn-sm btn-outline-brand">
                                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="ppdb-card">
        <div class="ppdb-card-header d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">Daftar Seluruh Pendaftar (Read-Only)</h2>
            <span class="small text-secondary"><?= count($registrants) ?> data</span>
        </div>
        <div class="table-responsive">
            <table class="table ppdb-table mb-0">
                <thead>
                    <tr>
                        <th>No. Registrasi</th>
                        <th>Nama Lengkap</th>
                        <th>Sekolah Asal</th>
                        <th>Jurusan</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th class="text-end">Bukti PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrants)): ?>
                        <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pendaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($registrants as $row): ?>
                            <tr>
                                <td class="font-mono-code"><?= e($row['no_registrasi']) ?></td>
                                <td class="fw-medium"><?= e($row['nama_lengkap']) ?></td>
                                <td><?= e($row['sekolah_asal']) ?></td>
                                <td><span class="badge bg-light text-dark border font-mono-code"><?= e($row['kode_jurusan']) ?></span></td>
                                <td class="font-mono-code"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
                                <td>
                                    <span class="badge-status <?= e(status_badge_class($row['status_verifikasi'])) ?>">
                                        <i class="bi <?= e(status_icon_class($row['status_verifikasi'])) ?>" aria-hidden="true"></i>
                                        <?= e($row['status_verifikasi']) ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="bukti_pendaftaran.php?id=<?= (int) $row['id'] ?>&mode=preview" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary" title="Preview Bukti PDF" aria-label="Preview Bukti PDF <?= e($row['nama_lengkap']) ?>">
                                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                                    </a>
                                    <a href="bukti_pendaftaran.php?id=<?= (int) $row['id'] ?>&mode=download" class="btn btn-sm btn-outline-brand" title="Download Bukti PDF" aria-label="Download Bukti PDF <?= e($row['nama_lengkap']) ?>">
                                        <i class="bi bi-download" aria-hidden="true"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
