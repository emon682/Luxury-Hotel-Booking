<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff');
$pdo = db();
$isStaff = $user['role'] === 'staff';

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
// Staff see their assigned bookings plus unassigned ones; "scope=all" is not offered to staff.
$mineOnly = $isStaff && (($_GET['scope'] ?? 'mine') === 'mine');

$sql = 'SELECT b.*, c.full_name, r.room_number, r.room_type, s.full_name AS staff_name,
            COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = \'Paid\'),0) AS paid
        FROM bookings b
        JOIN customers c ON c.customer_id = b.customer_id
        JOIN rooms r ON r.room_id = b.room_id
        LEFT JOIN staff s ON s.staff_id = b.staff_id
        WHERE 1=1';
$params = [];
if ($isStaff) {
    if ($mineOnly) { $sql .= ' AND b.staff_id = ?'; $params[] = $user['profile_id']; }
    else { $sql .= ' AND (b.staff_id = ? OR b.staff_id IS NULL)'; $params[] = $user['profile_id']; }
}
if ($q !== '') {
    $sql .= ' AND (c.full_name LIKE ? OR r.room_number LIKE ? OR b.booking_id = ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = ctype_digit($q) ? (int)$q : 0;
}
if (in_array($status, BOOKING_STATUSES, true)) { $sql .= ' AND b.booking_status = ?'; $params[] = $status; }
if (valid_date($from)) { $sql .= ' AND b.check_in_date >= ?'; $params[] = $from; }
if (valid_date($to)) { $sql .= ' AND b.check_in_date <= ?'; $params[] = $to; }
$sortOptions = [
    'checkin_desc' => ['Check-in: newest first', 'b.check_in_date DESC, b.booking_id DESC'],
    'checkin_asc'  => ['Check-in: oldest first', 'b.check_in_date ASC, b.booking_id ASC'],
    'booked_desc'  => ['Recently booked', 'b.booking_date DESC, b.booking_id DESC'],
    'amount_desc'  => ['Amount: high to low', 'b.total_amount DESC, b.booking_id DESC'],
    'amount_asc'   => ['Amount: low to high', 'b.total_amount ASC, b.booking_id DESC'],
];
$sort = $_GET['sort'] ?? 'checkin_desc';
if (!isset($sortOptions[$sort])) $sort = 'checkin_desc';
$sql .= ' ORDER BY ' . $sortOptions[$sort][1]; // whitelisted fragment, never user input
$st = $pdo->prepare($sql);
$st->execute($params);
$bookings = $st->fetchAll();

$pageTitle = 'Bookings';
$active = 'bookings';
include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="search" class="form-control" name="q" placeholder="Guest, room no. or booking #" value="<?= e($q) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">All</option>
                    <?php foreach (BOOKING_STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Check-in from</label>
                <input type="date" class="form-control" name="from" value="<?= e($from) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Check-in to</label>
                <input type="date" class="form-control" name="to" value="<?= e($to) ?>">
            </div>
            <?php if ($isStaff): ?>
                <div class="col-6 col-md-2">
                    <label class="form-label">Scope</label>
                    <select class="form-select" name="scope">
                        <option value="mine" <?= $mineOnly ? 'selected' : '' ?>>Assigned to me</option>
                        <option value="open" <?= !$mineOnly ? 'selected' : '' ?>>Mine + unassigned</option>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-6 col-md-2">
                <label class="form-label">Sort by</label>
                <select class="form-select" name="sort">
                    <?php foreach ($sortOptions as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-grid"><button class="btn btn-navy" type="submit" title="Apply filters"><i class="fa-solid fa-filter"></i></button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="filter-bar d-flex justify-content-between align-items-center">
        <span class="text-muted small"><?= count($bookings) ?> booking(s)</span>
        <a href="<?= e(url('admin/booking_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-plus me-2"></i>New Booking</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Stay</th><th class="text-center">Guests</th><th>Status</th><th>Staff</th><th class="text-end">Total</th><th class="text-end">Balance</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($bookings as $b):
                $balance = max(0, (float)$b['total_amount'] - (float)$b['paid']);
                if ($b['booking_status'] === 'Cancelled') $balance = 0; ?>
                <tr>
                    <td><a class="fw-semibold" href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                    <td><?= e($b['full_name']) ?></td>
                    <td><?= e($b['room_number']) ?> <span class="text-muted small"><?= e($b['room_type']) ?></span></td>
                    <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M Y')) ?></td>
                    <td class="text-center"><?= (int)$b['number_of_guests'] ?></td>
                    <td><?= booking_badge($b['booking_status']) ?><div class="mt-1"><?= payment_badge((float)$b['total_amount'], (float)$b['paid'], $b['booking_status']) ?></div></td>
                    <td><?= $b['staff_name'] ? e($b['staff_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                    <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                    <td class="text-end <?= $balance > 0 ? 'text-danger fw-semibold' : 'text-success' ?>"><?= e(money($balance)) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-navy" title="View" href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>"><i class="fa-solid fa-eye"></i></a>
                        <?php if (in_array($b['booking_status'], ['Pending', 'Confirmed'], true)): ?>
                            <a class="btn btn-sm btn-outline-primary" title="Edit" href="<?= e(url('admin/booking_form.php?id=' . $b['booking_id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
                <tr><td colspan="10"><div class="empty-state"><i class="fa-regular fa-calendar-xmark"></i><div>No bookings match your filters.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
