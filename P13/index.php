<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (is_logged_in()) {
    $user = current_user();
    redirect_to(dashboard_url_for_role((string) $user['role']));
}

$pdo = get_pdo();

$jurusanList = $pdo->query(
    'SELECT j.id, j.kode_jurusan, j.nama_jurusan, j.kuota, j.deskripsi,
            COUNT(c.id) AS total_pendaftar,
            SUM(CASE WHEN c.status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS total_diterima
     FROM jurusan j
     LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
     GROUP BY j.id
     ORDER BY j.id ASC'
)->fetchAll();

$summary = $pdo->query(
    'SELECT COUNT(*) AS total,
            SUM(CASE WHEN status_verifikasi = "Diterima" THEN 1 ELSE 0 END) AS diterima,
            SUM(CASE WHEN status_verifikasi = "Menunggu" THEN 1 ELSE 0 END) AS menunggu
     FROM calon_siswa'
)->fetch();

$pageTitle = 'Beranda PPDB Online';
$activeNav = 'home';
include __DIR__ . '/includes/header.php';
?>

<section class="ppdb-hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge text-uppercase fw-semibold mb-3" style="background-color: var(--brand-accent); color: #FFFFFF; letter-spacing: 0.05em;">
                    Tahun Ajaran 2026/2027
                </span>
                <h1 class="display-6 fw-bold mb-3">
                    Penerimaan Peserta Didik Baru SMK Nusantara
                </h1>
                <p class="lead mb-4">
                    Portal pendaftaran resmi calon siswa baru, verifikasi berkas panitia, dan pemantauan status seleksi secara transparan.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="daftar.php" class="btn btn-accent btn-lg px-4">
                        <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>Daftar Sekarang
                    </a>
                    <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Login Portal Multi-User
                    </a>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white text-dark rounded-3 p-4 shadow-sm">
                    <h2 class="h6 text-uppercase fw-bold text-secondary mb-3">Ringkasan PPDB Saat Ini</h2>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Total Pendaftar</span>
                        <strong class="font-mono-code"><?= (int) ($summary['total'] ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-secondary">Terverifikasi Diterima</span>
                        <strong class="font-mono-code text-success"><?= (int) ($summary['diterima'] ?? 0) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-secondary">Menunggu Verifikasi</span>
                        <strong class="font-mono-code text-warning"><?= (int) ($summary['menunggu'] ?? 0) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
        <div>
            <h2 class="h4 fw-bold mb-1">Kompetensi Keahlian &amp; Kuota</h2>
            <p class="text-secondary mb-0">Lima program keahlian yang dibuka pada gelombang PPDB SMK Nusantara.</p>
        </div>
        <a href="daftar.php" class="btn btn-outline-brand btn-sm">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Isi Formulir Pendaftaran
        </a>
    </div>

    <div class="row g-3">
        <?php foreach ($jurusanList as $jurusan): ?>
            <div class="col-md-6 col-lg-4">
                <div class="ppdb-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-light text-dark border font-mono-code"><?= e($jurusan['kode_jurusan']) ?></span>
                            <span class="small text-secondary">Kuota: <strong class="text-dark"><?= (int) $jurusan['kuota'] ?></strong></span>
                        </div>
                        <h3 class="h6 fw-bold mb-2"><?= e($jurusan['nama_jurusan']) ?></h3>
                        <p class="small text-secondary mb-3"><?= e($jurusan['deskripsi']) ?></p>
                    </div>
                    <div class="pt-3 border-top d-flex justify-content-between small">
                        <span class="text-secondary">Pendaftar: <strong class="text-dark"><?= (int) $jurusan['total_pendaftar'] ?></strong></span>
                        <span class="text-success">Diterima: <strong><?= (int) $jurusan['total_diterima'] ?></strong></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
