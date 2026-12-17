<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['siswa']);
$pdo  = get_pdo();

$stmt = $pdo->prepare(
    'SELECT c.*, j.kode_jurusan, j.nama_jurusan, v.nama_lengkap AS verifier_name
     FROM calon_siswa c
     INNER JOIN jurusan j ON j.id = c.jurusan_id
     LEFT JOIN users v ON v.id = c.verified_by
     WHERE c.user_id = :user_id
     ORDER BY c.id DESC
     LIMIT 1'
);
$stmt->execute([':user_id' => $user['id']]);
$registration = $stmt->fetch();

$pageTitle = 'Dashboard Siswa';
$activeNav = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge-role badge-role-siswa mb-2">Portal Calon Siswa</span>
            <h1 class="h3 fw-bold mb-1">Status Pendaftaran PPDB Saya</h1>
            <p class="text-secondary mb-0">Pantau hasil verifikasi berkas dan cetak kartu bukti pendaftaran resmi dalam format PDF.</p>
        </div>
        <?php if ($registration): ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&mode=preview" target="_blank" rel="noopener" class="btn btn-brand">
                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Preview Bukti PDF
                </a>
                <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&mode=download" class="btn btn-accent">
                    <i class="bi bi-download me-1" aria-hidden="true"></i>Download Bukti PDF
                </a>
            </div>
        <?php else: ?>
            <a href="daftar.php" class="btn btn-brand">
                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Isi Formulir Pendaftaran
            </a>
        <?php endif; ?>
    </div>
</div>

<section class="container">
    <?php if (!$registration): ?>
        <div class="ppdb-card p-5 text-center">
            <div class="mb-3">
                <i class="bi bi-clipboard2-plus fs-1" style="color: var(--brand-primary);" aria-hidden="true"></i>
            </div>
            <h2 class="h5 fw-bold mb-2">Anda Belum Mengisi Formulir PPDB</h2>
            <p class="text-secondary mb-4">
                Lengkapi biodata, pilihan kompetensi keahlian, dan unggah pas foto untuk mendapatkan nomor registrasi dan bukti pendaftaran PDF.
            </p>
            <a href="daftar.php" class="btn btn-brand">
                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Mulai Pendaftaran
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="ppdb-card p-4 text-center h-100">
                    <div class="d-flex justify-content-center mb-3">
                        <?php
                        $photoPath = !empty($registration['pas_foto'])
                            ? 'uploads/foto/' . $registration['pas_foto']
                            : null;
                        ?>
                        <?php if ($photoPath && is_file(__DIR__ . '/' . $photoPath)): ?>
                            <img src="<?= e($photoPath) ?>" alt="Pas foto <?= e($registration['nama_lengkap']) ?>" class="pas-foto-card">
                        <?php else: ?>
                            <div class="pas-foto-placeholder">
                                <i class="bi bi-person-bounding-box fs-3 mb-1" aria-hidden="true"></i>
                                <span>Pas Foto 3&times;4 Belum Diunggah</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="font-mono-code text-secondary mb-1"><?= e($registration['no_registrasi']) ?></div>
                    <h2 class="h5 fw-bold mb-2"><?= e($registration['nama_lengkap']) ?></h2>
                    <div class="mb-3">
                        <span class="badge-status <?= e(status_badge_class($registration['status_verifikasi'])) ?>">
                            <i class="bi <?= e(status_icon_class($registration['status_verifikasi'])) ?>" aria-hidden="true"></i>
                            Status: <?= e($registration['status_verifikasi']) ?>
                        </span>
                    </div>

                    <div class="text-start bg-light rounded p-3 small mb-3">
                        <div class="fw-semibold text-dark mb-1">Catatan Panitia</div>
                        <p class="text-secondary mb-0">
                            <?= !empty($registration['catatan_verifikasi'])
                                ? e($registration['catatan_verifikasi'])
                                : 'Berkas Anda sedang dalam antrean pemeriksaan panitia PPDB.' ?>
                        </p>
                        <?php if (!empty($registration['verifier_name'])): ?>
                            <div class="mt-2 pt-2 border-top text-secondary">
                                Verifikator: <strong class="text-dark"><?= e($registration['verifier_name']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&mode=preview" target="_blank" rel="noopener" class="btn btn-outline-brand btn-sm">
                            <i class="bi bi-printer me-1" aria-hidden="true"></i>Buka Pratinjau PDF
                        </a>
                        <a href="bukti_pendaftaran.php?id=<?= (int) $registration['id'] ?>&mode=download" class="btn btn-brand btn-sm">
                            <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh Bukti Pendaftaran
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="ppdb-card h-100">
                    <div class="ppdb-card-header">
                        <h2 class="h6 fw-bold mb-0">Ringkasan Biodata Pendaftaran</h2>
                    </div>
                    <div class="p-4">
                        <div class="row g-3 small">
                            <div class="col-sm-6">
                                <div class="text-secondary">NISN</div>
                                <div class="fw-semibold font-mono-code"><?= e($registration['nisn']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Kompetensi Keahlian</div>
                                <div class="fw-semibold"><?= e($registration['kode_jurusan']) ?> &mdash; <?= e($registration['nama_jurusan']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Jenis Kelamin</div>
                                <div class="fw-semibold"><?= e($registration['jenis_kelamin']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Tempat, Tanggal Lahir</div>
                                <div class="fw-semibold"><?= e($registration['tempat_lahir']) ?>, <?= e(format_tanggal_indo($registration['tanggal_lahir'])) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Agama</div>
                                <div class="fw-semibold"><?= e($registration['agama']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Nomor HP / WhatsApp</div>
                                <div class="fw-semibold font-mono-code"><?= e($registration['no_hp']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Sekolah Asal</div>
                                <div class="fw-semibold"><?= e($registration['sekolah_asal']) ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-secondary">Nilai Rata-rata Rapor</div>
                                <div class="fw-semibold font-mono-code"><?= number_format((float) $registration['nilai_rata_rata'], 2) ?></div>
                            </div>
                            <div class="col-12">
                                <div class="text-secondary">Alamat Lengkap</div>
                                <div class="fw-semibold"><?= e($registration['alamat']) ?></div>
                            </div>
                            <div class="col-12 pt-2 border-top text-secondary">
                                Terdaftar pada: <strong class="text-dark"><?= e(format_tanggal_indo($registration['created_at'])) ?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
