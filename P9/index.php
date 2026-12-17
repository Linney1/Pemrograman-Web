<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$totalPendaftar = 0;
$countResult = mysqli_query($db, 'SELECT COUNT(*) AS total FROM calon_siswa');
if ($countResult instanceof mysqli_result) {
    $row = mysqli_fetch_assoc($countResult);
    $totalPendaftar = (int) ($row['total'] ?? 0);
    mysqli_free_result($countResult);
}

$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Siswa Baru — SMK Nusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg site-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <span class="brand-mark" aria-hidden="true"><i class="bi bi-mortarboard-fill"></i></span>
                <span>SMK Nusantara</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto gap-1">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="form-daftar.php">Daftar Baru</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="list-siswa.php">Pendaftar</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="py-5">
        <div class="container">
            <?php if ($status === 'sukses'): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <div>Pendaftaran siswa baru berhasil disimpan ke database.</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
                </div>
            <?php elseif ($status === 'gagal'): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>Pendaftaran gagal diproses. Pastikan semua kolom diisi dengan benar lalu coba lagi.</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
                </div>
            <?php endif; ?>

            <section class="surface-card p-4 p-lg-5 mb-4">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="eyebrow-label mb-3">
                            <i class="bi bi-journal-bookmark" aria-hidden="true"></i>
                            PPDB v1 &middot; PHP &amp; MySQL CRUD
                        </span>
                        <h1 class="display-6 fw-bold mb-3">Pendaftaran Siswa Baru SMK Nusantara</h1>
                        <p class="lead text-muted-custom mb-4">
                            Portal pendataan calon siswa baru berbasis PHP dan MySQL. Kelola formulir pendaftaran,
                            tinjau daftar pendaftar, serta perbarui data secara langsung dan terstruktur.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="form-daftar.php" class="btn btn-brand px-4 py-2">
                                <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Daftar Baru
                            </a>
                            <a href="list-siswa.php" class="btn btn-outline-brand px-4 py-2">
                                <i class="bi bi-people me-2" aria-hidden="true"></i>Lihat Pendaftar
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="p-4 rounded-3 border" style="background-color: var(--bg-subtle); border-color: var(--border-default) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted-custom small fw-semibold text-uppercase">Total Pendaftar</span>
                                <i class="bi bi-bar-chart-line text-muted-custom" aria-hidden="true"></i>
                            </div>
                            <div class="display-5 fw-bold mb-1" style="color: var(--brand-primary);">
                                <?php echo htmlspecialchars((string) $totalPendaftar, ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <p class="small text-muted-custom mb-0">
                                Calon siswa tercatat pada tabel <code>calon_siswa</code>.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="row g-4" aria-label="Menu utama">
                <div class="col-md-6">
                    <div class="action-card d-flex flex-column justify-content-between">
                        <div>
                            <div class="icon-badge mb-3" aria-hidden="true">
                                <i class="bi bi-file-earmark-plus"></i>
                            </div>
                            <h2 class="h5 fw-bold mb-2">Formulir Pendaftaran Baru</h2>
                            <p class="text-muted-custom mb-4">
                                Tambahkan data calon siswa baru mencakup nama lengkap, alamat, jenis kelamin, agama,
                                dan sekolah asal melalui metode <code>POST</code> dan prepared statement.
                            </p>
                        </div>
                        <div>
                            <a href="form-daftar.php" class="btn btn-brand btn-sm px-3 py-2">
                                Buka Formulir <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="action-card d-flex flex-column justify-content-between">
                        <div>
                            <div class="icon-badge icon-badge-accent mb-3" aria-hidden="true">
                                <i class="bi bi-table"></i>
                            </div>
                            <h2 class="h5 fw-bold mb-2">Daftar Calon Siswa</h2>
                            <p class="text-muted-custom mb-4">
                                Lihat seluruh pendaftar yang tersimpan dalam tabel responsif. Tersedia aksi untuk
                                memperbarui biodata atau menghapus entri yang tidak valid.
                            </p>
                        </div>
                        <div>
                            <a href="list-siswa.php" class="btn btn-outline-brand btn-sm px-3 py-2">
                                Lihat Daftar <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <footer class="site-footer py-3 mt-auto">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <span>&copy; <?php echo date('Y'); ?> SMK Nusantara &mdash; Pendaftaran Siswa Baru v1</span>
            <span>Pemrograman Web &middot; Pertemuan 9</span>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
