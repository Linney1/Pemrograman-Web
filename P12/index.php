<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = get_pdo();

// Ringkasan statistik pendaftar
$stats = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS diterima,
        SUM(CASE WHEN status_verifikasi = 'Menunggu' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status_verifikasi = 'Ditolak'  THEN 1 ELSE 0 END) AS ditolak,
        SUM(CASE WHEN pas_foto IS NOT NULL AND pas_foto <> '' THEN 1 ELSE 0 END) AS punya_foto
     FROM calon_siswa"
)->fetch();

$totalPendaftar = (int) ($stats['total'] ?? 0);
$totalDiterima  = (int) ($stats['diterima'] ?? 0);
$totalMenunggu  = (int) ($stats['menunggu'] ?? 0);
$totalDitolak   = (int) ($stats['ditolak'] ?? 0);
$totalFoto      = (int) ($stats['punya_foto'] ?? 0);

// Ringkasan kuota dan pendaftar per jurusan
$jurusanStats = $pdo->query(
    "SELECT
        j.id,
        j.kode_jurusan,
        j.nama_jurusan,
        j.kuota,
        j.deskripsi,
        COUNT(c.id) AS total_pendaftar,
        SUM(CASE WHEN c.status_verifikasi = 'Diterima' THEN 1 ELSE 0 END) AS total_diterima
     FROM jurusan j
     LEFT JOIN calon_siswa c ON c.jurusan_id = j.id
     GROUP BY j.id, j.kode_jurusan, j.nama_jurusan, j.kuota, j.deskripsi
     ORDER BY j.id ASC"
)->fetchAll();

$totalKuota = array_sum(array_map(static fn(array $row): int => (int) $row['kuota'], $jurusanStats));

// 5 pendaftar terbaru
$recentPendaftar = $pdo->query(
    "SELECT
        c.id,
        c.no_registrasi,
        c.nama_lengkap,
        c.pas_foto,
        c.status_verifikasi,
        j.kode_jurusan
     FROM calon_siswa c
     INNER JOIN jurusan j ON j.id = c.jurusan_id
     ORDER BY c.created_at DESC, c.id DESC
     LIMIT 5"
)->fetchAll();

$pageTitle = 'Beranda PPDB';
$activeNav = 'beranda';
require_once __DIR__ . '/includes/header.php';
?>

<section class="ppdb-hero mb-4">
  <div class="row align-items-center g-4">
    <div class="col-lg-8">
      <span class="ppdb-hero__eyebrow mb-3">
        <i class="bi bi-camera" aria-hidden="true"></i>
        Tahun Ajaran 2026/2027 &middot; Lengkap dengan Pas Foto 3&times;4
      </span>
      <h1 class="display-6 mb-3">Penerimaan Peserta Didik Baru SMK Nusantara</h1>
      <p class="ppdb-hero__lead mb-4">
        Portal resmi pendaftaran calon siswa baru yang mendukung unggah pas foto 3&times;4 dengan preview langsung,
        validasi tipe MIME asli, serta pengelolaan berkas foto otomatis saat edit atau hapus data.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <a href="daftar.php" class="btn btn-accent px-4 py-2">
          <i class="bi bi-person-plus-fill me-2" aria-hidden="true"></i>Daftar &amp; Unggah Foto
        </a>
        <a href="pendaftar.php" class="btn btn-light px-4 py-2 fw-semibold">
          <i class="bi bi-table me-2" aria-hidden="true"></i>Lihat Data Pendaftar
        </a>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="p-3 rounded-3" style="background-color: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.14);">
        <div class="small text-uppercase fw-semibold mb-2" style="color: #FDE68A; letter-spacing: 0.04em;">
          Ringkasan Daya Tampung
        </div>
        <div class="d-flex justify-content-between align-items-baseline mb-1">
          <span class="small" style="color: #CBD5E1;">Total Kuota Tersedia</span>
          <span class="fs-5 fw-bold text-white tabular-nums"><?= $totalKuota ?> Siswa</span>
        </div>
        <div class="d-flex justify-content-between align-items-baseline mb-1">
          <span class="small" style="color: #CBD5E1;">Pas Foto Terunggah</span>
          <span class="fs-5 fw-bold text-white tabular-nums"><?= $totalFoto ?> / <?= $totalPendaftar ?></span>
        </div>
        <div class="d-flex justify-content-between align-items-baseline">
          <span class="small" style="color: #CBD5E1;">Sisa Kursi Terisi</span>
          <span class="fs-5 fw-bold text-white tabular-nums"><?= max(0, $totalKuota - $totalDiterima) ?> Kursi</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="mb-4" aria-label="Statistik pendaftar">
  <div class="row g-3">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="stat-card__label">Total Pendaftar</span>
          <span class="stat-card__icon stat-card__icon--primary" aria-hidden="true">
            <i class="bi bi-people-fill"></i>
          </span>
        </div>
        <div class="stat-card__value tabular-nums"><?= $totalPendaftar ?></div>
        <div class="small text-secondary mt-1">Calon siswa terdaftar</div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="stat-card__label">Diterima</span>
          <span class="stat-card__icon stat-card__icon--success" aria-hidden="true">
            <i class="bi bi-check-circle-fill"></i>
          </span>
        </div>
        <div class="stat-card__value tabular-nums"><?= $totalDiterima ?></div>
        <div class="small text-secondary mt-1">Lolos verifikasi berkas</div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="stat-card__label">Menunggu</span>
          <span class="stat-card__icon stat-card__icon--warning" aria-hidden="true">
            <i class="bi bi-clock-fill"></i>
          </span>
        </div>
        <div class="stat-card__value tabular-nums"><?= $totalMenunggu ?></div>
        <div class="small text-secondary mt-1">Dalam antrean verifikasi</div>
      </div>
    </div>

    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="stat-card__label">Ditolak</span>
          <span class="stat-card__icon stat-card__icon--danger" aria-hidden="true">
            <i class="bi bi-x-circle-fill"></i>
          </span>
        </div>
        <div class="stat-card__value tabular-nums"><?= $totalDitolak ?></div>
        <div class="small text-secondary mt-1">Belum memenuhi syarat</div>
      </div>
    </div>
  </div>
</section>

<div class="row g-4">
  <div class="col-lg-7">
    <section class="surface-card h-100">
      <div class="surface-card__header">
        <h2 class="h5 mb-0 fw-bold">Kuota Kompetensi Keahlian</h2>
        <p class="small text-secondary mb-0">Perbandingan jumlah pendaftar terhadap daya tampung masing-masing jurusan.</p>
      </div>
      <div class="surface-card__body">
        <div class="d-flex flex-column gap-3">
          <?php foreach ($jurusanStats as $jurusan): ?>
            <?php
              $kuota    = max(1, (int) $jurusan['kuota']);
              $daftar   = (int) $jurusan['total_pendaftar'];
              $diterima = (int) $jurusan['total_diterima'];
              $persen   = min(100, (int) round(($daftar / $kuota) * 100));
            ?>
            <div class="p-3 rounded-3 border" style="border-color: var(--border-default) !important;">
              <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
                <div>
                  <span class="jurusan-tag me-2"><?= e($jurusan['kode_jurusan']) ?></span>
                  <span class="fw-semibold"><?= e($jurusan['nama_jurusan']) ?></span>
                </div>
                <div class="small tabular-nums text-secondary">
                  <strong class="text-dark"><?= $daftar ?></strong> pendaftar &middot;
                  <strong class="text-success"><?= $diterima ?></strong> diterima / <?= $kuota ?> kuota
                </div>
              </div>
              <p class="small text-secondary mb-2"><?= e($jurusan['deskripsi']) ?></p>
              <div class="quota-progress" role="progressbar" aria-label="Keterisian <?= e($jurusan['nama_jurusan']) ?>" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="quota-progress__bar <?= $persen >= 80 ? 'quota-progress__bar--accent' : '' ?>" style="width: <?= $persen ?>%;"></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </div>

  <div class="col-lg-5">
    <section class="surface-card h-100">
      <div class="surface-card__header d-flex justify-content-between align-items-center">
        <div>
          <h2 class="h5 mb-0 fw-bold">Pendaftar Terbaru</h2>
          <p class="small text-secondary mb-0">5 pendaftaran terakhir beserta pas foto 3&times;4.</p>
        </div>
        <a href="pendaftar.php" class="btn btn-outline-brand btn-sm">Semua Data</a>
      </div>
      <div class="table-responsive">
        <table class="table table-ppdb">
          <thead>
            <tr>
              <th>Calon Siswa</th>
              <th>Jurusan</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentPendaftar)): ?>
              <tr>
                <td colspan="3" class="text-center text-secondary py-4">
                  Belum ada data pendaftar.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($recentPendaftar as $row): ?>
                <?php $fotoUrl = pas_foto_url($row['pas_foto']); ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-2">
                      <span class="foto-thumb-3x4">
                        <?php if ($fotoUrl !== null): ?>
                          <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e($row['nama_lengkap']) ?>">
                        <?php else: ?>
                          <i class="bi bi-person-fill fs-5" aria-hidden="true"></i>
                        <?php endif; ?>
                      </span>
                      <div>
                        <a href="detail.php?id=<?= (int) $row['id'] ?>" class="fw-semibold text-decoration-none text-dark">
                          <?= e($row['nama_lengkap']) ?>
                        </a>
                        <div class="small text-secondary font-mono-code"><?= e($row['no_registrasi']) ?></div>
                      </div>
                    </div>
                  </td>
                  <td>
                    <span class="jurusan-tag"><?= e($row['kode_jurusan']) ?></span>
                  </td>
                  <td>
                    <span class="<?= status_badge_class($row['status_verifikasi']) ?>">
                      <i class="bi <?= status_icon($row['status_verifikasi']) ?>" aria-hidden="true"></i>
                      <?= e($row['status_verifikasi']) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
