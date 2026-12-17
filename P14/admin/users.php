<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_guard.php';

$authUser = require_role(['admin'], '../');
$pdo      = get_pdo();

$allowedRoles = ['admin', 'pegawai', 'pengurus', 'siswa'];
$errors = [];

// Tangani aksi POST: create, update, toggle_status, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;
    if (!verify_csrf($token)) {
        set_flash('danger', 'Token keamanan CSRF tidak valid.');
        redirect_to('users.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $nama     = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role     = (string) ($_POST['role'] ?? 'siswa');
        $aktif    = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '1' ? 1 : 0;

        if ($nama === '') {
            $errors[] = 'Nama lengkap wajib diisi.';
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            $errors[] = 'Username harus 3-50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if (!in_array($role, $allowedRoles, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $dup->execute([':u' => $username, ':e' => $email]);
            if ($dup->fetch()) {
                $errors[] = 'Username atau email sudah terdaftar.';
            }
        }

        if (empty($errors)) {
            $ins = $pdo->prepare(
                'INSERT INTO users (nama_lengkap, username, email, password, role, status_aktif)
                 VALUES (:nama, :username, :email, :password, :role, :aktif)'
            );
            $ins->execute([
                ':nama'     => $nama,
                ':username' => $username,
                ':email'    => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':role'     => $role,
                ':aktif'    => $aktif,
            ]);
            set_flash('success', 'Akun pengguna "' . $username . '" berhasil ditambahkan.');
            redirect_to('users.php');
        }
    } elseif ($action === 'update') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        $nama     = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role     = (string) ($_POST['role'] ?? '');
        $aktif    = isset($_POST['status_aktif']) && $_POST['status_aktif'] === '1' ? 1 : 0;

        $isSelf = ($targetId === (int) $authUser['id']);

        if ($targetId <= 0) {
            $errors[] = 'ID user tidak valid.';
        }
        if ($nama === '' || $username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Nama lengkap, username, dan email yang valid wajib diisi.';
        }
        if (!in_array($role, $allowedRoles, true)) {
            $errors[] = 'Role pengguna tidak valid.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }

        // Proteksi ketat: admin tidak boleh menurunkan level atau menonaktifkan dirinya sendiri.
        if ($isSelf && $role !== 'admin') {
            $errors[] = 'Proteksi akun: Anda tidak dapat menurunkan role akun admin Anda sendiri.';
        }
        if ($isSelf && $aktif !== 1) {
            $errors[] = 'Proteksi akun: Anda tidak dapat menonaktifkan akun Anda sendiri.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE (username = :u OR email = :e) AND id <> :id LIMIT 1');
            $dup->execute([':u' => $username, ':e' => $email, ':id' => $targetId]);
            if ($dup->fetch()) {
                $errors[] = 'Username atau email sudah digunakan oleh akun lain.';
            }
        }

        if (empty($errors)) {
            if ($password !== '') {
                $upd = $pdo->prepare(
                    'UPDATE users
                     SET nama_lengkap = :nama, username = :username, email = :email,
                         password = :password, role = :role, status_aktif = :aktif
                     WHERE id = :id'
                );
                $upd->execute([
                    ':nama'     => $nama,
                    ':username' => $username,
                    ':email'    => $email,
                    ':password' => password_hash($password, PASSWORD_DEFAULT),
                    ':role'     => $role,
                    ':aktif'    => $aktif,
                    ':id'       => $targetId,
                ]);
            } else {
                $upd = $pdo->prepare(
                    'UPDATE users
                     SET nama_lengkap = :nama, username = :username, email = :email,
                         role = :role, status_aktif = :aktif
                     WHERE id = :id'
                );
                $upd->execute([
                    ':nama'     => $nama,
                    ':username' => $username,
                    ':email'    => $email,
                    ':role'     => $role,
                    ':aktif'    => $aktif,
                    ':id'       => $targetId,
                ]);
            }

            if ($isSelf) {
                $_SESSION['user']['nama_lengkap'] = $nama;
                $_SESSION['user']['username']     = $username;
                $_SESSION['user']['email']        = $email;
            }

            set_flash('success', 'Data pengguna "' . $username . '" berhasil diperbarui.');
            redirect_to('users.php');
        }
    } elseif ($action === 'toggle_status') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId === (int) $authUser['id']) {
            set_flash('danger', 'Proteksi akun: Anda tidak dapat menonaktifkan akun Anda sendiri.');
            redirect_to('users.php');
        }
        $stmt = $pdo->prepare('SELECT username, status_aktif FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetId]);
        $target = $stmt->fetch();
        if ($target) {
            $nextStatus = ((int) $target['status_aktif'] === 1) ? 0 : 1;
            $upd = $pdo->prepare('UPDATE users SET status_aktif = :s WHERE id = :id');
            $upd->execute([':s' => $nextStatus, ':id' => $targetId]);
            $label = $nextStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
            set_flash('success', 'Akun "' . $target['username'] . '" berhasil ' . $label . '.');
        }
        redirect_to('users.php');
    } elseif ($action === 'delete') {
        $targetId = (int) ($_POST['user_id'] ?? 0);
        if ($targetId === (int) $authUser['id']) {
            set_flash('danger', 'Proteksi akun: Anda tidak dapat menghapus akun admin Anda sendiri.');
            redirect_to('users.php');
        }
        $stmt = $pdo->prepare('SELECT username FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $targetId]);
        $target = $stmt->fetch();
        if ($target) {
            $del = $pdo->prepare('DELETE FROM users WHERE id = :id');
            $del->execute([':id' => $targetId]);
            set_flash('success', 'Akun "' . $target['username'] . '" berhasil dihapus.');
        }
        redirect_to('users.php');
    }
}

// Mode edit via query string ?edit=<id>
$editUser = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, nama_lengkap, username, email, role, status_aktif FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $editId]);
    $editUser = $stmt->fetch() ?: null;
}

$roleFilter = (string) ($_GET['role'] ?? '');
$sqlUsers = 'SELECT id, nama_lengkap, username, email, role, status_aktif, created_at FROM users WHERE 1 = 1';
$paramsUsers = [];
if (in_array($roleFilter, $allowedRoles, true)) {
    $sqlUsers .= ' AND role = :role';
    $paramsUsers[':role'] = $roleFilter;
}
$sqlUsers .= ' ORDER BY FIELD(role, "admin", "pegawai", "pengurus", "siswa"), id ASC';

$stmtList = $pdo->prepare($sqlUsers);
$stmtList->execute($paramsUsers);
$usersList = $stmtList->fetchAll();

$pageTitle = 'Manajemen User';
$activeNav = 'users';
$basePath  = '../';
include __DIR__ . '/../includes/header.php';
?>

<div class="ppdb-page-header">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <span class="badge-role badge-role-admin mb-2">Khusus Administrator</span>
            <h1 class="h3 fw-bold mb-1">Manajemen Akun &amp; Hak Akses User</h1>
            <p class="text-secondary mb-0">Kelola akun multi-role (Admin, Pegawai, Pengurus, Siswa), reset password, dan status aktif.</p>
        </div>
        <a href="../dashboard_admin.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Kembali ke Dashboard
        </a>
    </div>
</div>

<section class="container">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>Terjadi kesalahan:</div>
            <ul class="mb-0 ps-3 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ppdb-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">
                        <?= $editUser ? 'Edit Pengguna #' . (int) $editUser['id'] : 'Tambah Pengguna Baru' ?>
                    </h2>
                    <?php if ($editUser): ?>
                        <a href="users.php" class="small text-decoration-none">Batal Edit</a>
                    <?php endif; ?>
                </div>

                <?php $editingSelf = $editUser && ((int) $editUser['id'] === (int) $authUser['id']); ?>

                <form method="post" action="users.php<?= $editUser ? '?edit=' . (int) $editUser['id'] : '' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
                    <?php if ($editUser): ?>
                        <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label for="nama_lengkap" class="form-label small fw-medium">Nama Lengkap</label>
                        <input type="text" class="form-control form-control-sm" id="nama_lengkap" name="nama_lengkap"
                               value="<?= e($editUser['nama_lengkap'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label small fw-medium">Username</label>
                        <input type="text" class="form-control form-control-sm font-mono-code" id="username" name="username"
                               value="<?= e($editUser['username'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-medium">Email</label>
                        <input type="email" class="form-control form-control-sm" id="email" name="email"
                               value="<?= e($editUser['email'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-medium">
                            Password <?= $editUser ? '(Opsional, isi untuk reset)' : '(Min. 6 karakter)' ?>
                        </label>
                        <input type="password" class="form-control form-control-sm" id="password" name="password"
                               <?= $editUser ? '' : 'required minlength="6"' ?>>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label small fw-medium">Role / Level Akses</label>
                        <?php if ($editingSelf): ?>
                            <input type="hidden" name="role" value="admin">
                            <select class="form-select form-select-sm" id="role" disabled>
                                <option selected>Admin (Akun Sendiri Terkunci)</option>
                            </select>
                            <div class="form-text">Anda tidak dapat menurunkan role akun Anda sendiri.</div>
                        <?php else: ?>
                            <select class="form-select form-select-sm" id="role" name="role" required>
                                <?php foreach ($allowedRoles as $r): ?>
                                    <option value="<?= e($r) ?>" <?= ($editUser['role'] ?? 'pegawai') === $r ? 'selected' : '' ?>>
                                        <?= e(role_label($r)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <?php if ($editingSelf): ?>
                            <input type="hidden" name="status_aktif" value="1">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="status_aktif" checked disabled>
                                <label class="form-check-label small" for="status_aktif">Status Aktif (Akun sendiri selalu aktif)</label>
                            </div>
                        <?php else: ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="status_aktif" name="status_aktif" value="1"
                                       <?= (!$editUser || (int) $editUser['status_aktif'] === 1) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="status_aktif">Akun Aktif (dapat login)</label>
                            </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-brand btn-sm w-100">
                        <i class="bi <?= $editUser ? 'bi-save' : 'bi-person-plus' ?> me-1" aria-hidden="true"></i>
                        <?= $editUser ? 'Simpan Perubahan' : 'Buat Akun Baru' ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="ppdb-card">
                <div class="ppdb-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h6 fw-bold mb-0">Daftar Akun Terdaftar (<?= count($usersList) ?>)</h2>
                    <form method="get" action="users.php" class="d-flex gap-2">
                        <select name="role" class="form-select form-select-sm" aria-label="Filter role" onchange="this.form.submit()">
                            <option value="">Semua Role</option>
                            <?php foreach ($allowedRoles as $r): ?>
                                <option value="<?= e($r) ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <div class="table-responsive">
                    <table class="table ppdb-table mb-0">
                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usersList as $u): ?>
                                <?php $isSelf = ((int) $u['id'] === (int) $authUser['id']); ?>
                                <tr>
                                    <td>
                                        <div class="fw-medium">
                                            <?= e($u['nama_lengkap']) ?>
                                            <?php if ($isSelf): ?>
                                                <span class="badge bg-secondary-subtle text-secondary ms-1">Anda</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-secondary font-mono-code">
                                            <?= e($u['username']) ?> &bull; <?= e($u['email']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-role <?= e(role_badge_class($u['role'])) ?>">
                                            <?= e(role_label($u['role'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ((int) $u['status_aktif'] === 1): ?>
                                            <span class="badge-status badge-status-diterima">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge-status badge-status-ditolak">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="users.php?edit=<?= (int) $u['id'] ?>" class="btn btn-sm btn-outline-brand" title="Edit user">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>

                                        <?php if (!$isSelf): ?>
                                            <form method="post" action="users.php" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        title="<?= (int) $u['status_aktif'] === 1 ? 'Nonaktifkan akun' : 'Aktifkan akun' ?>"
                                                        aria-label="<?= (int) $u['status_aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> <?= e($u['username']) ?>">
                                                    <i class="bi <?= (int) $u['status_aktif'] === 1 ? 'bi-pause-circle' : 'bi-play-circle' ?>" aria-hidden="true"></i>
                                                </button>
                                            </form>

                                            <form method="post" action="users.php" class="d-inline"
                                                  onsubmit="return confirm('Hapus permanen akun <?= e($u['username']) ?>?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus akun" aria-label="Hapus <?= e($u['username']) ?>">
                                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="small text-secondary ms-1" title="Akun sendiri dilindungi">
                                                <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
