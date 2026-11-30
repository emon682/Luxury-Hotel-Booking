<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$st->execute([$cid]);
$totalBookings = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND booking_status IN ('Pending','Confirmed','Checked-in') AND check_out_date >= CURDATE()");
$st->execute([$cid]);
$upcomingCount = (int)$st->fetchColumn();

$st = $pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.booking_id = p.booking_id WHERE b.customer_id = ? AND p.payment_status = 'Paid'");
$st->execute([$cid]);
$totalPaid = (float)$st->fetchColumn();

$st = $pdo->prepare("SELECT COALESCE(SUM(GREATEST(0, b.total_amount - COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = 'Paid'),0))),0)
    FROM bookings b WHERE b.customer_id = ? AND b.booking_status <> 'Cancelled'");
$st->execute([$cid]);
$outstanding = (float)$st->fetchColumn();

$st = $pdo->prepare("SELECT b.*, r.room_number, r.room_type FROM bookings b JOIN rooms r ON r.room_id = b.room_id
    WHERE b.customer_id = ? ORDER BY (b.booking_status IN ('Pending','Confirmed','Checked-in')) DESC, b.check_in_date DESC LIMIT 5");
$st->execute([$cid]);
$recent = $st->fetchAll();

// Next (or current) stay for the highlight card
$st = $pdo->prepare("SELECT b.*, r.room_number, r.room_type,
        COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = 'Paid'),0) AS paid
    FROM bookings b JOIN rooms r ON r.room_id = b.room_id
    WHERE b.customer_id = ? AND b.booking_status IN ('Pending','Confirmed','Checked-in') AND b.check_out_date >= CURDATE()
    ORDER BY b.check_in_date ASC LIMIT 1");
$st->execute([$cid]);
$nextStay = $st->fetch();

$pageTitle = 'My Dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card welcome-banner mb-4">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <p class="eyebrow mb-1">Welcome</p>
            <h3 class="brand-font mb-1"><?= e($user['name']) ?></h3>
            <span class="text-white-50">Plan your next stay or manage your reservations below.</span>
        </div>
        <a href="<?= e(url('customer/book.php')) ?>" class="btn btn-gold btn-lg"><i class="fa-solid fa-calendar-plus me-2"></i>Book a room</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Bookings', $totalBookings, 'fa-calendar-check', ''],
        ['Active / Upcoming', $upcomingCount, 'fa-suitcase-rolling', 'blue'],
        ['Total Paid', money($totalPaid), 'fa-circle-check', 'green'],
        ['Outstanding Balance', money($outstanding), 'fa-file-invoice-dollar', 'gold'],
    ];
    foreach ($cards as [$label, $val, $icon, $tone]): ?>
        <div class="col-6 col-xl-3">
            <div class="card stat-card">
                <div class="stat-icon <?= e($tone) ?>"><i class="fa-solid <?= e($icon) ?>"></i></div>
                <div><div class="stat-value"><?= e($val) ?></div><div class="stat-label"><?= e($label) ?></div></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($nextStay): $ns = nights($nextStay['check_in_date'], $nextStay['check_out_date']); ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= $nextStay['booking_status'] === 'Checked-in' ? 'Your current stay' : 'Your next stay' ?></span>
        <?= booking_badge($nextStay['booking_status']) ?>
    </div>
    <div class="card-body p-4">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <div class="next-stay">
                    <img src="<?= e(room_image($nextStay['room_type'], (string)$nextStay['room_number'])) ?>" alt="<?= e($nextStay['room_type']) ?>">
                    <div>
                        <h5 class="brand-font mb-1" style="color:var(--navy)"><?= e($nextStay['room_type']) ?> &middot; Room <?= e($nextStay['room_number']) ?></h5>
                        <div class="text-muted small"><?= e(fdate($nextStay['check_in_date'], 'D, d M')) ?> &rarr; <?= e(fdate($nextStay['check_out_date'], 'D, d M Y')) ?> &middot; <?= $ns ?> night<?= $ns > 1 ? 's' : '' ?></div>
                        <div class="mt-1"><?= payment_badge((float)$nextStay['total_amount'], (float)$nextStay['paid'], $nextStay['booking_status']) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5"><?= booking_stepper($nextStay['booking_status']) ?></div>
            <div class="col-lg-2 text-lg-end"><a class="btn btn-gold" href="<?= e(url('customer/booking_detail.php?id=' . $nextStay['booking_id'])) ?>">Manage</a></div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Your recent bookings</span>
        <a href="<?= e(url('customer/bookings.php')) ?>" class="btn btn-sm btn-outline-navy">View all</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Room</th><th>Stay</th><th>Status</th><th class="text-end">Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $b): ?>
                <tr>
                    <td>#<?= (int)$b['booking_id'] ?></td>
                    <td><?= e($b['room_number']) ?> <span class="text-muted small"><?= e($b['room_type']) ?></span></td>
                    <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M Y')) ?></td>
                    <td><?= booking_badge($b['booking_status']) ?></td>
                    <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-navy" href="<?= e(url('customer/booking_detail.php?id=' . $b['booking_id'])) ?>">Details</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-calendar"></i><div>You have no bookings yet.</div>
                    <a class="btn btn-gold mt-3" href="<?= e(url('customer/book.php')) ?>">Make your first reservation</a></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
