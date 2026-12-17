<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['admin', 'pegawai']);
$pdo  = get_pdo();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('danger', 'ID pendaftar tidak valid.');
    redirect_to('pendaftar.php');
}

$stmt = $pdo->prepare('SELECT * FROM calon_siswa WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$record = $stmt->fetch();

if (!$record) {
    set_flash('danger', 'Data pendaftar tidak ditemukan.');
    redirect_to('pendaftar.php');
}

$jurusanList = $pdo->query('SELECT id, kode_jurusan, nama_jurusan FROM jurusan ORDER BY id ASC')->fetchAll();
$agamaOptions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
$statusOptions = ['Menunggu', 'Diterima', 'Ditolak'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
        $errors[] = 'Token keamanan tidak valid. Muat ulang halaman.';
    }

    $fields = [
        'nama_lengkap'       => trim((string) ($_POST['nama_lengkap'] ?? '')),
        'nisn'               => trim((string) ($_POST['nisn'] ?? '')),
        'jurusan_id'         => (int) ($_POST['jurusan_id'] ?? 0),
        'jenis_kelamin'      => trim((string) ($_POST['jenis_kelamin'] ?? '')),
        'tempat_lahir'       => trim((string) ($_POST['tempat_lahir'] ?? '')),
        'tanggal_lahir'      => trim((string) ($_POST['tanggal_lahir'] ?? '')),
        'agama'              => trim((string) ($_POST['agama'] ?? '')),
        'alamat'             => trim((string) ($_POST['alamat'] ?? '')),
        'no_hp'              => trim((string) ($_POST['no_hp'] ?? '')),
        'sekolah_asal'       => trim((string) ($_POST['sekolah_asal'] ?? '')),
        'nilai_rata_rata'    => trim((string) ($_POST['nilai_rata_rata'] ?? '')),
        'status_verifikasi'  => trim((string) ($_POST['status_verifikasi'] ?? 'Menunggu')),
        'catatan_verifikasi' => trim((string) ($_POST['catatan_verifikasi'] ?? '')),
    ];

    if ($fields['nama_lengkap'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!preg_match('/^\d{10}$/', $fields['nisn'])) {
        $errors[] = 'NISN harus 10 digit angka.';
    }
    if ($fields['jurusan_id'] <= 0) {
        $errors[] = 'Jurusan wajib dipilih.';
    }
    if (!in_array($fields['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $errors[] = 'Jenis kelamin tidak valid.';
    }
    if (!in_array($fields['status_verifikasi'], $statusOptions, true)) {
        $errors[] = 'Status verifikasi tidak valid.';
    }
    if (!is_numeric($fields['nilai_rata_rata']) || (float) $fields['nilai_rata_rata'] < 0 || (float) $fields['nilai_rata_rata'] > 100) {
        $errors[] = 'Nilai rata-rata harus di antara 0 sampai 100.';
    }

    if (empty($errors)) {
        $dupStmt = $pdo->prepare('SELECT id FROM calon_siswa WHERE nisn = :nisn AND id <> :id LIMIT 1');
        $dupStmt->execute([':nisn' => $fields['nisn'], ':id' => $id]);
        if ($dupStmt->fetch()) {
            $errors[] = 'NISN sudah digunakan oleh pendaftar lain.';
        }
    }

    $newPhoto = $record['pas_foto'];
    if (empty($errors) && isset($_FILES['pas_foto']) && ($_FILES['pas_foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $upload = handle_photo_upload($_FILES['pas_foto'], __DIR__ . '/uploads/foto');
        if (!$upload['ok']) {
            $errors[] = (string) $upload['error'];
        } else {
            if (!empty($record['pas_foto'])) {
                $oldFile = __DIR__ . '/uploads/foto/' . basename((string) $record['pas_foto']);
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $newPhoto = $upload['filename'];
        }
    }

    if (empty($errors)) {
        $verifiedBy = $fields['status_verifikasi'] === 'Menunggu' ? null : (int) $user['id'];
        $updateStmt = $pdo->prepare(
            'UPDATE calon_siswa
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
             WHERE id = :id'
        );
        $updateStmt->execute([
            ':jurusan_id'         => $fields['jurusan_id'],
            ':nama_lengkap'       => $fields['nama_lengkap'],
            ':nisn'               => $fields['nisn'],
            ':jenis_kelamin'      => $fields['jenis_kelamin'],
            ':tempat_lahir'       => $fields['tempat_lahir'],
            ':tanggal_lahir'      => $fields['tanggal_lahir'],
            ':agama'              => $fields['agama'],
            ':alamat'             => $fields['alamat'],
            ':no_hp'              => $fields['no_hp'],
            ':sekolah_asal'       => $fields['sekolah_asal'],
            ':nilai_rata_rata'    => number_format((float) $fields['nilai_rata_rata'], 2, '.', ''),
            ':pas_foto'           => $newPhoto,
            ':status_verifikasi'  => $fields['status_verifikasi'],
            ':catatan_verifikasi' => $fields['catatan_verifikasi'] !== '' ? $fields['catatan_verifikasi'] : null,
            ':verified_by'        => $verifiedBy,
            ':id'                 => $id,
        ]);

        set_flash('success', 'Data pendaftar ' . $record['no_registrasi'] . ' berhasil diperbarui.');
        redirect_to('pendaftar.php');
    }

    $record = array_merge($record, $fields);
}

$pageTitle = 'Edit & Verifikasi Pendaftar';
$activeNav = 'pendaftar';
include __DIR__ . '/includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <span class="font-mono-code text-secondary"><?= e($record['no_registrasi']) ?></span>
            <h1 class="h3 fw-bold mb-1">Edit &amp; Verifikasi Pendaftar</h1>
        </div>
        <a href="pendaftar.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Daftar
        </a>
    </div>
</div>

<section class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="ppdb-card p-4 p-md-5">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3 small">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="edit.php?id=<?= (int) $record['id'] ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="p-3 rounded mb-4" style="background-color: var(--bg-subtle); border: 1px solid var(--border-default);">
                        <h2 class="h6 fw-bold mb-3">Panel Keputusan Verifikasi</h2>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="status_verifikasi" class="form-label fw-medium">Status Verifikasi</label>
                                <select class="form-select" id="status_verifikasi" name="status_verifikasi">
                                    <?php foreach ($statusOptions as $st): ?>
                                        <option value="<?= e($st) ?>" <?= $record['status_verifikasi'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label for="catatan_verifikasi" class="form-label fw-medium">Catatan Verifikasi Panitia</label>
                                <input type="text" class="form-control" id="catatan_verifikasi" name="catatan_verifikasi" value="<?= e((string) ($record['catatan_verifikasi'] ?? '')) ?>" placeholder="Contoh: Berkas lengkap, memenuhi kuota jurusan.">
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <label for="nama_lengkap" class="form-label fw-medium">Nama Lengkap</label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($record['nama_lengkap']) ?>" required>
                        </div>
                        <div class="col-md-5">
                            <label for="nisn" class="form-label fw-medium">NISN</label>
                            <input type="text" class="form-control font-mono-code" id="nisn" name="nisn" value="<?= e($record['nisn']) ?>" maxlength="10" required>
                        </div>
                        <div class="col-md-4">
                            <label for="jenis_kelamin" class="form-label fw-medium">Jenis Kelamin</label>
                            <select class="form-select" id="jenis_kelamin" name="jenis_kelamin">
                                <option value="Laki-laki" <?= $record['jenis_kelamin'] === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= $record['jenis_kelamin'] === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="tempat_lahir" class="form-label fw-medium">Tempat Lahir</label>
                            <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" value="<?= e($record['tempat_lahir']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="tanggal_lahir" class="form-label fw-medium">Tanggal Lahir</label>
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" value="<?= e($record['tanggal_lahir']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="agama" class="form-label fw-medium">Agama</label>
                            <select class="form-select" id="agama" name="agama">
                                <?php foreach ($agamaOptions as $agm): ?>
                                    <option value="<?= e($agm) ?>" <?= $record['agama'] === $agm ? 'selected' : '' ?>><?= e($agm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="no_hp" class="form-label fw-medium">Nomor HP</label>
                            <input type="text" class="form-control font-mono-code" id="no_hp" name="no_hp" value="<?= e($record['no_hp']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="nilai_rata_rata" class="form-label fw-medium">Nilai Rata-rata</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control font-mono-code" id="nilai_rata_rata" name="nilai_rata_rata" value="<?= e((string) $record['nilai_rata_rata']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="sekolah_asal" class="form-label fw-medium">Sekolah Asal</label>
                            <input type="text" class="form-control" id="sekolah_asal" name="sekolah_asal" value="<?= e($record['sekolah_asal']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="jurusan_id" class="form-label fw-medium">Kompetensi Keahlian</label>
                            <select class="form-select" id="jurusan_id" name="jurusan_id">
                                <?php foreach ($jurusanList as $j): ?>
                                    <option value="<?= (int) $j['id'] ?>" <?= (int) $record['jurusan_id'] === (int) $j['id'] ? 'selected' : '' ?>>
                                        <?= e($j['kode_jurusan']) ?> &mdash; <?= e($j['nama_jurusan']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="alamat" class="form-label fw-medium">Alamat Lengkap</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" required><?= e($record['alamat']) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="pas_foto" class="form-label fw-medium">Ganti Pas Foto (Opsional)</label>
                            <input type="file" class="form-control" id="pas_foto" name="pas_foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            <div class="form-text">Kosongkan jika tidak ingin mengganti pas foto.</div>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <?php if (!empty($record['pas_foto']) && is_file(__DIR__ . '/uploads/foto/' . $record['pas_foto'])): ?>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= e('uploads/foto/' . $record['pas_foto']) ?>" alt="Pas foto saat ini" class="pas-foto-thumb">
                                    <span class="small text-secondary">Pas foto tersimpan: <code class="font-mono-code"><?= e($record['pas_foto']) ?></code></span>
                                </div>
                            <?php else: ?>
                                <span class="small text-secondary">Belum ada pas foto yang diunggah.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="pendaftar.php" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="bi bi-save me-1" aria-hidden="true"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
