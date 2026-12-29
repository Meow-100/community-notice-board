<?php
/**
 * Page chrome: <head>, navigation bar, optional dashboard sidebar, footer and scripts.
 * Pages call page_start()/page_end() for public pages and dash_start()/dash_end() for signed-in areas.
 */
function page_start(array $opts = []): void
{
    $GLOBALS['cnbs_opts'] = $opts;
    $user  = current_user();
    $title = ($opts['title'] ?? APP_NAME) . ' | ' . APP_NAME;
    $config = [
        'base'      => BASE_URL,
        'api'       => BASE_URL . '/api/',
        'csrf'      => csrf_token(),
        'user'      => $user ? ['id' => $user['id'], 'name' => $user['full_name'], 'role' => $user['role']] : null,
        'roleHome'  => ROLE_HOME,
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($opts['description'] ?? 'Community notices, events and updates for residents.') ?>">
    <meta name="csrf-token" content="<?= e($config['csrf']) ?>">
    <title><?= e($title) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%230e6b5e'/%3E%3Cpath d='M9 10h14v9h-6l-4 4v-4H9z' fill='%23fff'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/responsive.css')) ?>">
    <script>window.CNBS = <?= json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;</script>
</head>
<body data-page="<?= e($opts['page'] ?? '') ?>">
<a class="visually-hidden-focusable skip-link" href="#main">Skip to main content</a>
<?php require __DIR__ . '/partials/navbar.php'; ?>
<?php
}

function page_end(): void
{
    $opts = $GLOBALS['cnbs_opts'] ?? [];
    require __DIR__ . '/partials/footer.php';
    ?>
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastHost" aria-live="polite" aria-atomic="true"></div>
<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/ajax.js')) ?>"></script>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<script src="<?= e(asset('js/pages.js')) ?>"></script>
</body>
</html>
<?php
}

/** Opens a signed-in page: navbar + sidebar + main column. $opts['active'] highlights a sidebar item. */
function dash_start(array $opts): void
{
    $user = current_user();
    page_start($opts);
    $items = sidebar_items($user['role']);
    $active = $opts['active'] ?? '';
    ?>
<div class="dash-shell">
    <aside class="dash-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="<?= e(role_label($user['role'])) ?> menu">
        <div class="offcanvas-header d-lg-none">
            <h2 class="offcanvas-title h6"><?= e(role_label($user['role'])) ?> menu</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close menu"></button>
        </div>
        <div class="offcanvas-body flex-column">
            <div class="sidebar-user">
                <span class="avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                <div class="min-w-0"><div class="fw-semibold text-truncate"><?= e($user['full_name']) ?></div>
                <div class="small text-muted"><?= e(role_label($user['role'])) ?></div></div>
            </div>
            <nav class="nav flex-column sidebar-nav" aria-label="Section navigation">
                <?php foreach ($items as $key => $item): ?>
                    <a class="nav-link<?= $key === $active ? ' active' : '' ?>" href="<?= e(url($item[2])) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
                        <i class="bi <?= e($item[1]) ?>"></i><span><?= e($item[0]) ?></span>
                        <?php if ($key === 'notifications'): ?><span class="badge rounded-pill text-bg-danger ms-auto d-none" data-unread-badge></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
            <a class="nav-link sidebar-back mt-auto" href="<?= e(url('notices.php')) ?>"><i class="bi bi-arrow-left-circle"></i><span>Browse public notices</span></a>
        </div>
    </aside>
    <main class="dash-main" id="main">
        <button class="btn btn-outline-secondary btn-sm d-lg-none mb-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
            <i class="bi bi-list"></i> Menu
        </button>
<?php
}

function dash_end(): void
{
    echo "    </main>\n</div>\n";
    page_end();
}
