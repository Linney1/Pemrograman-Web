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

$stmt = $pdo->prepare('SELECT * FROM calon_siswa WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pendaftar = $stmt->fetch();

if (!$pendaftar) {
    set_flash('warning', 'Data pendaftar tidak ditemukan.');
    redirect('pendaftar.php');
}

$jurusanList     = get_jurusan_list($pdo);
$agamaOptions    = get_agama_options();
$verifikatorList = get_verifikator_list($pdo);
$allowedStatus   = ['Menunggu', 'Diterima', 'Ditolak'];
$currentFoto     = $pendaftar['pas_foto'] ?? null;
$currentFotoUrl  = pas_foto_url($currentFoto);

$formData = [
    'nama_lengkap'       => $pendaftar['nama_lengkap'],
    'nisn'               => $pendaftar['nisn'],
    'jenis_kelamin'      => $pendaftar['jenis_kelamin'],
    'tempat_lahir'       => $pendaftar['tempat_lahir'],
    'tanggal_lahir'      => $pendaftar['tanggal_lahir'],
    'agama'              => $pendaftar['agama'],
    'alamat'             => $pendaftar['alamat'],
    'no_hp'              => $pendaftar['no_hp'],
    'sekolah_asal'       => $pendaftar['sekolah_asal'],
    'nilai_rata_rata'    => (string) $pendaftar['nilai_rata_rata'],
    'jurusan_id'         => (int) $pendaftar['jurusan_id'],
    'status_verifikasi'  => $pendaftar['status_verifikasi'],
    'catatan_verifikasi' => (string) ($pendaftar['catatan_verifikasi'] ?? ''),
    'verified_by'        => $pendaftar['verified_by'] !== null ? (int) $pendaftar['verified_by'] : 0,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $result   = validate_calon_siswa($_POST, $pdo, $id);
        $formData = array_merge($formData, $result['data']);
        $errors   = $result['errors'];

        $formData['status_verifikasi']  = trim((string) ($_POST['status_verifikasi'] ?? 'Menunggu'));
        $formData['catatan_verifikasi'] = trim((string) ($_POST['catatan_verifikasi'] ?? ''));
        $formData['verified_by']        = (int) ($_POST['verified_by'] ?? 0);

        if (!in_array($formData['status_verifikasi'], $allowedStatus, true)) {
            $errors['status_verifikasi'] = 'Status verifikasi tidak valid.';
        }

        $verifiedByValue = null;
        if ($formData['verified_by'] > 0) {
            $validIds = array_map(static fn(array $u): int => (int) $u['id'], $verifikatorList);
            if (!in_array($formData['verified_by'], $validIds, true)) {
                $errors['verified_by'] = 'Verifikator yang dipilih tidak valid.';
            } else {
                $verifiedByValue = $formData['verified_by'];
            }
        }

        $newUploadedPhoto = null;
        if (empty($errors)) {
            $upload = upload_pas_foto($_FILES['pas_foto'] ?? null, false);
            if (!$upload['ok']) {
                $errors['pas_foto'] = $upload['error'] ?? 'Gagal mengunggah pas foto baru.';
            } else {
                $newUploadedPhoto = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $photoToSave = $newUploadedPhoto ?? $currentFoto;

            try {
                $stmtUpdate = $pdo->prepare(
                    "UPDATE calon_siswa
                     SET jurusan_id = :jurusan_id,
                         nama_lengkap = :nama_lengkap,
                         nisn = :nisn,
                         jenis_kelamin = :jenis_kelamin,
                         tempat_lahir = :tempat_lahir,
                         tanggal_lahir = :tanggal_lahir,
                         agama = :agama,
                         alamat = :alamat,
                         no_hp = :no_hp,
                         sekolah_asal = :sekolah_asal,
                         nilai_rata_rata = :nilai_rata_rata,
                         pas_foto = :pas_foto,
                         status_verifikasi = :status_verifikasi,
                         catatan_verifikasi = :catatan_verifikasi,
                         verified_by = :verified_by
                     WHERE id = :id"
                );

                $stmtUpdate->execute([
                    ':jurusan_id'         => $formData['jurusan_id'],
                    ':nama_lengkap'       => $formData['nama_lengkap'],
                    ':nisn'               => $formData['nisn'],
                    ':jenis_kelamin'      => $formData['jenis_kelamin'],
                    ':tempat_lahir'       => $formData['tempat_lahir'],
                    ':tanggal_lahir'      => $formData['tanggal_lahir'],
                    ':agama'              => $formData['agama'],
                    ':alamat'             => $formData['alamat'],
                    ':no_hp'              => $formData['no_hp'],
                    ':sekolah_asal'       => $formData['sekolah_asal'],
                    ':nilai_rata_rata'    => $formData['nilai_rata_rata'],
                    ':pas_foto'           => $photoToSave,
                    ':status_verifikasi'  => $formData['status_verifikasi'],
                    ':catatan_verifikasi' => $formData['catatan_verifikasi'] !== '' ? $formData['catatan_verifikasi'] : null,
                    ':verified_by'        => $verifiedByValue,
                    ':id'                 => $id,
                ]);

                // Hapus foto lama jika user mengunggah foto pengganti
                if ($newUploadedPhoto !== null && !empty($currentFoto) && $currentFoto !== $newUploadedPhoto) {
                    delete_pas_foto($currentFoto);
                }

                set_flash(
                    'success',
                    sprintf(
                        'Perubahan data %s (%s) berhasil disimpan.',
                        $formData['nama_lengkap'],
                        $pendaftar['no_registrasi']
                    )
                );
                redirect('detail.php?id=' . $id);
            } catch (Throwable $e) {
                if ($newUploadedPhoto !== null) {
                    delete_pas_foto($newUploadedPhoto);
                }
                $errors['database'] = 'Gagal menyimpan perubahan ke database. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Edit Pendaftar — ' . $pendaftar['no_registrasi'];
$activeNav = 'pendaftar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
      <h1 class="h3 fw-bold mb-0">Edit &amp; Verifikasi Pendaftar</h1>
      <span class="jurusan-tag"><?= e($pendaftar['no_registrasi']) ?></span>
    </div>
    <p class="text-secondary mb-0">Perbarui biodata, ganti pas foto 3&times;4 bila perlu, atau ubah status verifikasi.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="detail.php?id=<?= (int) $id ?>" class="btn btn-outline-brand btn-sm">
      <i class="bi bi-eye me-1" aria-hidden="true"></i>Detail
    </a>
    <a href="pendaftar.php" class="btn btn-outline-brand btn-sm">
      <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Daftar
    </a>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger mb-4" role="alert" id="error-summary" tabindex="-1">
    <div class="fw-semibold mb-1">
      <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
      Terdapat <?= count($errors) ?> kesalahan pada isian formulir:
    </div>
    <ul class="mb-0 ps-3">
      <?php foreach ($errors as $field => $msg): ?>
        <li>
          <?php if (!in_array($field, ['csrf', 'database'], true)): ?>
            <a href="#<?= e($field) ?>" class="alert-link"><?= e($msg) ?></a>
          <?php else: ?>
            <?= e($msg) ?>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="surface-card">
  <div class="surface-card__body">
    <form method="post" action="edit.php?id=<?= (int) $id ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
      <?= csrf_field() ?>

      <div class="form-section-title">
        <i class="bi bi-person-vcard" aria-hidden="true"></i>
        Identitas Calon Siswa
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label for="nama_lengkap" class="form-label">Nama Lengkap <span class="required-mark">*</span></label>
          <input
            type="text"
            class="form-control <?= isset($errors['nama_lengkap']) ? 'is-invalid' : '' ?>"
            id="nama_lengkap"
            name="nama_lengkap"
            value="<?= e($formData['nama_lengkap']) ?>"
            minlength="3"
            maxlength="100"
            required
          >
          <div class="invalid-feedback"><?= e($errors['nama_lengkap'] ?? 'Nama lengkap wajib diisi.') ?></div>
        </div>

        <div class="col-md-6">
          <label for="nisn" class="form-label">NISN (10 Digit) <span class="required-mark">*</span></label>
          <input
            type="text"
            class="form-control font-mono-code <?= isset($errors['nisn']) ? 'is-invalid' : '' ?>"
            id="nisn"
            name="nisn"
            value="<?= e($formData['nisn']) ?>"
            pattern="\d{10}"
            maxlength="10"
            inputmode="numeric"
            required
          >
          <div class="invalid-feedback"><?= e($errors['nisn'] ?? 'NISN harus tepat 10 digit angka.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="required-mark">*</span></label>
          <select class="form-select <?= isset($errors['jenis_kelamin']) ? 'is-invalid' : '' ?>" id="jenis_kelamin" name="jenis_kelamin" required>
            <option value="Laki-laki" <?= $formData['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="Perempuan" <?= $formData['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
          </select>
          <div class="invalid-feedback"><?= e($errors['jenis_kelamin'] ?? 'Pilih jenis kelamin.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="tempat_lahir" class="form-label">Tempat Lahir <span class="required-mark">*</span></label>
          <input
            type="text"
            class="form-control <?= isset($errors['tempat_lahir']) ? 'is-invalid' : '' ?>"
            id="tempat_lahir"
            name="tempat_lahir"
            value="<?= e($formData['tempat_lahir']) ?>"
            maxlength="60"
            required
          >
          <div class="invalid-feedback"><?= e($errors['tempat_lahir'] ?? 'Tempat lahir wajib diisi.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="tanggal_lahir" class="form-label">Tanggal Lahir <span class="required-mark">*</span></label>
          <input
            type="date"
            class="form-control <?= isset($errors['tanggal_lahir']) ? 'is-invalid' : '' ?>"
            id="tanggal_lahir"
            name="tanggal_lahir"
            value="<?= e($formData['tanggal_lahir']) ?>"
            required
          >
          <div class="invalid-feedback"><?= e($errors['tanggal_lahir'] ?? 'Tanggal lahir wajib diisi.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="agama" class="form-label">Agama <span class="required-mark">*</span></label>
          <select class="form-select <?= isset($errors['agama']) ? 'is-invalid' : '' ?>" id="agama" name="agama" required>
            <?php foreach ($agamaOptions as $agama): ?>
              <option value="<?= e($agama) ?>" <?= $formData['agama'] === $agama ? 'selected' : '' ?>><?= e($agama) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['agama'] ?? 'Pilih agama.') ?></div>
        </div>

        <div class="col-md-8">
          <label for="no_hp" class="form-label">Nomor HP / WhatsApp <span class="required-mark">*</span></label>
          <input
            type="tel"
            class="form-control <?= isset($errors['no_hp']) ? 'is-invalid' : '' ?>"
            id="no_hp"
            name="no_hp"
            value="<?= e($formData['no_hp']) ?>"
            pattern="[0-9+\-\s]{10,16}"
            required
          >
          <div class="invalid-feedback"><?= e($errors['no_hp'] ?? 'Masukkan nomor HP aktif.') ?></div>
        </div>

        <div class="col-12">
          <label for="alamat" class="form-label">Alamat Lengkap <span class="required-mark">*</span></label>
          <textarea
            class="form-control <?= isset($errors['alamat']) ? 'is-invalid' : '' ?>"
            id="alamat"
            name="alamat"
            rows="3"
            minlength="10"
            required
          ><?= e($formData['alamat']) ?></textarea>
          <div class="invalid-feedback"><?= e($errors['alamat'] ?? 'Alamat wajib diisi minimal 10 karakter.') ?></div>
        </div>
      </div>

      <div class="form-section-title">
        <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
        Data Akademik &amp; Pilihan Jurusan
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-5">
          <label for="sekolah_asal" class="form-label">Sekolah Asal (SMP/MTs) <span class="required-mark">*</span></label>
          <input
            type="text"
            class="form-control <?= isset($errors['sekolah_asal']) ? 'is-invalid' : '' ?>"
            id="sekolah_asal"
            name="sekolah_asal"
            value="<?= e($formData['sekolah_asal']) ?>"
            minlength="3"
            maxlength="100"
            required
          >
          <div class="invalid-feedback"><?= e($errors['sekolah_asal'] ?? 'Nama sekolah asal wajib diisi.') ?></div>
        </div>

        <div class="col-md-3">
          <label for="nilai_rata_rata" class="form-label">Nilai Rata-rata Rapor <span class="required-mark">*</span></label>
          <input
            type="number"
            step="0.01"
            min="0"
            max="100"
            class="form-control tabular-nums <?= isset($errors['nilai_rata_rata']) ? 'is-invalid' : '' ?>"
            id="nilai_rata_rata"
            name="nilai_rata_rata"
            value="<?= e((string) $formData['nilai_rata_rata']) ?>"
            required
          >
          <div class="invalid-feedback"><?= e($errors['nilai_rata_rata'] ?? 'Masukkan nilai 0 sampai 100.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="jurusan_id" class="form-label">Kompetensi Keahlian (Jurusan) <span class="required-mark">*</span></label>
          <select class="form-select <?= isset($errors['jurusan_id']) ? 'is-invalid' : '' ?>" id="jurusan_id" name="jurusan_id" required>
            <?php foreach ($jurusanList as $jurusan): ?>
              <option value="<?= (int) $jurusan['id'] ?>" <?= (int) $formData['jurusan_id'] === (int) $jurusan['id'] ? 'selected' : '' ?>>
                [<?= e($jurusan['kode_jurusan']) ?>] <?= e($jurusan['nama_jurusan']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['jurusan_id'] ?? 'Pilih jurusan.') ?></div>
        </div>
      </div>

      <div class="form-section-title">
        <i class="bi bi-camera" aria-hidden="true"></i>
        Pas Foto 3&times;4 (Opsional saat Edit)
      </div>

      <div class="row g-3 align-items-start mb-4">
        <div class="col-auto">
          <div class="foto-preview-box">
            <img
              id="foto-preview-img"
              src="<?= $currentFotoUrl !== null ? e($currentFotoUrl) : '' ?>"
              alt="Pas foto saat ini"
              class="<?= $currentFotoUrl !== null ? '' : 'd-none' ?>"
              data-initial-src="<?= $currentFotoUrl !== null ? e($currentFotoUrl) : '' ?>"
            >
            <div id="foto-preview-placeholder" class="px-2 <?= $currentFotoUrl !== null ? 'd-none' : '' ?>">
              <i class="bi bi-person-bounding-box fs-2 d-block mb-1 text-muted" aria-hidden="true"></i>
              <span class="small">Belum ada foto</span>
            </div>
          </div>
        </div>
        <div class="col">
          <label for="pas_foto" class="form-label">Ganti Pas Foto 3&times;4</label>
          <input
            type="file"
            class="form-control <?= isset($errors['pas_foto']) ? 'is-invalid' : '' ?>"
            id="pas_foto"
            name="pas_foto"
            accept="image/jpeg,image/png"
          >
          <div class="invalid-feedback"><?= e($errors['pas_foto'] ?? 'File pas foto tidak valid.') ?></div>
          <div class="form-text">
            Biarkan kosong untuk mempertahankan foto saat ini. Jika Anda memilih foto baru (JPG/PNG maksimal 2 MB), foto lama akan dihapus otomatis dari server.
          </div>
          <div id="foto-client-feedback" class="small fw-medium mt-2 d-none" aria-live="polite"></div>
          <div class="d-flex align-items-center gap-2 mt-2">
            <span id="foto-file-meta" class="small text-secondary font-mono-code"></span>
            <button type="button" id="foto-reset-btn" class="btn btn-outline-secondary btn-sm d-none">
              <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Batalkan Pilihan Baru
            </button>
          </div>
        </div>
      </div>

      <div class="form-section-title">
        <i class="bi bi-shield-check" aria-hidden="true"></i>
        Status Verifikasi Panitia
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label for="status_verifikasi" class="form-label">Status Verifikasi <span class="required-mark">*</span></label>
          <select class="form-select <?= isset($errors['status_verifikasi']) ? 'is-invalid' : '' ?>" id="status_verifikasi" name="status_verifikasi" required>
            <?php foreach ($allowedStatus as $st): ?>
              <option value="<?= e($st) ?>" <?= $formData['status_verifikasi'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['status_verifikasi'] ?? 'Pilih status verifikasi.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="verified_by" class="form-label">Diverifikasi Oleh</label>
          <select class="form-select <?= isset($errors['verified_by']) ? 'is-invalid' : '' ?>" id="verified_by" name="verified_by">
            <option value="0">-- Belum ditentukan --</option>
            <?php foreach ($verifikatorList as $verifikator): ?>
              <option value="<?= (int) $verifikator['id'] ?>" <?= (int) $formData['verified_by'] === (int) $verifikator['id'] ? 'selected' : '' ?>>
                <?= e($verifikator['nama_lengkap']) ?> (<?= e($verifikator['role']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['verified_by'] ?? 'Pilih verifikator yang valid.') ?></div>
        </div>

        <div class="col-12">
          <label for="catatan_verifikasi" class="form-label">Catatan Verifikasi</label>
          <textarea
            class="form-control"
            id="catatan_verifikasi"
            name="catatan_verifikasi"
            rows="2"
            placeholder="Catatan hasil pemeriksaan berkas atau alasan penerimaan/penolakan (opsional)"
          ><?= e($formData['catatan_verifikasi']) ?></textarea>
        </div>
      </div>

      <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
        <a href="detail.php?id=<?= (int) $id ?>" class="btn btn-outline-brand px-4">Batal</a>
        <button type="submit" class="btn btn-brand px-4">
          <i class="bi bi-save me-1" aria-hidden="true"></i>Simpan Perubahan
        </button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script src="assets/js/upload-preview.js"></script>
<script>
(() => {
  'use strict';
  const form = document.querySelector('.needs-validation');
  if (!form) return;

  form.addEventListener('submit', (event) => {
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
    }
    form.classList.add('was-validated');
  });

  const errorSummary = document.getElementById('error-summary');
  if (errorSummary) {
    errorSummary.focus();
  }
})();
</script>
HTML;
require_once __DIR__ . '/includes/footer.php';
?>
