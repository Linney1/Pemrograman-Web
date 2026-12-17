<?php
declare(strict_types=1);

/**
 * Konfigurasi koneksi database PDO untuk PPDB Online SMK Nusantara (Pertemuan 11).
 */

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'ppdb_smk';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
            . '<title>Kesalahan Koneksi Database</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#F8FAFC;color:#0F172A;padding:2rem;}'
            . '.box{max-width:600px;margin:2rem auto;background:#FFF;border:1px solid #E2E8F0;border-radius:10px;padding:1.5rem;}'
            . 'h1{font-size:1.25rem;color:#B91C1C;margin-top:0;}code{background:#F1F5F9;padding:0.15rem 0.4rem;border-radius:4px;}</style>'
            . '</head><body><div class="box">'
            . '<h1>Koneksi Database Gagal</h1>'
            . '<p>Aplikasi tidak dapat terhubung ke database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
            . '<p>Pastikan layanan MySQL aktif dan file <code>schema.sql</code> sudah diimpor. Periksa kredensial pada <code>config/database.php</code>.</p>'
            . '</div></body></html>';
        exit;
    }
}
