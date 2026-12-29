<?php
$user   = current_user();
$active = $GLOBALS['cnbs_opts']['nav'] ?? '';
$links  = ['home' => ['Home', 'index.php'], 'notices' => ['Notices', 'notices.php'], 'search' => ['Search', 'search.php']];
?>
<header>
<nav class="navbar navbar-expand-lg app-navbar sticky-top" aria-label="Main navigation">
    <div class="container">
       <a class="navbar-brand d-flex align-items-center gap-2"
   href="<?= e(url('index.php')) ?>">

    <img
        src="<?= e(url('assets/images/logo.png')) ?>"
        alt="<?= e(APP_NAME) ?> Logo"
        class="brand-logo"
        style="height: 34px !important;
               width: auto !important;
               max-width: 130px !important;
               max-height: 34px !important;
               object-fit: contain;
               display: block;
               flex-shrink: 0;"
    >

    <span class="d-none d-sm-inline"><?= e(APP_NAME) ?></span>

</a>
        <div class="d-flex align-items-center gap-2 order-lg-last">
            <?php if ($user): ?>
                <div class="dropdown" id="bellDropdown">
                    <button class="btn btn-icon position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
                        <i class="bi bi-bell"></i>
                        <span class="badge rounded-pill text-bg-danger position-absolute top-0 start-100 translate-middle d-none" data-unread-badge>0</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 bell-menu">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifications</strong>
                            <button type="button" class="btn btn-link btn-sm p-0" data-mark-all-read>Mark all read</button>
                        </div>
                        <div id="bellList" class="list-group list-group-flush"><div class="p-3 text-muted small">Loading…</div></div>
                        <a class="d-block text-center py-2 border-top small" href="<?= e(url('user/notifications.php')) ?>">View all notifications</a>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar avatar-sm"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                        <span class="d-none d-md-inline"><?= e($user['full_name']) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-3 py-2"><div class="fw-semibold"><?= e($user['full_name']) ?></div><div class="small text-muted"><?= e(role_label($user['role'])) ?></div></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(url(ROLE_HOME[$user['role']])) ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person-circle me-2"></i>My profile</a></li>
                        <li><button class="dropdown-item" type="button" data-logout><i class="bi bi-box-arrow-right me-2"></i>Log out</button></li>
                    </ul>
                </div>
            <?php else: ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= e(url('login.php')) ?>">Log in</a>
                <a class="btn btn-primary btn-sm d-none d-sm-inline-block" href="<?= e(url('register.php')) ?>">Register</a>
            <?php endif; ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-lg-4 me-auto">
                <?php foreach ($links as $key => $l): ?>
                    <li class="nav-item"><a class="nav-link<?= $key === $active ? ' active' : '' ?>" href="<?= e(url($l[1])) ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>><?= e($l[0]) ?></a></li>
                <?php endforeach; ?>
                <?php if ($user && $user['role'] !== 'resident'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url(ROLE_HOME[$user['role']])) ?>">Manage</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
</header>
