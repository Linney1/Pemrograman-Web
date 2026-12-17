<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    header('Location: list-siswa.php?status=gagal');
    exit;
}

$sql = 'DELETE FROM calon_siswa WHERE id = ?';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: list-siswa.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'i', $id);
$executed = mysqli_stmt_execute($stmt);
$affectedRows = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($executed && $affectedRows > 0) {
    header('Location: list-siswa.php?status=sukses');
} else {
    header('Location: list-siswa.php?status=gagal');
}
exit;
