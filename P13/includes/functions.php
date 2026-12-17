<?php
declare(strict_types=1);

/**
 * Helper umum untuk aplikasi PPDB Online SMK Nusantara.
 */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    start_secure_session();
    if (!is_string($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    start_secure_session();
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function dashboard_url_for_role(string $role, string $prefix = ''): string
{
    switch ($role) {
        case 'admin':
            return $prefix . 'dashboard_admin.php';
        case 'pegawai':
            return $prefix . 'dashboard_pegawai.php';
        case 'pengurus':
            return $prefix . 'dashboard_pengurus.php';
        case 'siswa':
            return $prefix . 'dashboard_siswa.php';
        default:
            return $prefix . 'index.php';
    }
}

function role_label(string $role): string
{
    $labels = [
        'admin'    => 'Admin',
        'pegawai'  => 'Pegawai',
        'pengurus' => 'Pengurus',
        'siswa'    => 'Siswa',
    ];
    return $labels[$role] ?? ucfirst($role);
}

function role_badge_class(string $role): string
{
    $classes = [
        'admin'    => 'badge-role-admin',
        'pegawai'  => 'badge-role-pegawai',
        'pengurus' => 'badge-role-pengurus',
        'siswa'    => 'badge-role-siswa',
    ];
    return $classes[$role] ?? 'badge-role-siswa';
}

function status_badge_class(string $status): string
{
    switch ($status) {
        case 'Diterima':
            return 'badge-status-diterima';
        case 'Ditolak':
            return 'badge-status-ditolak';
        default:
            return 'badge-status-menunggu';
    }
}

function status_icon_class(string $status): string
{
    switch ($status) {
        case 'Diterima':
            return 'bi-check-circle-fill';
        case 'Ditolak':
            return 'bi-x-circle-fill';
        default:
            return 'bi-clock-fill';
    }
}

function format_tanggal_indo(?string $dateStr): string
{
    if (empty($dateStr)) {
        return '-';
    }
    $timestamp = strtotime($dateStr);
    if ($timestamp === false) {
        return $dateStr;
    }
    $bulan = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
    $hari = (int) date('j', $timestamp);
    $bln  = (int) date('n', $timestamp);
    $thn  = date('Y', $timestamp);
    return sprintf('%d %s %s', $hari, $bulan[$bln] ?? '', $thn);
}

function generate_no_registrasi(PDO $pdo): string
{
    $year = date('Y');
    $prefix = 'PPDB-' . $year . '-';
    $stmt = $pdo->prepare(
        'SELECT no_registrasi FROM calon_siswa WHERE no_registrasi LIKE :prefix ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $nextNum = 1;
    if (is_string($last) && preg_match('/(\d+)$/', $last, $matches)) {
        $nextNum = ((int) $matches[1]) + 1;
    }

    return sprintf('%s%04d', $prefix, $nextNum);
}

/**
 * Validasi dan simpan upload pas foto siswa (JPG/PNG, maks 2 MB).
 *
 * @return array{ok: bool, filename: ?string, error: ?string}
 */
function handle_photo_upload(array $file, string $uploadDir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengunggah file pas foto.'];
    }

    $maxBytes = 2 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran pas foto maksimal 2 MB.'];
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'filename' => null, 'error' => 'File unggahan tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpName);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format pas foto harus JPG atau PNG.'];
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Direktori penyimpanan pas foto tidak tersedia.'];
    }

    $filename = 'foto_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
    $destination = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file pas foto ke server.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

function redirect_to(string $url): void
{
    header('Location: ' . $url);
    exit;
}
