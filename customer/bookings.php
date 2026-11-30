<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$status = $_GET['status'] ?? '';
$sql = "SELECT b.*, r.room_number, r.room_type,
        COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = 'Paid'),0) AS paid
    FROM bookings b JOIN rooms r ON r.room_id = b.room_id WHERE b.customer_id = ?";
$params = [$cid];
if (in_array($status, BOOKING_STATUSES, true)) { $sql .= ' AND b.booking_status = ?'; $params[] = $status; }
$sortOptions = [
    'newest' => ['Newest first', 'b.check_in_date DESC, b.booking_id DESC'],
    'oldest' => ['Oldest first', 'b.check_in_date ASC, b.booking_id ASC'],
    'amount' => ['Highest amount', 'b.total_amount DESC, b.booking_id DESC'],
];
$sort = $_GET['sort'] ?? 'newest';
if (!isset($sortOptions[$sort])) $sort = 'newest';
$sql .= ' ORDER BY ' . $sortOptions[$sort][1]; // whitelisted fragment, never user input
$st = $pdo->prepare($sql);
$st->execute($params);
$bookings = $st->fetchAll();

$pageTitle = 'My Bookings';
$active = 'bookings';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="filter-bar d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form method="get" class="d-flex flex-wrap gap-2">
            <select class="form-select w-auto" name="status" onchange="this.form.submit()" aria-label="Filter by status">
                <option value="">All statuses</option>
                <?php foreach (BOOKING_STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <select class="form-select w-auto" name="sort" onchange="this.form.submit()" aria-label="Sort bookings">
                <?php foreach ($sortOptions as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </form>
        <a href="<?= e(url('customer/book.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-calendar-plus me-2"></i>New booking</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Room</th><th>Stay</th><th class="text-center">Guests</th><th>Status</th><th>Payment</th><th class="text-end">Total</th><th class="text-end">Paid</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int)$b['booking_id'] ?></td>
                    <td><?= e($b['room_number']) ?> <span class="text-muted small"><?= e($b['room_type']) ?></span></td>
                    <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M Y')) ?></td>
                    <td class="text-center"><?= (int)$b['number_of_guests'] ?></td>
                    <td><?= booking_badge($b['booking_status']) ?></td>
                    <td><?= payment_badge((float)$b['total_amount'], (float)$b['paid'], $b['booking_status']) ?></td>
                    <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                    <td class="text-end"><?= e(money($b['paid'])) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-navy" href="<?= e(url('customer/booking_detail.php?id=' . $b['booking_id'])) ?>"><i class="fa-solid fa-eye me-1"></i>Details</a>
                        <a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= e(url('customer/booking_print.php?id=' . $b['booking_id'])) ?>" title="Print confirmation"><i class="fa-solid fa-print"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
                <tr><td colspan="9"><div class="empty-state"><i class="fa-regular fa-calendar-xmark"></i><div>No bookings found.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
