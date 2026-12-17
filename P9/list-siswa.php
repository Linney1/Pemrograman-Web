<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$sql = 'SELECT id, nama, alamat, jenis_kelamin, agama, sekolah_asal FROM calon_siswa ORDER BY id DESC';
$query = mysqli_query($db, $sql);
$rows = [];

if ($query instanceof mysqli_result) {
    while ($row = mysqli_fetch_assoc($query)) {
        $rows[] = $row;
    }
    mysqli_free_result($query);
}

$totalPendaftar = count($rows);
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Calon Siswa — SMK Nusantara</title>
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
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="form-daftar.php">Daftar Baru</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="list-siswa.php">Pendaftar</a>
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
                    <div>Perubahan data calon siswa berhasil diproses.</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
                </div>
            <?php elseif ($status === 'gagal'): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                    <div>Aksi gagal dijalankan. Data tidak ditemukan atau input tidak valid.</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
                </div>
            <?php endif; ?>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Daftar Calon Siswa Terdaftar</h1>
                    <p class="text-muted-custom mb-0">Kelola seluruh data pendaftar yang masuk ke sistem PPDB v1.</p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="stat-pill">
                        <i class="bi bi-people-fill" aria-hidden="true" style="color: var(--brand-primary);"></i>
                        Total: <?php echo htmlspecialchars((string) $totalPendaftar, ENT_QUOTES, 'UTF-8'); ?> pendaftar
                    </span>
                    <a href="form-daftar.php" class="btn btn-brand">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Baru
                    </a>
                </div>
            </div>

            <div class="surface-card overflow-hidden">
                <?php if ($totalPendaftar === 0): ?>
                    <div class="p-5 text-center">
                        <div class="icon-badge mx-auto mb-3" aria-hidden="true">
                            <i class="bi bi-inbox"></i>
                        </div>
                        <h2 class="h5 fw-bold mb-2">Belum ada data pendaftar</h2>
                        <p class="text-muted-custom mb-4">Tambahkan calon siswa pertama melalui formulir pendaftaran.</p>
                        <a href="form-daftar.php" class="btn btn-brand">Daftar Baru</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-academic align-middle">
                            <thead>
                                <tr>
                                    <th scope="col">No</th>
                                    <th scope="col">Nama</th>
                                    <th scope="col">Alamat</th>
                                    <th scope="col">Jenis Kelamin</th>
                                    <th scope="col">Agama</th>
                                    <th scope="col">Sekolah Asal</th>
                                    <th scope="col" class="text-end">Tindakan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $index => $siswa): ?>
                                    <?php
                                    $id = (int) $siswa['id'];
                                    $nama = htmlspecialchars((string) $siswa['nama'], ENT_QUOTES, 'UTF-8');
                                    $alamat = htmlspecialchars((string) $siswa['alamat'], ENT_QUOTES, 'UTF-8');
                                    $jenisKelamin = htmlspecialchars((string) $siswa['jenis_kelamin'], ENT_QUOTES, 'UTF-8');
                                    $agama = htmlspecialchars((string) $siswa['agama'], ENT_QUOTES, 'UTF-8');
                                    $sekolahAsal = htmlspecialchars((string) $siswa['sekolah_asal'], ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <td class="text-muted-custom fw-semibold"><?php echo $index + 1; ?></td>
                                        <td class="fw-semibold"><?php echo $nama; ?></td>
                                        <td><?php echo $alamat; ?></td>
                                        <td><?php echo $jenisKelamin; ?></td>
                                        <td><?php echo $agama; ?></td>
                                        <td><?php echo $sekolahAsal; ?></td>
                                        <td class="text-end text-nowrap">
                                            <a href="form-edit.php?id=<?php echo $id; ?>" class="btn btn-sm btn-outline-brand me-1" aria-label="Edit data <?php echo $nama; ?>">
                                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit
                                            </a>
                                            <a href="hapus.php?id=<?php echo $id; ?>" class="btn btn-sm btn-outline-danger" aria-label="Hapus data <?php echo $nama; ?>" onclick="return confirm('Hapus data calon siswa ini?');">
                                                <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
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
