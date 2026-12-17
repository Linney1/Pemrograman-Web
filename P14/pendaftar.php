<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['admin', 'pegawai', 'pengurus']);
$pdo  = get_pdo();

$q         = trim((string) ($_GET['q'] ?? ''));
$jurusanId = (string) ($_GET['jurusan_id'] ?? '');
$status    = (string) ($_GET['status'] ?? '');

$jurusanList = $pdo->query('SELECT id, kode_jurusan, nama_jurusan FROM jurusan ORDER BY id ASC')->fetchAll();

$sql = 'SELECT c.id, c.no_registrasi, c.nama_lengkap, c.nisn, c.sekolah_asal,
               c.nilai_rata_rata, c.pas_foto, c.status_verifikasi, c.created_at,
               j.kode_jurusan, j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id
        WHERE 1 = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (c.nama_lengkap LIKE :q1 OR c.no_registrasi LIKE :q2 OR c.nisn LIKE :q3 OR c.sekolah_asal LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($jurusanId !== '' && ctype_digit($jurusanId)) {
    $sql .= ' AND c.jurusan_id = :jurusan_id';
    $params[':jurusan_id'] = (int) $jurusanId;
}
if (in_array($status, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
    $sql .= ' AND c.status_verifikasi = :status';
    $params[':status'] = $status;
}

$sql .= ' ORDER BY c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$canEdit   = in_array($user['role'], ['admin', 'pegawai'], true);
$canDelete = $user['role'] === 'admin';

$pdfQueryParts = [];
if ($jurusanId !== '' && ctype_digit($jurusanId)) {
    $pdfQueryParts['jurusan_id'] = $jurusanId;
}
if (in_array($status, ['Menunggu', 'Diterima', 'Ditolak'], true)) {
    $pdfQueryParts['status'] = $status;
}
$previewPdfUrl  = 'laporan_pendaftar.php?' . http_build_query(array_merge($pdfQueryParts, ['mode' => 'preview']));
$downloadPdfUrl = 'laporan_pendaftar.php?' . http_build_query(array_merge($pdfQueryParts, ['mode' => 'download']));

$pageTitle = 'Data Pendaftar PPDB';
$activeNav = 'pendaftar';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Daftar Calon Siswa PPDB</h1>
            <p class="text-secondary mb-0">
                Gunakan filter jurusan atau status untuk mencetak laporan PDF sesuai kebutuhan.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= e($previewPdfUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline-brand">
                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview Laporan PDF
            </a>
            <a href="<?= e($downloadPdfUrl) ?>" class="btn btn-accent">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Download Laporan PDF
            </a>
            <?php if ($canEdit): ?>
                <a href="daftar.php" class="btn btn-brand">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Tambah Pendaftar
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<section class="container">
    <div class="ppdb-card">
        <div class="ppdb-card-header">
            <form method="get" action="pendaftar.php" class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="text" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, NISN, no. reg...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="jurusan_id" class="form-select form-select-sm" aria-label="Filter jurusan">
                        <option value="">Semua Jurusan</option>
                        <?php foreach ($jurusanList as $j): ?>
                            <option value="<?= (int) $j['id'] ?>" <?= (string) $j['id'] === $jurusanId ? 'selected' : '' ?>>
                                <?= e($j['kode_jurusan']) ?> &mdash; <?= e($j['nama_jurusan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm" aria-label="Filter status">
                        <option value="">Semua Status</option>
                        <?php foreach (['Menunggu', 'Diterima', 'Ditolak'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-brand btn-sm flex-grow-1">Filter</button>
                    <a href="pendaftar.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table ppdb-table mb-0">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>No. Registrasi</th>
                        <th>Nama &amp; NISN</th>
                        <th>Sekolah Asal</th>
                        <th>Jurusan</th>
                        <th>Nilai</th>
                        <th>Status</th>
                        <th class="text-end">Aksi &amp; PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-secondary py-4">
                                Tidak ada data pendaftar yang cocok dengan filter.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td>
                                    <?php
                                    $fotoRel = !empty($row['pas_foto']) ? 'uploads/foto/' . $row['pas_foto'] : null;
                                    ?>
                                    <?php if ($fotoRel && is_file(__DIR__ . '/' . $fotoRel)): ?>
                                        <img src="<?= e($fotoRel) ?>" alt="Foto <?= e($row['nama_lengkap']) ?>" class="pas-foto-thumb">
                                    <?php else: ?>
                                        <span class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-secondary" style="width: 42px; height: 54px;">
                                            <i class="bi bi-person" aria-hidden="true"></i>
                                        </span>
                                    <?php endif; ?>
                                </td>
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
                                    <a href="bukti_pendaftaran.php?id=<?= (int) $row['id'] ?>&mode=download" class="btn btn-sm btn-outline-secondary" title="Download Bukti PDF" aria-label="Download Bukti PDF <?= e($row['nama_lengkap']) ?>">
                                        <i class="bi bi-download" aria-hidden="true"></i>
                                    </a>
                                    <?php if ($canEdit): ?>
                                        <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-brand">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($canDelete): ?>
                                        <form method="post" action="hapus.php" class="d-inline" onsubmit="return confirm('Hapus data pendaftar <?= e($row['nama_lengkap']) ?>?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Hapus <?= e($row['nama_lengkap']) ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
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
