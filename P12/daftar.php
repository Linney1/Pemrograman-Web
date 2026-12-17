<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo          = get_pdo();
$jurusanList  = get_jurusan_list($pdo);
$agamaOptions = get_agama_options();

$formData = [
    'nama_lengkap'    => '',
    'nisn'            => '',
    'jenis_kelamin'   => '',
    'tempat_lahir'    => '',
    'tanggal_lahir'   => '',
    'agama'           => '',
    'alamat'          => '',
    'no_hp'           => '',
    'sekolah_asal'    => '',
    'nilai_rata_rata' => '',
    'jurusan_id'      => 0,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['csrf'] = 'Token keamanan (CSRF) tidak valid. Silakan kirim ulang formulir.';
    } else {
        $result   = validate_calon_siswa($_POST, $pdo);
        $formData = $result['data'];
        $errors   = $result['errors'];

        $uploadedFilename = null;

        if (empty($errors)) {
            $upload = upload_pas_foto($_FILES['pas_foto'] ?? null, true);
            if (!$upload['ok']) {
                $errors['pas_foto'] = $upload['error'] ?? 'Gagal mengunggah pas foto.';
            } else {
                $uploadedFilename = $upload['filename'];
            }
        }

        if (empty($errors)) {
            $noRegistrasi = generate_no_registrasi($pdo);

            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO calon_siswa (
                        no_registrasi, jurusan_id, nama_lengkap, nisn, jenis_kelamin,
                        tempat_lahir, tanggal_lahir, agama, alamat, no_hp,
                        sekolah_asal, nilai_rata_rata, pas_foto, status_verifikasi
                     ) VALUES (
                        :no_registrasi, :jurusan_id, :nama_lengkap, :nisn, :jenis_kelamin,
                        :tempat_lahir, :tanggal_lahir, :agama, :alamat, :no_hp,
                        :sekolah_asal, :nilai_rata_rata, :pas_foto, 'Menunggu'
                     )"
                );

                $stmt->execute([
                    ':no_registrasi'   => $noRegistrasi,
                    ':jurusan_id'      => $formData['jurusan_id'],
                    ':nama_lengkap'    => $formData['nama_lengkap'],
                    ':nisn'            => $formData['nisn'],
                    ':jenis_kelamin'   => $formData['jenis_kelamin'],
                    ':tempat_lahir'    => $formData['tempat_lahir'],
                    ':tanggal_lahir'   => $formData['tanggal_lahir'],
                    ':agama'           => $formData['agama'],
                    ':alamat'          => $formData['alamat'],
                    ':no_hp'           => $formData['no_hp'],
                    ':sekolah_asal'    => $formData['sekolah_asal'],
                    ':nilai_rata_rata' => $formData['nilai_rata_rata'],
                    ':pas_foto'        => $uploadedFilename,
                ]);

                $newId = (int) $pdo->lastInsertId();

                set_flash(
                    'success',
                    sprintf(
                        'Pendaftaran dan pas foto berhasil disimpan. Nomor registrasi untuk %s adalah %s.',
                        $formData['nama_lengkap'],
                        $noRegistrasi
                    )
                );
                redirect('detail.php?id=' . $newId);
            } catch (Throwable $e) {
                delete_pas_foto($uploadedFilename);
                $errors['database'] = 'Terjadi kesalahan saat menyimpan data ke database. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Formulir Pendaftaran & Upload Pas Foto';
$activeNav = 'daftar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
  <div>
    <h1 class="h3 fw-bold mb-1">Formulir Pendaftaran Calon Siswa</h1>
    <p class="text-secondary mb-0">Lengkapi biodata, pilihan jurusan, serta unggah pas foto 3&times;4 (JPG/PNG maksimal 2 MB).</p>
  </div>
  <a href="pendaftar.php" class="btn btn-outline-brand btn-sm">
    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
  </a>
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
    <form method="post" action="daftar.php" enctype="multipart/form-data" class="needs-validation" novalidate>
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
            placeholder="Sesuai ijazah SMP/MTs"
          >
          <div class="invalid-feedback"><?= e($errors['nama_lengkap'] ?? 'Nama lengkap wajib diisi (minimal 3 karakter).') ?></div>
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
            placeholder="Contoh: 0098451299"
          >
          <div class="invalid-feedback"><?= e($errors['nisn'] ?? 'NISN harus tepat 10 digit angka.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="jenis_kelamin" class="form-label">Jenis Kelamin <span class="required-mark">*</span></label>
          <select
            class="form-select <?= isset($errors['jenis_kelamin']) ? 'is-invalid' : '' ?>"
            id="jenis_kelamin"
            name="jenis_kelamin"
            required
          >
            <option value="">-- Pilih Jenis Kelamin --</option>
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
            placeholder="Contoh: Surabaya"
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
          <select
            class="form-select <?= isset($errors['agama']) ? 'is-invalid' : '' ?>"
            id="agama"
            name="agama"
            required
          >
            <option value="">-- Pilih Agama --</option>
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
            placeholder="Contoh: 081234567890"
          >
          <div class="invalid-feedback"><?= e($errors['no_hp'] ?? 'Masukkan nomor HP aktif (10-16 digit).') ?></div>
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
            placeholder="Jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten"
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
            placeholder="Contoh: SMP Negeri 1 Surabaya"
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
            placeholder="0.00 - 100.00"
          >
          <div class="invalid-feedback"><?= e($errors['nilai_rata_rata'] ?? 'Masukkan nilai antara 0 sampai 100.') ?></div>
        </div>

        <div class="col-md-4">
          <label for="jurusan_id" class="form-label">Kompetensi Keahlian (Jurusan) <span class="required-mark">*</span></label>
          <select
            class="form-select <?= isset($errors['jurusan_id']) ? 'is-invalid' : '' ?>"
            id="jurusan_id"
            name="jurusan_id"
            required
          >
            <option value="">-- Pilih Jurusan --</option>
            <?php foreach ($jurusanList as $jurusan): ?>
              <option value="<?= (int) $jurusan['id'] ?>" <?= (int) $formData['jurusan_id'] === (int) $jurusan['id'] ? 'selected' : '' ?>>
                [<?= e($jurusan['kode_jurusan']) ?>] <?= e($jurusan['nama_jurusan']) ?> (Kuota <?= (int) $jurusan['kuota'] ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <div class="invalid-feedback"><?= e($errors['jurusan_id'] ?? 'Pilih kompetensi keahlian tujuan.') ?></div>
        </div>
      </div>

      <div class="form-section-title">
        <i class="bi bi-camera" aria-hidden="true"></i>
        Unggah Pas Foto 3&times;4
      </div>

      <div class="row g-3 align-items-start mb-4">
        <div class="col-auto">
          <div class="foto-preview-box">
            <img id="foto-preview-img" src="" alt="Preview pas foto 3x4" class="d-none" data-initial-src="">
            <div id="foto-preview-placeholder" class="px-2">
              <i class="bi bi-person-bounding-box fs-2 d-block mb-1 text-muted" aria-hidden="true"></i>
              <span class="small">Preview 3&times;4</span>
            </div>
          </div>
        </div>
        <div class="col">
          <label for="pas_foto" class="form-label">File Pas Foto 3&times;4 <span class="required-mark">*</span></label>
          <input
            type="file"
            class="form-control <?= isset($errors['pas_foto']) ? 'is-invalid' : '' ?>"
            id="pas_foto"
            name="pas_foto"
            accept="image/jpeg,image/png"
            required
          >
          <div class="invalid-feedback"><?= e($errors['pas_foto'] ?? 'Unggah pas foto berformat JPG atau PNG (maksimal 2 MB).') ?></div>
          <div class="form-text">
            Gunakan pas foto resmi rasio 3&times;4, format <strong>JPG</strong> atau <strong>PNG</strong>, ukuran maksimal <strong>2 MB</strong>.
          </div>
          <div id="foto-client-feedback" class="small fw-medium mt-2 d-none" aria-live="polite"></div>
          <div class="d-flex align-items-center gap-2 mt-2">
            <span id="foto-file-meta" class="small text-secondary font-mono-code"></span>
            <button type="button" id="foto-reset-btn" class="btn btn-outline-secondary btn-sm d-none">
              <i class="bi bi-x-lg me-1" aria-hidden="true"></i>Batalkan Pilihan
            </button>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap justify-content-end gap-2 pt-3 border-top">
        <a href="pendaftar.php" class="btn btn-outline-brand px-4">Batal</a>
        <button type="submit" class="btn btn-brand px-4">
          <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Simpan Pendaftaran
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
