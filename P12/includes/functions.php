<?php
declare(strict_types=1);

/**
 * Helper umum, CSRF, flash message, sanitasi output, validasi PPDB,
 * dan pipeline upload Pas Foto 3x4 aman (Pertemuan 12).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const UPLOAD_FOTO_DIR       = __DIR__ . '/../uploads/foto';
const UPLOAD_FOTO_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

/**
 * Escape string untuk output HTML yang aman terhadap XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Ambil atau buat CSRF token per sesi.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Render input hidden CSRF untuk form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi CSRF token secara constant-time.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Simpan flash message ke sesi.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus flash message dari sesi.
 */
function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Redirect ke URL lokal dan hentikan eksekusi.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Generate nomor registrasi unik berformat PPDB-YYYY-XXXX.
 */
function generate_no_registrasi(PDO $pdo): string
{
    $tahun  = date('Y');
    $prefix = 'PPDB-' . $tahun . '-';

    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(no_registrasi, '-', -1) AS UNSIGNED)) AS max_urut
         FROM calon_siswa
         WHERE no_registrasi LIKE :prefix"
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $maxUrut = (int) $stmt->fetchColumn();

    return sprintf('%s%04d', $prefix, $maxUrut + 1);
}

/**
 * Daftar opsi agama resmi.
 */
function get_agama_options(): array
{
    return ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
}

/**
 * Ambil daftar jurusan dari database.
 */
function get_jurusan_list(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, kode_jurusan, nama_jurusan, kuota, deskripsi FROM jurusan ORDER BY id ASC');
    return $stmt->fetchAll();
}

/**
 * Ambil daftar user panitia/verifikator (admin, pegawai, pengurus).
 */
function get_verifikator_list(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT id, nama_lengkap, role
         FROM users
         WHERE role IN ('admin', 'pegawai', 'pengurus') AND status_aktif = 1
         ORDER BY id ASC"
    );
    return $stmt->fetchAll();
}

/**
 * Format tanggal YYYY-MM-DD menjadi format Indonesia (mis. 12 April 2010).
 */
function format_tanggal_id(?string $date): string
{
    if (empty($date)) {
        return '-';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return e($date);
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    $hari  = date('j', $timestamp);
    $bln   = $bulan[(int) date('n', $timestamp)] ?? '';
    $tahun = date('Y', $timestamp);

    return "{$hari} {$bln} {$tahun}";
}

/**
 * Class badge untuk status verifikasi.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Diterima' => 'status-pill status-pill--success',
        'Ditolak'  => 'status-pill status-pill--danger',
        default    => 'status-pill status-pill--warning',
    };
}

/**
 * Ikon Bootstrap Icons untuk status verifikasi.
 */
function status_icon(string $status): string
{
    return match ($status) {
        'Diterima' => 'bi-check-circle-fill',
        'Ditolak'  => 'bi-x-circle-fill',
        default    => 'bi-clock-fill',
    };
}

/**
 * Validasi input biodata calon siswa (digunakan oleh daftar.php dan edit.php).
 *
 * @return array{data: array<string, mixed>, errors: array<string, string>}
 */
function validate_calon_siswa(array $input, PDO $pdo, ?int $excludeId = null): array
{
    $data = [
        'nama_lengkap'    => trim((string) ($input['nama_lengkap'] ?? '')),
        'nisn'            => trim((string) ($input['nisn'] ?? '')),
        'jenis_kelamin'   => trim((string) ($input['jenis_kelamin'] ?? '')),
        'tempat_lahir'    => trim((string) ($input['tempat_lahir'] ?? '')),
        'tanggal_lahir'   => trim((string) ($input['tanggal_lahir'] ?? '')),
        'agama'           => trim((string) ($input['agama'] ?? '')),
        'alamat'          => trim((string) ($input['alamat'] ?? '')),
        'no_hp'           => trim((string) ($input['no_hp'] ?? '')),
        'sekolah_asal'    => trim((string) ($input['sekolah_asal'] ?? '')),
        'nilai_rata_rata' => trim((string) ($input['nilai_rata_rata'] ?? '')),
        'jurusan_id'      => (int) ($input['jurusan_id'] ?? 0),
    ];

    $errors = [];

    if ($data['nama_lengkap'] === '' || mb_strlen($data['nama_lengkap']) < 3 || mb_strlen($data['nama_lengkap']) > 100) {
        $errors['nama_lengkap'] = 'Nama lengkap wajib diisi (3 sampai 100 karakter).';
    }

    if (!preg_match('/^\d{10}$/', $data['nisn'])) {
        $errors['nisn'] = 'NISN harus terdiri dari tepat 10 digit angka.';
    } else {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM calon_siswa WHERE nisn = :nisn AND id <> :id LIMIT 1');
            $stmt->execute([':nisn' => $data['nisn'], ':id' => $excludeId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM calon_siswa WHERE nisn = :nisn LIMIT 1');
            $stmt->execute([':nisn' => $data['nisn']]);
        }

        if ($stmt->fetch()) {
            $errors['nisn'] = 'NISN sudah terdaftar pada pendaftar lain.';
        }
    }

    if (!in_array($data['jenis_kelamin'], ['Laki-laki', 'Perempuan'], true)) {
        $errors['jenis_kelamin'] = 'Pilih jenis kelamin yang valid.';
    }

    if ($data['tempat_lahir'] === '' || mb_strlen($data['tempat_lahir']) > 60) {
        $errors['tempat_lahir'] = 'Tempat lahir wajib diisi (maksimal 60 karakter).';
    }

    $dt = DateTime::createFromFormat('Y-m-d', $data['tanggal_lahir']);
    if (!$dt || $dt->format('Y-m-d') !== $data['tanggal_lahir']) {
        $errors['tanggal_lahir'] = 'Tanggal lahir harus menggunakan format tanggal yang valid.';
    } else {
        $tahunLahir = (int) $dt->format('Y');
        $tahunKini  = (int) date('Y');
        if ($tahunLahir < 1995 || $tahunLahir > ($tahunKini - 10)) {
            $errors['tanggal_lahir'] = 'Rentang tahun lahir tidak sesuai untuk pendaftar SMK.';
        }
    }

    if (!in_array($data['agama'], get_agama_options(), true)) {
        $errors['agama'] = 'Pilih agama dari daftar yang tersedia.';
    }

    if ($data['alamat'] === '' || mb_strlen($data['alamat']) < 10) {
        $errors['alamat'] = 'Alamat lengkap wajib diisi minimal 10 karakter.';
    }

    if (!preg_match('/^[0-9+\-\s]{10,16}$/', $data['no_hp'])) {
        $errors['no_hp'] = 'Nomor HP/WhatsApp wajib diisi (10 sampai 16 karakter angka).';
    }

    if ($data['sekolah_asal'] === '' || mb_strlen($data['sekolah_asal']) < 3 || mb_strlen($data['sekolah_asal']) > 100) {
        $errors['sekolah_asal'] = 'Nama sekolah asal wajib diisi (3 sampai 100 karakter).';
    }

    if ($data['nilai_rata_rata'] === '' || !is_numeric($data['nilai_rata_rata'])) {
        $errors['nilai_rata_rata'] = 'Nilai rata-rata rapor wajib berupa angka.';
    } else {
        $nilai = (float) $data['nilai_rata_rata'];
        if ($nilai < 0 || $nilai > 100) {
            $errors['nilai_rata_rata'] = 'Nilai rata-rata rapor harus berada pada rentang 0 sampai 100.';
        } else {
            $data['nilai_rata_rata'] = number_format($nilai, 2, '.', '');
        }
    }

    if ($data['jurusan_id'] <= 0) {
        $errors['jurusan_id'] = 'Pilih kompetensi keahlian (jurusan) tujuan.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM jurusan WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $data['jurusan_id']]);
        if (!$stmt->fetch()) {
            $errors['jurusan_id'] = 'Jurusan yang dipilih tidak ditemukan.';
        }
    }

    return [
        'data'   => $data,
        'errors' => $errors,
    ];
}

/**
 * Validasi dan simpan file Pas Foto 3x4 dari $_FILES.
 *
 * Pipeline keamanan:
 * 1. Cek kode error upload (UPLOAD_ERR_OK)
 * 2. Cek ukuran file <= 2 MB
 * 3. Cek is_uploaded_file()
 * 4. Validasi MIME asli via finfo_file() (hanya image/jpeg dan image/png)
 * 5. Validasi header gambar via getimagesize() (IMAGETYPE_JPEG / IMAGETYPE_PNG)
 * 6. Buat nama file unik berbasis timestamp + bin2hex(random_bytes(8))
 * 7. Pindahkan ke uploads/foto/ dengan move_uploaded_file()
 *
 * @return array{ok: bool, filename: ?string, error: ?string}
 */
function upload_pas_foto(?array $file, bool $required = false): array
{
    if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'filename' => null, 'error' => 'Pas foto 3x4 wajib diunggah (JPG/PNG, maksimal 2 MB).'];
        }
        return ['ok' => true, 'filename' => null, 'error' => null];
    }

    $errorCode = (int) $file['error'];
    if ($errorCode !== UPLOAD_ERR_OK) {
        $message = match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran pas foto melebihi batas maksimal server (2 MB).',
            UPLOAD_ERR_PARTIAL                        => 'Proses unggah pas foto terputus. Silakan coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR                     => 'Folder sementara server tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE                     => 'Server gagal menulis file pas foto ke disk.',
            default                                   => 'Terjadi kesalahan saat mengunggah pas foto.',
        };
        return ['ok' => false, 'filename' => null, 'error' => $message];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_FOTO_MAX_BYTES) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran pas foto harus lebih dari 0 KB dan maksimal 2 MB.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Sumber file upload tidak valid.'];
    }

    // Validasi MIME asli dengan finfo_file()
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format file tidak valid. Hanya gambar JPG atau PNG yang diizinkan.'];
    }

    // Validasi integritas gambar dengan getimagesize()
    $imageInfo = @getimagesize($tmpPath);
    if ($imageInfo === false || !in_array($imageInfo[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'File tidak dikenali sebagai gambar JPG atau PNG yang valid.'];
    }

    if (!is_dir(UPLOAD_FOTO_DIR) && !mkdir(UPLOAD_FOTO_DIR, 0755, true) && !is_dir(UPLOAD_FOTO_DIR)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Direktori penyimpanan foto tidak dapat dibuat.'];
    }

    $ext      = $allowedMimes[$mime];
    $filename = sprintf('foto_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(8)), $ext);
    $destPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan pas foto ke folder uploads/foto/.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

/**
 * Hapus file fisik pas foto dari uploads/foto/ secara aman (anti path traversal).
 */
function delete_pas_foto(?string $filename): void
{
    if ($filename === null || trim($filename) === '') {
        return;
    }

    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return;
    }

    $fullPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/**
 * Kembalikan URL relatif pas foto jika file fisik ada di uploads/foto/.
 */
function pas_foto_url(?string $filename): ?string
{
    if ($filename === null || trim($filename) === '') {
        return null;
    }

    $safeName = basename($filename);
    $fullPath = UPLOAD_FOTO_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!is_file($fullPath)) {
        return null;
    }

    return 'uploads/foto/' . rawurlencode($safeName);
}
