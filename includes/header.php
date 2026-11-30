<?php
// Dashboard (panel) layout - top part. Set $pageTitle and $active before including.
$u = auth_user();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(HOTEL_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8F%A8%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body class="panel-body">
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <div class="main-area">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle menu">
                <i class="fa-solid fa-bars"></i>
            </button>
            <h1 class="page-title"><?= e($pageTitle) ?></h1>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="d-none d-md-inline text-muted small"><i class="fa-regular fa-calendar me-1"></i><?= date('D, d M Y') ?></span>
                <a class="btn btn-outline-navy btn-sm d-none d-md-inline-block" href="<?= e(url('index.php')) ?>" title="Open the public website"><i class="fa-solid fa-globe me-1"></i>Website</a>
                <div class="dropdown">
                    <a class="user-chip dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar"><?= e(strtoupper(substr($u['name'], 0, 1))) ?></span>
                        <span class="d-none d-sm-inline"><?= e($u['name']) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                        <li><span class="dropdown-item-text small text-muted"><?= e(ucfirst($u['role'])) ?> &middot; <?= e($u['email']) ?></span></li>
                        <?php if ($u['role'] === 'customer'): ?>
                            <li><a class="dropdown-item" href="<?= e(url('customer/profile.php')) ?>"><i class="fa-solid fa-user me-2"></i>My Profile</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item" href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-globe me-2"></i>Visit website</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(url('auth/logout.php')) ?>"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <?php $flashes = get_flashes(); if ($flashes): ?>
            <div class="toast-stack" aria-live="polite">
                <?php foreach ($flashes as $f): ?>
                    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show auto-dismiss" role="alert">
                        <?= e($f['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <main class="content">
