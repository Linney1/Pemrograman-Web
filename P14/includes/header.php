<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth_guard.php';

$pageTitle = $pageTitle ?? 'PPDB Online SMK Nusantara';
$activeNav = $activeNav ?? '';
$basePath  = $basePath ?? '';
$authUser  = current_user();
$flash     = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &mdash; PPDB SMK Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e($basePath) ?>assets/css/ppdb.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark ppdb-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e($authUser ? dashboard_url_for_role($authUser['role'], $basePath) : $basePath . 'index.php') ?>">
            <i class="bi bi-mortarboard-fill" aria-hidden="true" style="color: var(--brand-accent);"></i>
            <span>PPDB SMK Nusantara</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ppdbMainNav" aria-controls="ppdbMainNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="ppdbMainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                <?php if ($authUser): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>" href="<?= e(dashboard_url_for_role($authUser['role'], $basePath)) ?>">
                            <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i>Dashboard
                        </a>
                    </li>
                    <?php if (in_array($authUser['role'], ['admin', 'pegawai', 'pengurus'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeNav === 'pendaftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>pendaftar.php">
                                <i class="bi bi-people me-1" aria-hidden="true"></i>Data Pendaftar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?= e($basePath) ?>laporan_pendaftar.php?mode=preview" target="_blank" rel="noopener">
                                <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Laporan PDF
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if (in_array($authUser['role'], ['admin', 'pegawai', 'siswa'], true)): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>daftar.php">
                                <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Formulir PPDB
                            </a>
                        </li>
                    <?php endif; ?>
                    <?php if ($authUser['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $activeNav === 'users' ? 'active' : '' ?>" href="<?= e($basePath) ?>admin/users.php">
                                <i class="bi bi-person-gear me-1" aria-hidden="true"></i>Manajemen User
                            </a>
                        </li>
                    <?php endif; ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>" href="<?= e($basePath) ?>index.php">
                            <i class="bi bi-house-door me-1" aria-hidden="true"></i>Beranda
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="<?= e($basePath) ?>daftar.php">
                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Daftar PPDB
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <?php if ($authUser): ?>
                    <div class="ppdb-user-pill d-flex align-items-center gap-2">
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                        <span><?= e($authUser['nama_lengkap']) ?></span>
                        <span class="badge bg-light text-dark text-uppercase" style="font-size: 0.68rem;">
                            <?= e(role_label($authUser['role'])) ?>
                        </span>
                    </div>
                    <a href="<?= e($basePath) ?>logout.php" class="btn btn-sm btn-outline-light">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Logout
                    </a>
                <?php else: ?>
                    <a href="<?= e($basePath) ?>login.php" class="btn btn-sm btn-accent">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Login Portal
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main>
<?php if ($flash): ?>
    <div class="container mt-3">
        <?php
        $alertType = in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true)
            ? $flash['type']
            : 'info';
        ?>
        <div class="alert alert-<?= e($alertType) ?> alert-dismissible fade show mb-0" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
        </div>
    </div>
<?php endif; ?>
