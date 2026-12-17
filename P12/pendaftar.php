<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo         = get_pdo();
$jurusanList = get_jurusan_list($pdo);

// Parameter pencarian dan filter
$q         = trim((string) ($_GET['q'] ?? ''));
$jurusanId = filter_input(INPUT_GET, 'jurusan', FILTER_VALIDATE_INT) ?: 0;
$status    = trim((string) ($_GET['status'] ?? ''));

$allowedStatus = ['Menunggu', 'Diterima', 'Ditolak'];
if (!in_array($status, $allowedStatus, true)) {
    $status = '';
}

$where  = [];
$params = [];

if ($q !== '') {
    $where[]      = '(c.nama_lengkap LIKE :q OR c.nisn LIKE :q OR c.no_registrasi LIKE :q OR c.sekolah_asal LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}

if ($jurusanId > 0) {
    $where[]               = 'c.jurusan_id = :jurusan_id';
    $params[':jurusan_id'] = $jurusanId;
}

if ($status !== '') {
    $where[]           = 'c.status_verifikasi = :status';
    $params[':status'] = $status;
}

$sql = "SELECT
            c.id,
            c.no_registrasi,
            c.nama_lengkap,
            c.nisn,
            c.jenis_kelamin,
            c.sekolah_asal,
            c.nilai_rata_rata,
            c.pas_foto,
            c.status_verifikasi,
            c.created_at,
            j.kode_jurusan,
            j.nama_jurusan
        FROM calon_siswa c
        INNER JOIN jurusan j ON j.id = c.jurusan_id";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY c.created_at DESC, c.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pendaftarList = $stmt->fetchAll();

$hasFilter = ($q !== '' || $jurusanId > 0 || $status !== '');

$pageTitle = 'Data Pendaftar PPDB';
$activeNav = 'pendaftar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Data Pendaftar Calon Siswa</h1>
    <p class="text-secondary mb-0">
      Menampilkan <strong class="text-dark tabular-nums"><?= count($pendaftarList) ?></strong> pendaftar<?= $hasFilter ? ' sesuai filter aktif' : '' ?>.
    </p>
  </div>
  <a href="daftar.php" class="btn btn-brand">
    <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Tambah Pendaftar
  </a>
</div>

<section class="surface-card mb-4" aria-label="Pencarian dan filter">
  <div class="surface-card__body">
    <form method="get" action="pendaftar.php" class="row g-3 align-items-end">
      <div class="col-md-5">
        <label for="q" class="form-label">Cari Pendaftar</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search text-secondary" aria-hidden="true"></i></span>
          <input
            type="search"
            class="form-control"
            id="q"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Nama, NISN, No. Registrasi, atau Sekolah Asal"
          >
        </div>
      </div>

      <div class="col-md-3">
        <label for="jurusan" class="form-label">Jurusan</label>
        <select class="form-select" id="jurusan" name="jurusan">
          <option value="">Semua Jurusan</option>
          <?php foreach ($jurusanList as $jurusan): ?>
            <option value="<?= (int) $jurusan['id'] ?>" <?= $jurusanId === (int) $jurusan['id'] ? 'selected' : '' ?>>
              [<?= e($jurusan['kode_jurusan']) ?>] <?= e($jurusan['nama_jurusan']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-2">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status">
          <option value="">Semua Status</option>
          <?php foreach ($allowedStatus as $st): ?>
            <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-brand flex-grow-1">Filter</button>
        <?php if ($hasFilter): ?>
          <a href="pendaftar.php" class="btn btn-outline-brand" title="Reset filter" aria-label="Reset filter">
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
          </a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</section>

<section class="surface-card" aria-label="Tabel pendaftar">
  <div class="table-responsive">
    <table class="table table-ppdb">
      <thead>
        <tr>
          <th>Foto 3&times;4</th>
          <th>No. Registrasi</th>
          <th>Calon Siswa</th>
          <th>Jurusan</th>
          <th>Sekolah Asal</th>
          <th class="text-end">Nilai</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pendaftarList)): ?>
          <tr>
            <td colspan="8" class="text-center py-5 text-secondary">
              <i class="bi bi-inbox fs-2 d-block mb-2 text-muted" aria-hidden="true"></i>
              Tidak ada data pendaftar yang cocok dengan kriteria pencarian.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($pendaftarList as $row): ?>
            <?php $fotoUrl = pas_foto_url($row['pas_foto']); ?>
            <tr>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="foto-thumb-3x4" title="Lihat detail <?= e($row['nama_lengkap']) ?>">
                  <?php if ($fotoUrl !== null): ?>
                    <img src="<?= e($fotoUrl) ?>" alt="Pas foto <?= e($row['nama_lengkap']) ?>">
                  <?php else: ?>
                    <i class="bi bi-person-fill fs-5" aria-hidden="true"></i>
                  <?php endif; ?>
                </a>
              </td>
              <td class="font-mono-code text-nowrap fw-semibold"><?= e($row['no_registrasi']) ?></td>
              <td>
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="fw-semibold text-decoration-none text-dark">
                  <?= e($row['nama_lengkap']) ?>
                </a>
                <div class="small text-secondary">
                  NISN: <span class="font-mono-code"><?= e($row['nisn']) ?></span> &middot; <?= e($row['jenis_kelamin']) ?>
                </div>
              </td>
              <td>
                <span class="jurusan-tag"><?= e($row['kode_jurusan']) ?></span>
                <div class="small text-secondary mt-1"><?= e($row['nama_jurusan']) ?></div>
              </td>
              <td><?= e($row['sekolah_asal']) ?></td>
              <td class="text-end fw-semibold tabular-nums"><?= number_format((float) $row['nilai_rata_rata'], 2) ?></td>
              <td>
                <span class="<?= status_badge_class($row['status_verifikasi']) ?>">
                  <i class="bi <?= status_icon($row['status_verifikasi']) ?>" aria-hidden="true"></i>
                  <?= e($row['status_verifikasi']) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <a href="detail.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-brand btn-sm" title="Lihat detail pendaftar">
                  <i class="bi bi-eye" aria-hidden="true"></i>
                  <span class="visually-hidden">Detail <?= e($row['nama_lengkap']) ?></span>
                </a>
                <a href="edit.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline-brand btn-sm ms-1" title="Edit data dan foto">
                  <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                </a>
                <button
                  type="button"
                  class="btn btn-outline-danger btn-sm ms-1"
                  data-bs-toggle="modal"
                  data-bs-target="#deleteModal"
                  data-id="<?= (int) $row['id'] ?>"
                  data-nama="<?= e($row['nama_lengkap']) ?>"
                  data-noreg="<?= e($row['no_registrasi']) ?>"
                  aria-label="Hapus pendaftar <?= e($row['nama_lengkap']) ?>"
                >
                  <i class="bi bi-trash3" aria-hidden="true"></i>
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Modal Konfirmasi Hapus (POST + CSRF) -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="post" action="hapus.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" id="delete-id" value="">

        <div class="modal-header">
          <h2 class="modal-title h5 fw-bold text-danger" id="deleteModalLabel">
            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>Konfirmasi Hapus Data
          </h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
        </div>

        <div class="modal-body">
          <p class="mb-2">Anda yakin ingin menghapus data pendaftar beserta berkas pas fotonya secara permanen?</p>
          <div class="p-3 rounded-3 bg-light border">
            <div class="fw-semibold" id="delete-nama">-</div>
            <div class="small text-secondary font-mono-code" id="delete-noreg">-</div>
          </div>
          <p class="small text-secondary mt-3 mb-0">File pas foto pada <code>uploads/foto/</code> juga akan dihapus dari server.</p>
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

<?php
$extraScripts = <<<'HTML'
<script>
(() => {
  'use strict';
  const deleteModal = document.getElementById('deleteModal');
  if (!deleteModal) return;

  deleteModal.addEventListener('show.bs.modal', (event) => {
    const trigger = event.relatedTarget;
    if (!trigger) return;

    document.getElementById('delete-id').value = trigger.getAttribute('data-id') || '';
    document.getElementById('delete-nama').textContent = trigger.getAttribute('data-nama') || '-';
    document.getElementById('delete-noreg').textContent = trigger.getAttribute('data-noreg') || '-';
  });
})();
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
