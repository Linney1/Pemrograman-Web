<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth_guard.php';

start_secure_session();

if (is_logged_in()) {
    $user = current_user();
    redirect_to(dashboard_url_for_role((string) $user['role']));
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');
    $csrfToken  = $_POST['csrf_token'] ?? null;

    if (!verify_csrf(is_string($csrfToken) ? $csrfToken : null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        $pdo = get_pdo();
        $stmt = $pdo->prepare(
            'SELECT id, nama_lengkap, username, email, password, role, status_aktif
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => $identifier,
        ]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string) $user['password'])) {
            $error = 'Username/email atau password salah.';
        } elseif ((int) $user['status_aktif'] !== 1) {
            $error = 'Akun Anda sedang dinonaktifkan oleh administrator. Hubungi panitia PPDB.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'           => (int) $user['id'],
                'nama_lengkap' => (string) $user['nama_lengkap'],
                'username'     => (string) $user['username'],
                'email'        => (string) $user['email'],
                'role'         => (string) $user['role'],
            ];
            $_SESSION['logged_in_at'] = time();

            set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '.');
            redirect_to(dashboard_url_for_role((string) $user['role']));
        }
    }
}

$pageTitle = 'Login Multi-User';
$activeNav = 'login';
include __DIR__ . '/includes/header.php';
?>

<section class="container py-4 py-md-5">
    <div class="ppdb-auth-wrapper">
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-6">
                <div class="ppdb-card p-4 p-md-5 h-100">
                    <div class="mb-4">
                        <p class="text-uppercase fw-semibold small mb-1" style="color: var(--brand-accent); letter-spacing: 0.06em;">
                            Portal Autentikasi PPDB
                        </p>
                        <h1 class="h3 fw-bold mb-1">Masuk ke Sistem</h1>
                        <p class="text-secondary small mb-0">
                            Gunakan akun Admin, Pegawai, Pengurus, atau Siswa yang terdaftar.
                        </p>
                    </div>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill mt-1" aria-hidden="true"></i>
                            <div><?= e($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="login.php" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="identifier" class="form-label fw-medium">Username atau Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person" aria-hidden="true"></i></span>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="identifier"
                                    name="identifier"
                                    value="<?= e($identifier) ?>"
                                    placeholder="contoh: admin atau admin@smknusantara.sch.id"
                                    autocomplete="username"
                                    required
                                    autofocus
                                >
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-medium">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                <input
                                    type="password"
                                    class="form-control"
                                    id="password"
                                    name="password"
                                    placeholder="Masukkan password"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>
                        </div>

                        <button type="submit" class="btn btn-brand w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Masuk Sekarang
                        </button>
                    </form>

                    <hr class="my-4">
                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-secondary">Belum mendaftar PPDB?</span>
                        <a href="daftar.php" class="fw-semibold text-decoration-none" style="color: var(--brand-primary);">
                            Isi Formulir Pendaftaran <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="ppdb-card p-4 p-md-5 h-100 d-flex flex-column justify-content-between" style="background-color: var(--bg-subtle);">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-key-fill fs-5" style="color: var(--brand-primary);" aria-hidden="true"></i>
                            <h2 class="h5 fw-bold mb-0">Akun Demo Multi-Role</h2>
                        </div>
                        <p class="text-secondary small mb-3">
                            Klik salah satu tombol di bawah untuk mengisi kredensial demo secara otomatis. Semua akun menggunakan password <code class="font-mono-code">password</code>.
                        </p>

                        <div class="table-responsive bg-white rounded border">
                            <table class="table table-sm mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Role</th>
                                        <th>Username</th>
                                        <th>Hak Akses</th>
                                        <th class="text-end">Isi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><span class="badge-role badge-role-admin">Admin</span></td>
                                        <td class="font-mono-code">admin</td>
                                        <td class="small text-secondary">Penuh + User CRUD</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-brand py-0 px-2 small demo-fill" data-user="admin">Pakai</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge-role badge-role-pegawai">Pegawai</span></td>
                                        <td class="font-mono-code">pegawai</td>
                                        <td class="small text-secondary">Verifikasi &amp; Edit</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-brand py-0 px-2 small demo-fill" data-user="pegawai">Pakai</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge-role badge-role-pengurus">Pengurus</span></td>
                                        <td class="font-mono-code">pengurus</td>
                                        <td class="small text-secondary">Rekap Read-Only</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-brand py-0 px-2 small demo-fill" data-user="pengurus">Pakai</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge-role badge-role-siswa">Siswa</span></td>
                                        <td class="font-mono-code">siswa</td>
                                        <td class="small text-secondary">Status Pribadi</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-xs btn-outline-brand py-0 px-2 small demo-fill" data-user="siswa">Pakai</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top small text-secondary">
                        <div class="d-flex align-items-start gap-2">
                            <i class="bi bi-shield-check text-success mt-1" aria-hidden="true"></i>
                            <span>
                                Verifikasi password menggunakan <code class="font-mono-code">password_verify()</code> (bcrypt),
                                query berbasis PDO prepared statement, dan regenerasi ID sesi saat login.
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.querySelectorAll('.demo-fill').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('identifier').value = btn.getAttribute('data-user');
        document.getElementById('password').value = 'password';
        document.getElementById('identifier').focus();
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
