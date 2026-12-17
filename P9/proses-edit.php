<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    header('Location: list-siswa.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nama = trim((string) ($_POST['nama'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$jenisKelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));
$agama = trim((string) ($_POST['agama'] ?? ''));
$sekolahAsal = trim((string) ($_POST['sekolah_asal'] ?? ''));

$allowedGender = ['Laki-laki', 'Perempuan'];
$allowedAgama = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

if (
    $id === false ||
    $id === null ||
    $id <= 0 ||
    $nama === '' ||
    $alamat === '' ||
    $sekolahAsal === '' ||
    !in_array($jenisKelamin, $allowedGender, true) ||
    !in_array($agama, $allowedAgama, true)
) {
    header('Location: list-siswa.php?status=gagal');
    exit;
}

$sql = 'UPDATE calon_siswa SET nama = ?, alamat = ?, jenis_kelamin = ?, agama = ?, sekolah_asal = ? WHERE id = ?';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: list-siswa.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'sssssi', $nama, $alamat, $jenisKelamin, $agama, $sekolahAsal, $id);
$executed = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($executed) {
    header('Location: list-siswa.php?status=sukses');
} else {
    header('Location: list-siswa.php?status=gagal');
}
exit;
