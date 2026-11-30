<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('staff');
$pdo = db();
$sid = (int)$user['profile_id'];
$today = date('Y-m-d');

function scalar(PDO $pdo, string $sql, array $params = []): int
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int)$st->fetchColumn();
}

$stats = [
    'assigned'  => scalar($pdo, "SELECT COUNT(*) FROM bookings WHERE staff_id = ? AND booking_status IN ('Pending','Confirmed','Checked-in')", [$sid]),
    'arrivals'  => scalar($pdo, "SELECT COUNT(*) FROM bookings WHERE staff_id = ? AND check_in_date = ? AND booking_status IN ('Pending','Confirmed')", [$sid, $today]),
    'departures'=> scalar($pdo, "SELECT COUNT(*) FROM bookings WHERE staff_id = ? AND check_out_date = ? AND booking_status = 'Checked-in'", [$sid, $today]),
    'unassigned'=> scalar($pdo, "SELECT COUNT(*) FROM bookings WHERE staff_id IS NULL AND booking_status IN ('Pending','Confirmed')"),
    'available' => scalar($pdo, "SELECT COUNT(*) FROM rooms WHERE status = 'Available'"),
    'occupied'  => scalar($pdo, "SELECT COUNT(*) FROM rooms WHERE status = 'Occupied'"),
];

$st = $pdo->prepare("SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status, b.total_amount, c.full_name, r.room_number
    FROM bookings b JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
    WHERE b.staff_id = ? AND b.booking_status IN ('Pending','Confirmed','Checked-in')
    ORDER BY b.check_in_date ASC LIMIT 10");
$st->execute([$sid]);
$mine = $st->fetchAll();

$unassigned = $pdo->query("SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status, c.full_name, r.room_number
    FROM bookings b JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
    WHERE b.staff_id IS NULL AND b.booking_status IN ('Pending','Confirmed')
    ORDER BY b.check_in_date ASC LIMIT 8")->fetchAll();

$pageTitle = 'Staff Dashboard';
$active = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-4" style="background:linear-gradient(115deg,var(--navy),var(--navy-3));color:#fff;border:0">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <p class="eyebrow mb-1">Welcome back</p>
            <h3 class="brand-font mb-0"><?= e($user['name']) ?></h3>
            <small class="text-white-50">Today is <?= e(date('l, d F Y')) ?></small>
        </div>
        <a href="<?= e(url('admin/booking_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-plus me-2"></i>New Booking</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['My Active Bookings', $stats['assigned'], 'fa-calendar-check', 'blue'],
        ['Arrivals Today', $stats['arrivals'], 'fa-person-walking-luggage', 'green'],
        ['Departures Today', $stats['departures'], 'fa-door-open', 'red'],
        ['Unassigned Bookings', $stats['unassigned'], 'fa-inbox', 'gold'],
        ['Available Rooms', $stats['available'], 'fa-circle-check', 'green'],
        ['Occupied Rooms', $stats['occupied'], 'fa-bed', ''],
    ];
    foreach ($cards as [$label, $val, $icon, $tone]): ?>
        <div class="col-6 col-xl-2">
            <div class="card stat-card flex-column align-items-start text-start">
                <div class="stat-icon <?= e($tone) ?> mb-2"><i class="fa-solid <?= e($icon) ?>"></i></div>
                <div class="stat-value"><?= (int)$val ?></div><div class="stat-label"><?= e($label) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>My Assigned Bookings</span>
                <a class="btn btn-sm btn-outline-navy" href="<?= e(url('admin/bookings.php')) ?>">Manage</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($mine as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                            <td><?= e($b['full_name']) ?></td>
                            <td><?= e($b['room_number']) ?></td>
                            <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M')) ?></td>
                            <td><?= booking_badge($b['booking_status']) ?></td>
                            <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$mine): ?>
                        <tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-calendar"></i><div>No active bookings assigned to you.</div></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header">Unassigned Bookings <span class="text-muted fw-normal small">(open a booking to assign yourself)</span></div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Check-in</th></tr></thead>
                    <tbody>
                    <?php foreach ($unassigned as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                            <td><?= e($b['full_name']) ?></td>
                            <td><?= e($b['room_number']) ?></td>
                            <td><?= e(fdate($b['check_in_date'], 'd M')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$unassigned): ?>
                        <tr><td colspan="4"><div class="empty-state"><i class="fa-regular fa-circle-check"></i><div>All bookings are assigned.</div></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
