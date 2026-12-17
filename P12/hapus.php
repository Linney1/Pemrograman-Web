<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('warning', 'Penghapusan data hanya diperbolehkan melalui metode POST.');
    redirect('pendaftar.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.');
    redirect('pendaftar.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'ID pendaftar tidak valid.');
    redirect('pendaftar.php');
}

$pdo = get_pdo();

$stmtCheck = $pdo->prepare('SELECT id, no_registrasi, nama_lengkap, pas_foto FROM calon_siswa WHERE id = :id LIMIT 1');
$stmtCheck->execute([':id' => $id]);
$pendaftar = $stmtCheck->fetch();

if (!$pendaftar) {
    set_flash('warning', 'Data pendaftar tidak ditemukan atau sudah dihapus.');
    redirect('pendaftar.php');
}

$stmtDelete = $pdo->prepare('DELETE FROM calon_siswa WHERE id = :id');
$stmtDelete->execute([':id' => $id]);

// Hapus file fisik pas foto jika ada
delete_pas_foto($pendaftar['pas_foto'] ?? null);

set_flash(
    'success',
    sprintf('Data pendaftar %s (%s) beserta pas fotonya berhasil dihapus.', $pendaftar['nama_lengkap'], $pendaftar['no_registrasi'])
);

redirect('pendaftar.php');
