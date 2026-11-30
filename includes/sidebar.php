<?php
// Role-aware sidebar. Expects $active (string) and the logged in user.
$role = auth_user()['role'];

if ($role === 'admin') {
    $menu = [
        ['dashboard', 'admin/dashboard.php',  'fa-gauge-high',    'Dashboard'],
        ['bookings',  'admin/bookings.php',   'fa-calendar-check','Bookings'],
        ['rooms',     'admin/rooms.php',      'fa-bed',           'Rooms'],
        ['customers', 'admin/customers.php',  'fa-users',         'Customers'],
        ['staff',     'admin/staff.php',      'fa-user-tie',      'Staff'],
        ['payments',  'admin/payments.php',   'fa-credit-card',   'Payments'],
        ['services',  'admin/services.php',   'fa-bell-concierge','Services'],
        ['reviews',   'admin/reviews.php',    'fa-star',          'Reviews'],
        ['reports',   'admin/reports.php',    'fa-chart-line',    'Reports'],
    ];
} elseif ($role === 'staff') {
    $menu = [
        ['dashboard', 'staff/dashboard.php',  'fa-gauge-high',    'Dashboard'],
        ['bookings',  'admin/bookings.php',   'fa-calendar-check','Bookings'],
        ['rooms',     'admin/rooms.php',      'fa-bed',           'Rooms & Availability'],
        ['customers', 'admin/customers.php',  'fa-users',         'Customers'],
        ['payments',  'admin/payments.php',   'fa-credit-card',   'Payments'],
        ['services',  'admin/services.php',   'fa-bell-concierge','Services'],
    ];
} else {
    $menu = [
        ['dashboard', 'customer/dashboard.php', 'fa-house',        'Dashboard'],
        ['book',      'customer/book.php',      'fa-calendar-plus','Book a Room'],
        ['bookings',  'customer/bookings.php',  'fa-calendar-check','My Bookings'],
        ['payments',  'customer/payments.php',  'fa-credit-card',  'My Payments'],
        ['profile',   'customer/profile.php',   'fa-user-gear',    'My Profile'],
    ];
}
?>
<aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="<?= e(url(home_for_role($role))) ?>">
        <i class="fa-solid fa-hotel"></i>
        <span><?= e(HOTEL_NAME) ?></span>
    </a>
    <div class="sidebar-role"><?= e(ucfirst($role)) ?> panel</div>
    <nav class="sidebar-nav">
        <?php foreach ($menu as [$key, $href, $icon, $label]): ?>
            <a href="<?= e(url($href)) ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>">
                <i class="fa-solid <?= e($icon) ?>"></i><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <?php if ($role === 'customer'): ?>
            <a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-globe"></i><span>Visit Website</span></a>
        <?php endif; ?>
        <a href="<?= e(url('auth/logout.php')) ?>"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
    </div>
</aside>
