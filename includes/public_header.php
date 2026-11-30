<?php
// Public website layout - top part. Set $pageTitle and $nav before including.
$pageTitle = $pageTitle ?? HOTEL_NAME;
$nav = $nav ?? '';
$u = auth_user();
$links = [
    'home'     => ['index.php', 'Home'],
    'about'    => ['about.php', 'About'],
    'rooms'    => ['rooms.php', 'Rooms & Suites'],
    'services' => ['services.php', 'Services'],
    'contact'  => ['contact.php', 'Contact'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(HOTEL_NAME) ?> - luxury rooms, suites and services. Check availability and book directly.">
    <title><?= e($pageTitle) ?> | <?= e(HOTEL_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8F%A8%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
    <noscript><style>.reveal{opacity:1!important;transform:none!important}</style></noscript>
</head>
<body class="public">
<nav class="navbar navbar-expand-lg site-nav">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>"><span class="logo-mark"><i class="fa-solid fa-hotel"></i></span><?= e(HOTEL_NAME) ?></a>
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle menu">
            <i class="fa-solid fa-bars text-white fs-4"></i>
        </button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav mx-auto">
                <?php foreach ($links as $key => [$href, $label]): ?>
                    <li class="nav-item"><a class="nav-link <?= $nav === $key ? 'active' : '' ?>" href="<?= e(url($href)) ?>"><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex gap-2 mt-3 mt-lg-0">
                <?php if ($u): ?>
                    <a class="btn btn-gold btn-sm px-3" href="<?= e(url(home_for_role($u['role']))) ?>"><i class="fa-solid fa-gauge me-1"></i>My Dashboard</a>
                    <a class="btn btn-outline-light btn-sm px-3" href="<?= e(url('auth/logout.php')) ?>">Logout</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm px-3" href="<?= e(url('auth/login.php')) ?>">Login</a>
                    <a class="btn btn-gold btn-sm px-3" href="<?= e(url('auth/register.php')) ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<?php $flashes = get_flashes(); if ($flashes): ?>
    <div class="toast-stack public-toasts" aria-live="polite">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show auto-dismiss" role="alert">
                <?= e($f['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
