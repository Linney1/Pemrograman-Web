<?php

declare(strict_types=1);

$dbHost = '127.0.0.1';
$dbUser = 'root';
$dbPass = '';
$dbName = 'pendaftaran_siswa';

mysqli_report(MYSQLI_REPORT_OFF);

$db = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);

if (!$db) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Kesalahan Koneksi Database</title></head><body>';
    echo '<h1>Koneksi database gagal</h1>';
    echo '<p>Pastikan layanan MySQL aktif dan database <code>pendaftaran_siswa</code> sudah diimpor dari <code>database.sql</code>.</p>';
    echo '</body></html>';
    exit;
}

if (!mysqli_set_charset($db, 'utf8mb4')) {
    http_response_code(500);
    echo 'Gagal mengatur karakter koneksi database ke utf8mb4.';
    exit;
}
