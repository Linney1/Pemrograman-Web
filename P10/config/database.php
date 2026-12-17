<?php

declare(strict_types=1);

$dbConfig = [
    'host' => getenv('PPDB_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('PPDB_DB_PORT') ?: '3306',
    'dbname' => getenv('PPDB_DB_NAME') ?: 'ppdb_smk',
    'username' => getenv('PPDB_DB_USER') ?: 'root',
    'password' => getenv('PPDB_DB_PASS') !== false ? (string) getenv('PPDB_DB_PASS') : '',
    'charset' => 'utf8mb4',
];

function getPdoConnection(array $config): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['dbname'],
        $config['charset']
    );

    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

$isDirectAccess = isset($_SERVER['SCRIPT_FILENAME'])
    && realpath(__FILE__) === realpath((string) $_SERVER['SCRIPT_FILENAME']);

try {
    $pdo = getPdoConnection($dbConfig);
} catch (PDOException $exception) {
    if (!$isDirectAccess) {
        throw $exception;
    }

    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "[GAGAL] Koneksi ke database {$dbConfig['dbname']} gagal: {$exception->getMessage()}" . PHP_EOL);
        exit(1);
    }

    http_response_code(500);
    $errorMessage = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
    $dbName = htmlspecialchars($dbConfig['dbname'], ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><title>Uji Koneksi PPDB SMK</title>";
    echo "<style>body{font-family:Inter,system-ui,sans-serif;background:#F8FAFC;color:#0F172A;padding:2rem;}";
    echo ".card{max-width:640px;margin:0 auto;background:#FFFFFF;border:1px solid #FECACA;border-radius:12px;padding:1.5rem;}";
    echo "h1{margin-top:0;color:#991B1B;font-size:1.25rem;}code{background:#F1F5F9;padding:0.15rem 0.35rem;border-radius:4px;}</style></head><body>";
    echo "<div class=\"card\"><h1>Koneksi Database Gagal</h1>";
    echo "<p>Tidak dapat terhubung ke database <code>{$dbName}</code>.</p>";
    echo "<p><strong>Detail:</strong> {$errorMessage}</p></div></body></html>";
    exit;
}

if ($isDirectAccess) {
    $counts = [];
    foreach (['users', 'jurusan', 'calon_siswa'] as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) AS total FROM {$table}");
        $counts[$table] = (int) ($stmt->fetch()['total'] ?? 0);
    }

    $serverVersion = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

    if (PHP_SAPI === 'cli') {
        echo "[OK] Koneksi PDO ke database {$dbConfig['dbname']} berhasil." . PHP_EOL;
        echo "MySQL/MariaDB Version : {$serverVersion}" . PHP_EOL;
        echo "Tabel users           : {$counts['users']} baris" . PHP_EOL;
        echo "Tabel jurusan         : {$counts['jurusan']} baris" . PHP_EOL;
        echo "Tabel calon_siswa     : {$counts['calon_siswa']} baris" . PHP_EOL;
        exit(0);
    }

    $dbName = htmlspecialchars($dbConfig['dbname'], ENT_QUOTES, 'UTF-8');
    $versionSafe = htmlspecialchars($serverVersion, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html lang=\"id\"><head><meta charset=\"UTF-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1.0\">";
    echo "<title>Uji Koneksi Database — PPDB SMK Nusantara</title>";
    echo "<style>body{font-family:Inter,system-ui,sans-serif;background:#F8FAFC;color:#0F172A;padding:2rem;margin:0;}";
    echo ".card{max-width:640px;margin:0 auto;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:14px;padding:1.75rem;box-shadow:0 1px 3px rgba(15,23,42,0.06);}";
    echo ".badge{display:inline-block;background:#DCFCE7;color:#166534;font-weight:600;font-size:0.8125rem;padding:0.25rem 0.75rem;border-radius:999px;margin-bottom:0.75rem;}";
    echo "h1{margin:0 0 0.5rem;font-size:1.375rem;color:#1E3A5F;}p{color:#475569;margin:0 0 1.25rem;}";
    echo "table{width:100%;border-collapse:collapse;}th,td{text-align:left;padding:0.65rem 0.75rem;border-bottom:1px solid #E2E8F0;}";
    echo "th{font-size:0.75rem;text-transform:uppercase;letter-spacing:0.04em;color:#475569;background:#F1F5F9;}</style></head><body>";
    echo "<div class=\"card\"><span class=\"badge\">Koneksi PDO Aktif</span>";
    echo "<h1>Database <code>{$dbName}</code> Terhubung</h1>";
    echo "<p>Versi server: <strong>{$versionSafe}</strong></p>";
    echo "<table><thead><tr><th>Tabel</th><th>Jumlah Baris</th></tr></thead><tbody>";
    foreach ($counts as $tableName => $totalRows) {
        $tableSafe = htmlspecialchars($tableName, ENT_QUOTES, 'UTF-8');
        echo "<tr><td><code>{$tableSafe}</code></td><td>{$totalRows}</td></tr>";
    }
    echo "</tbody></table></div></body></html>";
    exit;
}
