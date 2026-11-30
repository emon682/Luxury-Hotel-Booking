<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$type = $_GET['type'] ?? 'bookings';
$types = [
    'bookings'  => 'Booking report',
    'revenue'   => 'Revenue report',
    'customers' => 'Customer report',
    'rooms'     => 'Room availability report',
    'payments'  => 'Payment report',
];
if (!isset($types[$type])) $type = 'bookings';

$from = valid_date($_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01', strtotime('-5 months'));
$to   = valid_date($_GET['to'] ?? '')   ? $_GET['to']   : date('Y-m-t');
if ($to < $from) { [$from, $to] = [$to, $from]; }

$rows = [];
$summary = [];

if ($type === 'bookings') {
    $st = $pdo->prepare('SELECT b.booking_id, c.full_name, r.room_number, b.check_in_date, b.check_out_date, b.number_of_guests, b.booking_status, b.total_amount
        FROM bookings b JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
        WHERE b.check_in_date BETWEEN ? AND ? ORDER BY b.check_in_date');
    $st->execute([$from, $to]);
    $rows = $st->fetchAll();
    $nonCancelled = array_filter($rows, fn($r) => $r['booking_status'] !== 'Cancelled');
    $summary = ['Bookings' => count($rows), 'Cancelled' => count($rows) - count($nonCancelled),
                'Booked value (excl. cancelled)' => money(array_sum(array_column($nonCancelled, 'total_amount')))];
} elseif ($type === 'revenue') {
    $st = $pdo->prepare("SELECT DATE_FORMAT(payment_date, '%Y-%m') AS month, COUNT(*) AS payments, SUM(amount) AS revenue
        FROM payments WHERE payment_status = 'Paid' AND DATE(payment_date) BETWEEN ? AND ?
        GROUP BY month ORDER BY month");
    $st->execute([$from, $to]);
    $rows = $st->fetchAll();
    $summary = ['Months' => count($rows), 'Payments' => array_sum(array_column($rows, 'payments')),
                'Total revenue' => money(array_sum(array_column($rows, 'revenue')))];
    $st = $pdo->prepare("SELECT payment_method, SUM(amount) AS total FROM payments WHERE payment_status = 'Paid' AND DATE(payment_date) BETWEEN ? AND ? GROUP BY payment_method");
    $st->execute([$from, $to]);
    $byMethod = $st->fetchAll();
} elseif ($type === 'customers') {
    $st = $pdo->prepare("SELECT c.customer_id, c.full_name, c.email, c.phone,
            COUNT(b.booking_id) AS bookings,
            COALESCE(SUM(CASE WHEN b.booking_status <> 'Cancelled' THEN b.total_amount END),0) AS booked_value,
            (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b2 ON b2.booking_id = p.booking_id
              WHERE b2.customer_id = c.customer_id AND p.payment_status = 'Paid' AND DATE(p.payment_date) BETWEEN ? AND ?) AS paid
        FROM customers c LEFT JOIN bookings b ON b.customer_id = c.customer_id AND b.check_in_date BETWEEN ? AND ?
        GROUP BY c.customer_id, c.full_name, c.email, c.phone ORDER BY paid DESC, c.full_name");
    $st->execute([$from, $to, $from, $to]);
    $rows = $st->fetchAll();
    $summary = ['Customers' => count($rows), 'With bookings' => count(array_filter($rows, fn($r) => $r['bookings'] > 0)),
                'Paid in period' => money(array_sum(array_column($rows, 'paid')))];
} elseif ($type === 'rooms') {
    // Availability across the selected period: nights booked per room vs nights in the period
    $days = nights($from, date('Y-m-d', strtotime($to . ' +1 day')));
    $st = $pdo->prepare("SELECT r.room_number, r.room_type, r.status, r.price_per_night,
            COALESCE(SUM(GREATEST(0, DATEDIFF(LEAST(b.check_out_date, DATE_ADD(?, INTERVAL 1 DAY)), GREATEST(b.check_in_date, ?)))),0) AS booked_nights
        FROM rooms r LEFT JOIN bookings b ON b.room_id = r.room_id AND b.booking_status IN ('Pending','Confirmed','Checked-in','Checked-out')
            AND b.check_in_date <= ? AND b.check_out_date > ?
        GROUP BY r.room_id, r.room_number, r.room_type, r.status, r.price_per_night ORDER BY r.room_number");
    $st->execute([$to, $from, $to, $from]);
    $rows = $st->fetchAll();
    $totalBooked = array_sum(array_column($rows, 'booked_nights'));
    $capacityNights = max(1, $days * max(1, count($rows)));
    $summary = ['Rooms' => count($rows), 'Days in period' => $days, 'Occupancy' => number_format(100 * $totalBooked / $capacityNights, 1) . '%'];
} else {
    $st = $pdo->prepare('SELECT p.payment_id, p.payment_date, c.full_name, p.booking_id, p.payment_method, p.payment_status, p.transaction_reference, p.amount
        FROM payments p JOIN bookings b ON b.booking_id = p.booking_id JOIN customers c ON c.customer_id = b.customer_id
        WHERE DATE(p.payment_date) BETWEEN ? AND ? ORDER BY p.payment_date');
    $st->execute([$from, $to]);
    $rows = $st->fetchAll();
    $paidRows = array_filter($rows, fn($r) => $r['payment_status'] === 'Paid');
    $summary = ['Payments' => count($rows), 'Paid' => count($paidRows), 'Collected' => money(array_sum(array_column($paidRows, 'amount')))];
}

$pageTitle = 'Reports';
$active = 'reports';
include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Report</label>
                <select name="type" class="form-select">
                    <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3"><label class="form-label">From</label><input type="date" class="form-control" name="from" value="<?= e($from) ?>"></div>
            <div class="col-6 col-md-3"><label class="form-label">To</label><input type="date" class="form-control" name="to" value="<?= e($to) ?>"></div>
            <div class="col-md-2 d-grid"><button class="btn btn-navy" type="submit"><i class="fa-solid fa-chart-line me-2"></i>Run</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><?= e($types[$type]) ?> &middot; <span class="text-muted fw-normal"><?= e(fdate($from)) ?> &ndash; <?= e(fdate($to)) ?></span></span>
        <button class="btn btn-sm btn-outline-navy no-print" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print</button>
    </div>
    <div class="card-body border-bottom">
        <div class="row g-3">
            <?php foreach ($summary as $label => $val): ?>
                <div class="col-sm-4"><div class="stat-label"><?= e($label) ?></div><div class="stat-value fs-4"><?= e($val) ?></div></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
        <?php if ($type === 'bookings'): ?>
            <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Check-in</th><th>Check-out</th><th class="text-center">Guests</th><th>Status</th><th class="text-end">Total</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td>#<?= (int)$r['booking_id'] ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['room_number']) ?></td>
                    <td><?= e(fdate($r['check_in_date'])) ?></td><td><?= e(fdate($r['check_out_date'])) ?></td>
                    <td class="text-center"><?= (int)$r['number_of_guests'] ?></td><td><?= booking_badge($r['booking_status']) ?></td>
                    <td class="text-end"><?= e(money($r['total_amount'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        <?php elseif ($type === 'revenue'): ?>
            <thead><tr><th>Month</th><th class="text-center">Paid payments</th><th class="text-end">Revenue</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td><?= e(date('F Y', strtotime($r['month'] . '-01'))) ?></td><td class="text-center"><?= (int)$r['payments'] ?></td><td class="text-end fw-semibold"><?= e(money($r['revenue'])) ?></td></tr>
            <?php endforeach; ?>
            <?php foreach ($byMethod as $m): ?>
                <tr class="table-light"><td colspan="2" class="text-muted">By method: <?= e($m['payment_method']) ?></td><td class="text-end"><?= e(money($m['total'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        <?php elseif ($type === 'customers'): ?>
            <thead><tr><th>Customer</th><th>Contact</th><th class="text-center">Bookings</th><th class="text-end">Booked value</th><th class="text-end">Paid</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td class="fw-semibold"><?= e($r['full_name']) ?></td><td><?= e($r['email']) ?><div class="small text-muted"><?= e($r['phone']) ?></div></td>
                    <td class="text-center"><?= (int)$r['bookings'] ?></td><td class="text-end"><?= e(money($r['booked_value'])) ?></td><td class="text-end fw-semibold"><?= e(money($r['paid'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        <?php elseif ($type === 'rooms'): ?>
            <thead><tr><th>Room</th><th>Type</th><th>Current status</th><th class="text-end">Rate</th><th class="text-center">Nights booked</th><th style="min-width:160px">Occupancy</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $pct = min(100, round(100 * $r['booked_nights'] / max(1, $days), 1)); ?>
                <tr><td class="fw-semibold"><?= e($r['room_number']) ?></td><td><?= e($r['room_type']) ?></td><td><?= status_badge($r['status']) ?></td>
                    <td class="text-end"><?= e(money($r['price_per_night'])) ?></td><td class="text-center"><?= (int)$r['booked_nights'] ?></td>
                    <td><div class="progress" style="height:8px"><div class="progress-bar" style="width:<?= $pct ?>%;background:var(--gold)"></div></div><small class="text-muted"><?= $pct ?>%</small></td></tr>
            <?php endforeach; ?>
            </tbody>
        <?php else: ?>
            <thead><tr><th>#</th><th>Date</th><th>Guest</th><th>Booking</th><th>Method</th><th>Reference</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td>#<?= (int)$r['payment_id'] ?></td><td><?= e(fdate($r['payment_date'], 'd M Y H:i')) ?></td><td><?= e($r['full_name']) ?></td>
                    <td>#<?= (int)$r['booking_id'] ?></td><td><?= e($r['payment_method']) ?></td><td class="small"><?= e($r['transaction_reference']) ?></td>
                    <td><?= status_badge($r['payment_status']) ?></td><td class="text-end fw-semibold"><?= e(money($r['amount'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
        </table>
        <?php if (!$rows): ?><div class="empty-state"><i class="fa-regular fa-folder-open"></i><div>No data for this period.</div></div><?php endif; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
