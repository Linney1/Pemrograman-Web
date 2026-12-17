<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['daftar'])) {
    header('Location: form-daftar.php');
    exit;
}

$nama = trim((string) ($_POST['nama'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$jenisKelamin = trim((string) ($_POST['jenis_kelamin'] ?? ''));
$agama = trim((string) ($_POST['agama'] ?? ''));
$sekolahAsal = trim((string) ($_POST['sekolah_asal'] ?? ''));

$allowedGender = ['Laki-laki', 'Perempuan'];
$allowedAgama = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];

if (
    $nama === '' ||
    $alamat === '' ||
    $sekolahAsal === '' ||
    !in_array($jenisKelamin, $allowedGender, true) ||
    !in_array($agama, $allowedAgama, true)
) {
    header('Location: index.php?status=gagal');
    exit;
}

$sql = 'INSERT INTO calon_siswa (nama, alamat, jenis_kelamin, agama, sekolah_asal) VALUES (?, ?, ?, ?, ?)';
$stmt = mysqli_prepare($db, $sql);

if (!$stmt) {
    header('Location: index.php?status=gagal');
    exit;
}

mysqli_stmt_bind_param($stmt, 'sssss', $nama, $alamat, $jenisKelamin, $agama, $sekolahAsal);
$executed = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

if ($executed) {
    header('Location: index.php?status=sukses');
} else {
    header('Location: index.php?status=gagal');
}
exit;
