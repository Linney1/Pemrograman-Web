<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['pegawai', 'admin']);
$pdo  = get_pdo();

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'Menunggu');
$allowedStatuses = ['Semua', 'Menunggu', 'Diterima', 'Ditolak'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'Menunggu';
}

$stats = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu,
            SUM(CASE WHEN status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = "Ditolak" THEN 1 ELSE 0 END) AS ditolak
     FROM calon_siswa'
)->fetch();

$sql = 'SELECT c.id, c.no_registrasi, c.nama_lengkap, c.nisn, c.sekolah_asal,
               c.nilai_rata_rata, c.status_verifikasi, c.created_at,
               j.kode_jurusan, j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        WHERE 1 = 1';
$params = [];

if ($statusFilter !== 'Semua') {
    $sql .= ' AND c.status_verifikasi = :status';
    $params[':status'] = $statusFilter;
}
if ($q !== '') {
    $sql .= ' AND (c.nama_lengkap LIKE :q1 OR c.no_registrasi LIKE :q2 OR c.nisn LIKE :q3 OR c.sekolah_asal LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
$sql .= ' ORDER BY FIELD(c.status_verifikasi, "Menunggu", "Diterima", "Ditolak"), c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$queue = $stmt->fetchAll();

$pdfStatusParam = $statusFilter !== 'Semua' ? '&status=' . rawurlencode($statusFilter) : '';

$pageTitle = 'Dashboard Pegawai';
$activeNav = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge-role badge-role-pegawai mb-2">Panel Operasional Pegawai</span>
            <h1 class="h3 fw-bold mb-1">Antrean Verifikasi Pendaftar</h1>
            <p class="text-secondary mb-0">Verifikasi berkas calon siswa dan cetak laporan rekap atau bukti pendaftaran PDF.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="laporan_pendaftar.php?mode=preview<?= $pdfStatusParam ?>" target="_blank" rel="noopener" class="btn btn-outline-brand">
                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview PDF
            </a>
            <a href="laporan_pendaftar.php?mode=download<?= $pdfStatusParam ?>" class="btn btn-accent">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Download PDF
            </a>
            <a href="daftar.php" class="btn btn-brand">
                <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Input Pendaftar
            </a>
        </div>
    </div>
</div>

<section class="container">
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Antrean Menunggu</div>
                <div class="ppdb-stat-value mt-1" style="color: var(--status-warning);"><?= (int) ($stats['menunggu'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Diterima</div>
                <div class="ppdb-stat-value mt-1" style="color: var(--status-success);"><?= (int) ($stats['diterima'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Ditolak</div>
                <div class="ppdb-stat-value mt-1" style="color: var(--status-danger);"><?= (int) ($stats['ditolak'] ?? 0) ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="ppdb-stat-card">
                <div class="ppdb-stat-label">Total Berkas</div>
                <div class="ppdb-stat-value mt-1"><?= (int) ($stats['total'] ?? 0) ?></div>
            </div>
        </div>
    </div>

    <div class="ppdb-card">
        <div class="ppdb-card-header">
            <form method="get" action="dashboard_pegawai.php" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, no. registrasi, NISN, atau sekolah...">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select form-select-sm" aria-label="Filter status verifikasi">
                        <?php foreach ($allowedStatuses as $st): ?>
                            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                                Status: <?= e($st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-brand btn-sm flex-grow-1">Terapkan</button>
                    <a href="dashboard_pegawai.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table ppdb-table mb-0">
                <thead>
                    <tr>
                        <th>No. Registrasi</th>
                        <th>Nama &amp; NISN</th>
                        <th>Sekolah Asal</th>
                        <th>Jurusan</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($queue)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">
                                Tidak ada data pendaftar pada filter ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($queue as $row): ?>
                            <tr>
                                <td class="font-mono-code"><?= e($row['no_registrasi']) ?></td>
                                <td>
                                    <div class="fw-medium"><?= e($row['nama_lengkap']) ?></div>
                                    <div class="small text-secondary font-mono-code">NISN: <?= e($row['nisn']) ?></div>
                                </td>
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
                                    <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-brand">
                                        <i class="bi bi-check2-square me-1" aria-hidden="true"></i>Verifikasi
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
