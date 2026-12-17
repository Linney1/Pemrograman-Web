<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

$user = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('warning', 'Metode penghapusan harus menggunakan permintaan POST.');
    redirect_to('pendaftar.php');
}

if (!verify_csrf(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
    set_flash('danger', 'Token keamanan CSRF tidak valid.');
    redirect_to('pendaftar.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('danger', 'ID pendaftar tidak valid.');
    redirect_to('pendaftar.php');
}

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT no_registrasi, pas_foto FROM calon_siswa WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();

if (!$row) {
    set_flash('danger', 'Data pendaftar tidak ditemukan.');
    redirect_to('pendaftar.php');
}

$delStmt = $pdo->prepare('DELETE FROM calon_siswa WHERE id = :id');
$delStmt->execute([':id' => $id]);

if (!empty($row['pas_foto'])) {
    $filePath = __DIR__ . '/uploads/foto/' . basename((string) $row['pas_foto']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

set_flash('success', 'Data pendaftar ' . $row['no_registrasi'] . ' berhasil dihapus.');
redirect_to('pendaftar.php');
