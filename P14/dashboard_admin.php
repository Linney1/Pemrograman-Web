<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['admin']);
$pdo  = get_pdo();

$stats = $pdo->query(
    'SELECT COUNT(*) AS total_pendaftar,
            SUM(CASE WHEN status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status_verifikasi = "Ditolak" THEN 1 ELSE 0 END) AS ditolak
     FROM calon_siswa'
)->fetch();

$userStats = $pdo->query(
    'SELECT COUNT(*) AS total_users,
            SUM(CASE WHEN status_aktif = 1 THEN 1 ELSE 0 END) AS aktif
     FROM users'
)->fetch();

$jurusanRecap = $pdo->query(
    'SELECT j.id, j.kode_jurusan, j.nama_jurusan, j.kuota,
            COUNT(c.id) AS total,
            SUM(CASE WHEN c.status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN c.status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu
     FROM jurusan j
     LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
     GROUP BY j.id
     ORDER BY j.id ASC'
)->fetchAll();

$recentRegistrants = $pdo->query(
    'SELECT c.id, c.no_registrasi, c.nama_lengkap, c.sekolah_asal, c.nilai_rata_rata,
            c.status_verifikasi, c.created_at, j.kode_jurusan
     FROM calon_siswa c
     INNER JOIN jurusan j ON j.id = c.jurusan_id
     ORDER BY c.created_at DESC
     LIMIT 6'
)->fetchAll();

$pageTitle = 'Dashboard Admin';
$activeNav = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge-role badge-role-admin mb-2">Panel Administrator</span>
            <h1 class="h3 fw-bold mb-1">Dashboard Admin PPDB</h1>
            <p class="text-secondary mb-0">Kontrol penuh pendaftar, manajemen akun multi-user, dan ekspor laporan PDF (FPDF).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener" class="btn btn-brand">
                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview PDF
            </a>
            <a href="laporan_pendaftar.php?mode=download" class="btn btn-accent">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Download PDF
            </a>
            <a href="admin/users.php" class="btn btn-outline-brand">
                <i class="bi bi-person-gear me-1" aria-hidden="true"></i>Manajemen User
            </a>
        </div>
    </div>
</div>

<section class="container">
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card d-flex justify-content-between align-items-start">
                <div>
                    <div class="ppdb-stat-label">Total Pendaftar</div>
                    <div class="ppdb-stat-value mt-1"><?= (int) ($stats['total_pendaftar'] ?? 0) ?></div>
                </div>
                <span class="ppdb-stat-icon"><i class="bi bi-people-fill" aria-hidden="true"></i></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card d-flex justify-content-between align-items-start">
                <div>
                    <div class="ppdb-stat-label">Diterima</div>
                    <div class="ppdb-stat-value mt-1" style="color: var(--status-success);"><?= (int) ($stats['diterima'] ?? 0) ?></div>
                </div>
                <span class="ppdb-stat-icon" style="background-color: var(--status-success-bg); color: var(--status-success);">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                </span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card d-flex justify-content-between align-items-start">
                <div>
                    <div class="ppdb-stat-label">Menunggu Verifikasi</div>
                    <div class="ppdb-stat-value mt-1" style="color: var(--status-warning);"><?= (int) ($stats['menunggu'] ?? 0) ?></div>
                </div>
                <span class="ppdb-stat-icon" style="background-color: var(--status-warning-bg); color: var(--status-warning);">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                </span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ppdb-stat-card d-flex justify-content-between align-items-start">
                <div>
                    <div class="ppdb-stat-label">Akun Pengguna</div>
                    <div class="ppdb-stat-value mt-1"><?= (int) ($userStats['total_users'] ?? 0) ?></div>
                    <div class="small text-secondary"><?= (int) ($userStats['aktif'] ?? 0) ?> akun aktif</div>
                </div>
                <span class="ppdb-stat-icon"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i></span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="ppdb-card h-100">
                <div class="ppdb-card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Pendaftar Terbaru</h2>
                    <a href="pendaftar.php" class="small text-decoration-none fw-semibold" style="color: var(--brand-primary);">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table ppdb-table mb-0">
                        <thead>
                            <tr>
                                <th>No. Reg</th>
                                <th>Nama</th>
                                <th>Jurusan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentRegistrants)): ?>
                                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data pendaftar.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentRegistrants as $row): ?>
                                    <tr>
                                        <td class="font-mono-code"><?= e($row['no_registrasi']) ?></td>
                                        <td>
                                            <div class="fw-medium"><?= e($row['nama_lengkap']) ?></div>
                                            <div class="small text-secondary"><?= e($row['sekolah_asal']) ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border font-mono-code"><?= e($row['kode_jurusan']) ?></span></td>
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
                                            <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-brand">Edit</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="ppdb-card h-100">
                <div class="ppdb-card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Rekap &amp; Cetak per Jurusan</h2>
                    <span class="small text-secondary">Ditolak: <?= (int) ($stats['ditolak'] ?? 0) ?></span>
                </div>
                <div class="p-3">
                    <?php foreach ($jurusanRecap as $item): ?>
                        <?php
                        $kuota = max(1, (int) $item['kuota']);
                        $pct = min(100, (int) round(((int) $item['diterima'] / $kuota) * 100));
                        ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div>
                                    <span class="font-mono-code fw-semibold"><?= e($item['kode_jurusan']) ?></span>
                                    <span class="small text-secondary ms-1"><?= e($item['nama_jurusan']) ?></span>
                                </div>
                                <a href="laporan_pendaftar.php?jurusan_id=<?= (int) $item['id'] ?>&mode=preview" target="_blank" rel="noopener" class="small text-decoration-none fw-semibold" style="color: var(--brand-primary);">
                                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF
                                </a>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar" role="progressbar" style="width: <?= $pct ?>%; background-color: var(--brand-primary);" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between small text-secondary mt-1">
                                <span>Diterima: <?= (int) $item['diterima'] ?> / <?= (int) $item['kuota'] ?></span>
                                <span>Total: <?= (int) $item['total'] ?> (Menunggu: <?= (int) $item['menunggu'] ?>)</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="d-grid gap-2 pt-1">
                        <a href="pendaftar.php" class="btn btn-outline-brand btn-sm">
                            <i class="bi bi-funnel me-1" aria-hidden="true"></i>Filter &amp; Cetak Laporan Custom
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
