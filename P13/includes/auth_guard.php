<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Modul proteksi autentikasi & Role-Based Access Control (RBAC).
 */

function is_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    start_secure_session();
    if (!is_logged_in()) {
        return null;
    }
    return $_SESSION['user'];
}

function require_login(string $basePrefix = ''): array
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect_to($basePrefix . 'login.php');
    }
    return $_SESSION['user'];
}

/**
 * Memastikan user login dan memiliki salah satu role yang diizinkan.
 * Jika role tidak sesuai, menampilkan halaman HTTP 403 Access Denied.
 *
 * @param array<int, string> $allowedRoles
 */
function require_role(array $allowedRoles, string $basePrefix = ''): array
{
    $user = require_login($basePrefix);

    if (!in_array($user['role'] ?? '', $allowedRoles, true)) {
        render_access_denied($allowedRoles, $user, $basePrefix);
    }

    return $user;
}

function render_access_denied(array $allowedRoles, array $user, string $basePrefix = ''): void
{
    http_response_code(403);
    $dashboardUrl = dashboard_url_for_role((string) ($user['role'] ?? ''), $basePrefix);
    $roleList = implode(', ', array_map('role_label', $allowedRoles));
    $pageTitle = '403 Akses Ditolak';
    $basePath = $basePrefix;

    include __DIR__ . '/header.php';
    ?>
    <section class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="ppdb-card p-4 p-md-5 text-center">
                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                              style="width: 64px; height: 64px; background-color: var(--status-danger-bg); color: var(--status-danger); font-size: 1.75rem;">
                            <i class="bi bi-shield-lock-fill" aria-hidden="true"></i>
                        </span>
                    </div>
                    <p class="text-uppercase fw-semibold small mb-1" style="color: var(--status-danger); letter-spacing: 0.06em;">
                        HTTP 403 &mdash; Forbidden
                    </p>
                    <h1 class="h3 fw-bold mb-2">Akses Halaman Ditolak</h1>
                    <p class="text-secondary mb-4">
                        Akun Anda (<strong class="text-dark"><?= e($user['username'] ?? '') ?></strong>, level
                        <span class="badge-role <?= e(role_badge_class((string) ($user['role'] ?? ''))) ?>">
                            <?= e(role_label((string) ($user['role'] ?? ''))) ?>
                        </span>)
                        tidak memiliki hak akses ke halaman ini. Halaman ini hanya dapat diakses oleh role:
                        <strong class="text-dark"><?= e($roleList) ?></strong>.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="<?= e($dashboardUrl) ?>" class="btn btn-brand">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Kembali ke Dashboard
                        </a>
                        <a href="<?= e($basePrefix) ?>logout.php" class="btn btn-outline-secondary">
                            <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Ganti Akun
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php
    include __DIR__ . '/footer.php';
    exit;
}
