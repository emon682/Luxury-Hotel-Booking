<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$one = fn(string $sql) => (float)$pdo->query($sql)->fetchColumn();
$stats = [
    'customers' => (int)$one('SELECT COUNT(*) FROM customers'),
    'staff'     => (int)$one('SELECT COUNT(*) FROM staff'),
    'rooms'     => (int)$one('SELECT COUNT(*) FROM rooms'),
    'available' => (int)$one("SELECT COUNT(*) FROM rooms WHERE status = 'Available'"),
    'occupied'  => (int)$one("SELECT COUNT(*) FROM rooms WHERE status = 'Occupied'"),
    'bookings'  => (int)$one('SELECT COUNT(*) FROM bookings'),
    'pending'   => (int)$one("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending'"),
    'revenue'   => $one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status = 'Paid'"),
];

$recentBookings = $pdo->query("SELECT b.booking_id, b.check_in_date, b.check_out_date, b.booking_status, b.total_amount,
        c.full_name, r.room_number
    FROM bookings b JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
    ORDER BY b.booking_date DESC, b.booking_id DESC LIMIT 6")->fetchAll();

$recentPayments = $pdo->query("SELECT p.payment_id, p.booking_id, p.amount, p.payment_method, p.payment_status, p.payment_date, c.full_name
    FROM payments p JOIN bookings b ON b.booking_id = p.booking_id JOIN customers c ON c.customer_id = b.customer_id
    ORDER BY p.payment_date DESC, p.payment_id DESC LIMIT 6")->fetchAll();

// Monthly revenue: last 6 months (including current), zero-filled
$rev = [];
for ($i = 5; $i >= 0; $i--) {
    $rev[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
}
$st = $pdo->prepare("SELECT DATE_FORMAT(payment_date, '%Y-%m') ym, SUM(amount) total
    FROM payments WHERE payment_status = 'Paid' AND payment_date >= ?
    GROUP BY ym");
$st->execute([date('Y-m-01', strtotime('first day of -5 month'))]);
foreach ($st as $r) {
    if (isset($rev[$r['ym']])) $rev[$r['ym']] = (float)$r['total'];
}
$revLabels = array_map(fn($ym) => date('M Y', strtotime($ym . '-01')), array_keys($rev));
$revValues = array_values($rev);

$statusCounts = array_fill_keys(BOOKING_STATUSES, 0);
foreach ($pdo->query('SELECT booking_status, COUNT(*) n FROM bookings GROUP BY booking_status') as $r) {
    $statusCounts[$r['booking_status']] = (int)$r['n'];
}

$pageTitle = 'Admin Dashboard';
$active = 'dashboard';
$extraScripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("revChart"), {
    type: "bar",
    data: { labels: ' . json_encode($revLabels) . ',
        datasets: [{ label: "Revenue ($)", data: ' . json_encode($revValues) . ',
            backgroundColor: "#c9a14a", borderRadius: 8, maxBarThickness: 46 }] },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, grid: { color: "#eef1f6" }, ticks: { callback: v => "$" + v } }, x: { grid: { display: false } } } }
});
new Chart(document.getElementById("statusChart"), {
    type: "doughnut",
    data: { labels: ' . json_encode(array_keys($statusCounts)) . ',
        datasets: [{ data: ' . json_encode(array_values($statusCounts)) . ',
            backgroundColor: ["#f5b942", "#1d3c6b", "#12b76a", "#98a2b3", "#f04438"], borderWidth: 0 }] },
    options: { maintainAspectRatio: false, cutout: "62%", plugins: { legend: { position: "bottom" } } }
});
</script>';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Customers', $stats['customers'], 'fa-users', ''],
        ['Total Staff', $stats['staff'], 'fa-user-tie', 'blue'],
        ['Total Rooms', $stats['rooms'], 'fa-door-open', ''],
        ['Available Rooms', $stats['available'], 'fa-circle-check', 'green'],
        ['Occupied Rooms', $stats['occupied'], 'fa-bed', 'red'],
        ['Total Bookings', $stats['bookings'], 'fa-calendar-check', 'blue'],
        ['Pending Bookings', $stats['pending'], 'fa-hourglass-half', 'gold'],
        ['Total Revenue', money($stats['revenue']), 'fa-sack-dollar', 'gold'],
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

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-chart-column me-2 text-warning"></i>Monthly Revenue (last 6 months)</div>
            <div class="card-body"><div class="chart-wrap"><canvas id="revChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="fa-solid fa-chart-pie me-2 text-warning"></i>Booking Statistics</div>
            <div class="card-body"><div class="chart-wrap"><canvas id="statusChart"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Bookings</span>
                <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-sm btn-outline-navy">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentBookings as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                            <td><?= e($b['full_name']) ?></td>
                            <td><?= e($b['room_number']) ?></td>
                            <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M')) ?></td>
                            <td><?= booking_badge($b['booking_status']) ?></td>
                            <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Payments</span>
                <a href="<?= e(url('admin/payments.php')) ?>" class="btn btn-sm btn-outline-navy">View all</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Guest</th><th>Method</th><th>Status</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentPayments as $p): ?>
                        <tr>
                            <td><?= e($p['full_name']) ?><div class="small text-muted"><?= e(fdate($p['payment_date'])) ?></div></td>
                            <td><?= e($p['payment_method']) ?></td>
                            <td><?= status_badge($p['payment_status']) ?></td>
                            <td class="text-end fw-semibold"><?= e(money($p['amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
