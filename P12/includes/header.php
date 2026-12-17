<?php
declare(strict_types=1);

/**
 * Header & Navigasi bersama untuk PPDB Online SMK Nusantara (Pertemuan 12).
 *
 * Variabel opsional sebelum include:
 * - string $pageTitle
 * - string $activeNav ('beranda' | 'daftar' | 'pendaftar')
 */

$pageTitle = $pageTitle ?? 'PPDB Online SMK Nusantara';
$activeNav = $activeNav ?? '';
$flash     = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — PPDB SMK Nusantara</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="assets/css/ppdb.css" rel="stylesheet">
</head>
<body>
  <nav class="navbar navbar-expand-lg ppdb-navbar sticky-top" aria-label="Navigasi utama">
    <div class="container">
      <a class="ppdb-brand" href="index.php">
        <span class="ppdb-brand__mark" aria-hidden="true">
          <i class="bi bi-mortarboard-fill"></i>
        </span>
        <span>
          <span class="ppdb-brand__title">SMK Nusantara</span>
          <span class="ppdb-brand__subtitle">PPDB Online &middot; Pas Foto 3&times;4</span>
        </span>
      </a>

      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#ppdbNavbar" aria-controls="ppdbNavbar" aria-expanded="false" aria-label="Buka menu navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="ppdbNavbar">
        <ul class="navbar-nav ms-auto align-items-lg-center gap-1 mt-3 mt-lg-0">
          <li class="nav-item">
            <a class="nav-link <?= $activeNav === 'beranda' ? 'active' : '' ?>" href="index.php" <?= $activeNav === 'beranda' ? 'aria-current="page"' : '' ?>>
              <i class="bi bi-house-door me-1" aria-hidden="true"></i>Beranda
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $activeNav === 'pendaftar' ? 'active' : '' ?>" href="pendaftar.php" <?= $activeNav === 'pendaftar' ? 'aria-current="page"' : '' ?>>
              <i class="bi bi-people me-1" aria-hidden="true"></i>Data Pendaftar
            </a>
          </li>
          <li class="nav-item ms-lg-2">
            <a class="btn btn-brand btn-sm px-3 py-2 <?= $activeNav === 'daftar' ? 'active' : '' ?>" href="daftar.php">
              <i class="bi bi-person-plus-fill me-1" aria-hidden="true"></i>Daftar Sekarang
            </a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="py-4">
    <div class="container">
      <?php if ($flash !== null): ?>
        <?php
          $alertClass = match ($flash['type']) {
              'success' => 'alert-success',
              'danger'  => 'alert-danger',
              'warning' => 'alert-warning',
              default   => 'alert-info',
          };
          $alertIcon = match ($flash['type']) {
              'success' => 'bi-check-circle-fill',
              'danger'  => 'bi-exclamation-triangle-fill',
              'warning' => 'bi-exclamation-circle-fill',
              default   => 'bi-info-circle-fill',
          };
        ?>
        <div class="alert <?= $alertClass ?> alert-dismissible fade show d-flex align-items-start gap-2 mb-4" role="alert">
          <i class="bi <?= $alertIcon ?> mt-1 flex-shrink-0" aria-hidden="true"></i>
          <div><?= e($flash['message']) ?></div>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
        </div>
      <?php endif; ?>
