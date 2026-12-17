<?php

declare(strict_types=1);

$daftarAgama = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Siswa Baru — SMK Nusantara</title>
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
                        <a class="nav-link active" aria-current="page" href="form-daftar.php">Daftar Baru</a>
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
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <a href="index.php" class="text-decoration-none text-muted-custom small fw-semibold">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Beranda
                        </a>
                        <a href="list-siswa.php" class="text-decoration-none small fw-semibold" style="color: var(--brand-primary);">
                            Lihat Daftar Pendaftar
                        </a>
                    </div>

                    <div class="surface-card p-4 p-md-5">
                        <header class="mb-4 pb-3 border-bottom">
                            <h1 class="h3 fw-bold mb-1">Formulir Pendaftaran Siswa Baru</h1>
                            <p class="text-muted-custom mb-0">
                                Lengkapi biodata calon siswa berikut dengan data yang sesuai dokumen resmi.
                            </p>
                        </header>

                        <form action="proses-pendaftaran.php" method="POST" novalidate class="needs-validation">
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" placeholder="Contoh: Nadia Kusuma Putri" required>
                                <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                            </div>

                            <div class="mb-3">
                                <label for="alamat" class="form-label">Alamat Lengkap</label>
                                <textarea class="form-control" id="alamat" name="alamat" rows="3" maxlength="255" placeholder="Nama jalan, nomor rumah, kecamatan, dan kota" required></textarea>
                                <div class="invalid-feedback">Alamat lengkap wajib diisi.</div>
                            </div>

                            <fieldset class="mb-3">
                                <legend class="form-label fs-6 mb-2">Jenis Kelamin</legend>
                                <div class="d-flex flex-wrap gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="jenis_kelamin" id="jkLaki" value="Laki-laki" required>
                                        <label class="form-check-label" for="jkLaki">Laki-laki</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="jenis_kelamin" id="jkPerempuan" value="Perempuan" required>
                                        <label class="form-check-label" for="jkPerempuan">Perempuan</label>
                                    </div>
                                </div>
                            </fieldset>

                            <div class="mb-3">
                                <label for="agama" class="form-label">Agama</label>
                                <select class="form-select" id="agama" name="agama" required>
                                    <option value="" selected disabled>Pilih agama</option>
                                    <?php foreach ($daftarAgama as $agamaItem): ?>
                                        <option value="<?php echo htmlspecialchars($agamaItem, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($agamaItem, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="invalid-feedback">Pilih agama calon siswa.</div>
                            </div>

                            <div class="mb-4">
                                <label for="sekolah_asal" class="form-label">Sekolah Asal</label>
                                <input type="text" class="form-control" id="sekolah_asal" name="sekolah_asal" maxlength="100" placeholder="Contoh: SMP Negeri 5 Surabaya" required>
                                <div class="invalid-feedback">Sekolah asal wajib diisi.</div>
                            </div>

                            <div class="d-flex flex-wrap gap-2 pt-2">
                                <button type="submit" name="daftar" value="1" class="btn btn-brand px-4 py-2">
                                    <i class="bi bi-check2-circle me-2" aria-hidden="true"></i>Simpan Pendaftaran
                                </button>
                                <a href="index.php" class="btn btn-outline-brand px-4 py-2">Batal</a>
                            </div>
                        </form>
                    </div>
                </div>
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
    <script>
        (() => {
            const forms = document.querySelectorAll('.needs-validation');
            forms.forEach((form) => {
                form.addEventListener('submit', (event) => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                });
            });
        })();
    </script>
</body>
</html>
