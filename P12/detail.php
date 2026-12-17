<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_pdo();
$id  = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    set_flash('danger', 'ID pendaftar tidak valid.');
    redirect('pendaftar.php');
}

$stmt = $pdo->prepare(
    "SELECT
        c.*,
        j.kode_jurusan,
        j.nama_jurusan,
        v.nama_lengkap AS verifikator_nama,
        v.role AS verifikator_role
     FROM calon_siswa c
     INNER JOIN jurusan j ON j.id = c.jurusan_id
     LEFT JOIN users v ON v.id = c.verified_by
     WHERE c.id = :id
     LIMIT 1"
);
$stmt->execute([':id' => $id]);
$pendaftar = $stmt->fetch();

if (!$pendaftar) {
    set_flash('warning', 'Data pendaftar tidak ditemukan.');
    redirect('pendaftar.php');
}

$fotoUrl = pas_foto_url($pendaftar['pas_foto']);

$pageTitle = 'Detail Pendaftar — ' . $pendaftar['no_registrasi'];
$activeNav = 'pendaftar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
      <h1 class="h3 fw-bold mb-0">Kartu Detail Calon Siswa</h1>
      <span class="jurusan-tag"><?= e($pendaftar['no_registrasi']) ?></span>
    </div>
    <p class="text-secondary mb-0">Informasi lengkap biodata, berkas pas foto 3&times;4, dan status verifikasi.</p>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="pendaftar.php" class="btn btn-outline-brand btn-sm">
      <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
    </a>
    <a href="edit.php?id=<?= (int) $pendaftar['id'] ?>" class="btn btn-brand btn-sm">
      <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit &amp; Verifikasi
    </a>
  </div>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <section class="surface-card h-100">
      <div class="surface-card__body text-center">
        <div class="foto-detail-3x4 mb-3">
          <?php if ($fotoUrl !== null): ?>
            <img src="<?= e($fotoUrl) ?>" alt="Pas foto 3x4 <?= e($pendaftar['nama_lengkap']) ?>">
          <?php else: ?>
            <i class="bi bi-person-bounding-box fs-1 mb-2" aria-hidden="true"></i>
            <span class="small px-3">Belum ada pas foto 3&times;4</span>
          <?php endif; ?>
        </div>

        <h2 class="h5 fw-bold mb-1"><?= e($pendaftar['nama_lengkap']) ?></h2>
        <div class="small text-secondary font-mono-code mb-3">NISN <?= e($pendaftar['nisn']) ?></div>

        <div class="mb-3">
          <span class="<?= status_badge_class($pendaftar['status_verifikasi']) ?>">
            <i class="bi <?= status_icon($pendaftar['status_verifikasi']) ?>" aria-hidden="true"></i>
            <?= e($pendaftar['status_verifikasi']) ?>
          </span>
        </div>

        <div class="p-3 rounded-3 text-start" style="background-color: var(--bg-subtle); border: 1px solid var(--border-default);">
          <div class="small text-secondary mb-1">Kompetensi Keahlian</div>
          <div class="fw-semibold">
            <span class="jurusan-tag me-1"><?= e($pendaftar['kode_jurusan']) ?></span>
            <?= e($pendaftar['nama_jurusan']) ?>
          </div>
          <hr class="my-2">
          <div class="small text-secondary mb-1">Nilai Rata-rata Rapor</div>
          <div class="fs-5 fw-bold tabular-nums"><?= number_format((float) $pendaftar['nilai_rata_rata'], 2) ?></div>
        </div>

        <?php if ($fotoUrl === null): ?>
          <a href="edit.php?id=<?= (int) $pendaftar['id'] ?>#pas_foto" class="btn btn-accent btn-sm w-100 mt-3">
            <i class="bi bi-upload me-1" aria-hidden="true"></i>Unggah Pas Foto 3&times;4
          </a>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <div class="col-lg-8">
    <section class="surface-card mb-4">
      <div class="surface-card__header">
        <h2 class="h5 fw-bold mb-0">Biodata Lengkap</h2>
      </div>
      <div class="surface-card__body">
        <dl class="row detail-grid mb-0">
          <div class="col-sm-6">
            <dt>Nomor Registrasi</dt>
            <dd class="font-mono-code fw-semibold"><?= e($pendaftar['no_registrasi']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>NISN</dt>
            <dd class="font-mono-code"><?= e($pendaftar['nisn']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Jenis Kelamin</dt>
            <dd><?= e($pendaftar['jenis_kelamin']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Agama</dt>
            <dd><?= e($pendaftar['agama']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Tempat, Tanggal Lahir</dt>
            <dd><?= e($pendaftar['tempat_lahir']) ?>, <?= e(format_tanggal_id($pendaftar['tanggal_lahir'])) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Nomor HP / WhatsApp</dt>
            <dd class="font-mono-code"><?= e($pendaftar['no_hp']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Sekolah Asal</dt>
            <dd><?= e($pendaftar['sekolah_asal']) ?></dd>
          </div>
          <div class="col-sm-6">
            <dt>Tanggal Daftar</dt>
            <dd><?= e(format_tanggal_id((string) $pendaftar['created_at'])) ?></dd>
          </div>
          <div class="col-12">
            <dt>Alamat Lengkap</dt>
            <dd class="mb-0"><?= nl2br(e($pendaftar['alamat'])) ?></dd>
          </div>
        </dl>
      </div>
    </section>

    <section class="surface-card">
      <div class="surface-card__header d-flex justify-content-between align-items-center">
        <h2 class="h5 fw-bold mb-0">Informasi Verifikasi</h2>
        <button
          type="button"
          class="btn btn-outline-danger btn-sm"
          data-bs-toggle="modal"
          data-bs-target="#deleteDetailModal"
        >
          <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus Pendaftar
        </button>
      </div>
      <div class="surface-card__body">
        <dl class="row detail-grid mb-0">
          <div class="col-sm-6">
            <dt>Status Saat Ini</dt>
            <dd>
              <span class="<?= status_badge_class($pendaftar['status_verifikasi']) ?>">
                <i class="bi <?= status_icon($pendaftar['status_verifikasi']) ?>" aria-hidden="true"></i>
                <?= e($pendaftar['status_verifikasi']) ?>
              </span>
            </dd>
          </div>
          <div class="col-sm-6">
            <dt>Verifikator</dt>
            <dd>
              <?php if (!empty($pendaftar['verifikator_nama'])): ?>
                <?= e($pendaftar['verifikator_nama']) ?> (<?= e($pendaftar['verifikator_role']) ?>)
              <?php else: ?>
                <span class="text-secondary">Belum diverifikasi</span>
              <?php endif; ?>
            </dd>
          </div>
          <div class="col-12">
            <dt>Catatan Verifikasi</dt>
            <dd class="mb-0">
              <?php if (!empty($pendaftar['catatan_verifikasi'])): ?>
                <?= nl2br(e($pendaftar['catatan_verifikasi'])) ?>
              <?php else: ?>
                <span class="text-secondary">Tidak ada catatan.</span>
              <?php endif; ?>
            </dd>
          </div>
        </dl>
      </div>
    </section>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteDetailModal" tabindex="-1" aria-labelledby="deleteDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="hapus.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $pendaftar['id'] ?>">

        <div class="modal-header">
          <h2 class="modal-title h5 fw-bold text-danger" id="deleteDetailModalLabel">
            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Konfirmasi Hapus Data
          </h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
        </div>

        <div class="modal-body">
          <p class="mb-2">Anda yakin ingin menghapus data <strong><?= e($pendaftar['nama_lengkap']) ?></strong> (<code><?= e($pendaftar['no_registrasi']) ?></code>)?</p>
          <p class="small text-secondary mb-0">File pas foto yang terhubung di <code>uploads/foto/</code> juga akan dihapus permanen.</p>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-outline-brand" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-danger">
            <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Ya, Hapus Data
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
