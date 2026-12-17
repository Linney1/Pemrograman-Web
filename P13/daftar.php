<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$pdo = get_pdo();
$authUser = current_user();

// Pengurus bersifat read-only, tidak boleh mengisi formulir.
if ($authUser && $authUser['role'] === 'pengurus') {
    require_role(['admin', 'pegawai', 'siswa']);
}

$jurusanList = $pdo->query('SELECT id, kode_jurusan, nama_jurusan, kuota FROM jurusan ORDER BY id ASC')->fetchAll();
$agamaOptions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

$errors = [];
$old = [
    'nama_lengkap'    => $authUser && $authUser['role'] === 'siswa' ? (string) $authUser['nama_lengkap'] : '',
    'nisn'            => '',
    'jurusan_id'      => '',
    'jenis_kelamin'   => 'Laki-laki',
    'tempat_lahir'    => '',
    'tanggal_lahir'   => '',
    'agama'           => 'Islam',
    'alamat'          => '',
    'no_hp'           => '',
    'sekolah_asal'    => '',
    'nilai_rata_rata' => '',
];

// Jika siswa sudah punya pendaftaran, arahkan ke dashboard_siswa.php
if ($authUser && $authUser['role'] === 'siswa') {
    $checkStmt = $pdo->prepare('SELECT id FROM calon_siswa WHERE user_id = :uid LIMIT 1');
    $checkStmt->execute([':uid' => $authUser['id']]);
    if ($checkStmt->fetch()) {
        set_flash('info', 'Anda sudah terdaftar di PPDB. Berikut status pendaftaran Anda.');
        redirect_to('dashboard_siswa.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $errors[] = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    }

    foreach ($old as $key => $_) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if ($old['nama_lengkap'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!preg_match('/^\d{10}$/', $old['nisn'])) {
        $errors[] = 'NISN harus terdiri dari 10 digit angka.';
    }
    if (!ctype_digit($old['jurusan_id']) || (int) $old['jurusan_id'] <= 0) {
        $errors[] = 'Kompetensi keahlian wajib dipilih.';
    }
    if (!in_array($old['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $errors[] = 'Jenis kelamin tidak valid.';
    }
    if ($old['tempat_lahir'] === '' || $old['tanggal_lahir'] === '') {
        $errors[] = 'Tempat dan tanggal lahir wajib diisi.';
    }
    if (!in_array($old['agama'], $agamaOptions, true)) {
        $errors[] = 'Agama wajib dipilih.';
    }
    if ($old['alamat'] === '') {
        $errors[] = 'Alamat lengkap wajib diisi.';
    }
    if ($old['no_hp'] === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $old['no_hp'])) {
        $errors[] = 'Nomor HP tidak valid (8-20 karakter angka).';
    }
    if ($old['sekolah_asal'] === '') {
        $errors[] = 'Sekolah asal wajib diisi.';
    }
    if (!is_numeric($old['nilai_rata_rata']) || (float) $old['nilai_rata_rata'] < 0 || (float) $old['nilai_rata_rata'] > 100) {
        $errors[] = 'Nilai rata-rata rapor harus berada di antara 0 sampai 100.';
    }

    // Cek duplikasi NISN
    if (empty($errors)) {
        $dupStmt = $pdo->prepare('SELECT id FROM calon_siswa WHERE nisn = :nisn LIMIT 1');
        $dupStmt->execute([':nisn' => $old['nisn']]);
        if ($dupStmt->fetch()) {
            $errors[] = 'NISN tersebut sudah terdaftar pada sistem PPDB.';
        }
    }

    $uploadedPhoto = null;
    if (empty($errors) && isset($_FILES['pas_foto'])) {
        $uploadResult = handle_photo_upload($_FILES['pas_foto'], __DIR__ . '/uploads/foto');
        if (!$uploadResult['ok']) {
            $errors[] = (string) $uploadResult['error'];
        } else {
            $uploadedPhoto = $uploadResult['filename'];
        }
    }

    if (empty($errors)) {
        $noRegistrasi = generate_no_registrasi($pdo);
        $linkedUserId = ($authUser && $authUser['role'] === 'siswa') ? (int) $authUser['id'] : null;

        $insertStmt = $pdo->prepare(
            'INSERT INTO calon_siswa (
                no_registrasi, user_id, jurusan_id, nama_lengkap, nisn, jenis_kelamin,
                tempat_lahir, tanggal_lahir, agama, alamat, no_hp, sekolah_asal,
                nilai_rata_rata, pas_foto, status_verifikasi
            ) VALUES (
                :no_registrasi, :user_id, :jurusan_id, :nama_lengkap, :nisn, :jenis_kelamin,
                :tempat_lahir, :tanggal_lahir, :agama, :alamat, :no_hp, :sekolah_asal,
                :nilai_rata_rata, :pas_foto, "Menunggu"
            )'
        );
        $insertStmt->execute([
            ':no_registrasi'   => $noRegistrasi,
            ':user_id'         => $linkedUserId,
            ':jurusan_id'      => (int) $old['jurusan_id'],
            ':nama_lengkap'    => $old['nama_lengkap'],
            ':nisn'            => $old['nisn'],
            ':jenis_kelamin'   => $old['jenis_kelamin'],
            ':tempat_lahir'    => $old['tempat_lahir'],
            ':tanggal_lahir'   => $old['tanggal_lahir'],
            ':agama'           => $old['agama'],
            ':alamat'          => $old['alamat'],
            ':no_hp'           => $old['no_hp'],
            ':sekolah_asal'    => $old['sekolah_asal'],
            ':nilai_rata_rata' => number_format((float) $old['nilai_rata_rata'], 2, '.', ''),
            ':pas_foto'        => $uploadedPhoto,
        ]);

        set_flash('success', 'Pendaftaran berhasil disimpan dengan nomor registrasi ' . $noRegistrasi . '.');
        if ($authUser) {
            if ($authUser['role'] === 'siswa') {
                redirect_to('dashboard_siswa.php');
            }
            redirect_to('pendaftar.php');
        }
        redirect_to('index.php');
    }
}

$pageTitle = 'Formulir Pendaftaran PPDB';
$activeNav = 'daftar';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container">
        <h1 class="h3 fw-bold mb-1">Formulir Pendaftaran Calon Siswa Baru</h1>
        <p class="text-secondary mb-0">Isi data diri dengan benar sesuai ijazah/rapor SMP/MTs. Kolom bertanda * wajib diisi.</p>
    </div>
</div>

<section class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="ppdb-card p-4 p-md-5">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Periksa kembali isian berikut:</div>
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="daftar.php" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <h2 class="h6 text-uppercase fw-bold text-secondary mb-3">1. Data Pribadi</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <label for="nama_lengkap" class="form-label fw-medium">Nama Lengkap *</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($old['nama_lengkap']) ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label for="nisn" class="form-label fw-medium">NISN (10 Digit) *</label>
                            <input type="text" class="form-control font-mono-code" id="nisn" name="nisn" value="<?= e($old['nisn']) ?>" maxlength="10" pattern="\d{10}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="jenis_kelamin" class="form-label fw-medium">Jenis Kelamin *</label>
                            <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                <option value="Laki-laki" <?= $old['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= $old['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="tempat_lahir" class="form-label fw-medium">Tempat Lahir *</label>
                            <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= e($old['tempat_lahir']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_lahir" class="form-label fw-medium">Tanggal Lahir *</label>
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($old['tanggal_lahir']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="agama" class="form-label fw-medium">Agama *</label>
                            <select class="form-select" id="agama" name="agama" required>
                                <?php foreach ($agamaOptions as $agm): ?>
                                    <option value="<?= e($agm) ?>" <?= $old['agama'] === $agm ? 'selected' : '' ?>><?= e($agm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label for="no_hp" class="form-label fw-medium">Nomor HP / WhatsApp *</label>
                            <input type="text" class="form-control font-mono-code" id="no_hp" name="no_hp" value="<?= e($old['no_hp']) ?>" placeholder="0812xxxxxxxx" required>
                        </div>
                        <div class="col-12">
                            <label for="alamat" class="form-label fw-medium">Alamat Lengkap *</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" required><?= e($old['alamat']) ?></textarea>
                        </div>
                    </div>

                    <h2 class="h6 text-uppercase fw-bold text-secondary mb-3 pt-3 border-top">2. Data Akademik &amp; Pilihan Jurusan</h2>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="sekolah_asal" class="form-label fw-medium">Sekolah Asal (SMP/MTs) *</label>
                            <input type="text" class="form-control" id="sekolah_asal" name="sekolah_asal" value="<?= e($old['sekolah_asal']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="nilai_rata_rata" class="form-label fw-medium">Nilai Rata-rata Rapor (0-100) *</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control font-mono-code" id="nilai_rata_rata" name="nilai_rata_rata" value="<?= e($old['nilai_rata_rata']) ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label for="jurusan_id" class="form-label fw-medium">Kompetensi Keahlian Pilihan *</label>
                            <select class="form-select" id="jurusan_id" name="jurusan_id" required>
                                <option value="">-- Pilih Jurusan --</option>
                                <?php foreach ($jurusanList as $j): ?>
                                    <option value="<?= (int) $j['id'] ?>" <?= (string) $j['id'] === $old['jurusan_id'] ? 'selected' : '' ?>>
                                        <?= e($j['kode_jurusan']) ?> &mdash; <?= e($j['nama_jurusan']) ?> (Kuota <?= (int) $j['kuota'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="pas_foto" class="form-label fw-medium">Pas Foto 3&times;4 (Opsional)</label>
                            <input type="file" class="form-control" id="pas_foto" name="pas_foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            <div class="form-text">Format JPG/PNG, ukuran maks. 2 MB.</div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= e($authUser ? dashboard_url_for_role($authUser['role']) : 'index.php') ?>" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Kirim Pendaftaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
