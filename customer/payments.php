<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$st = $pdo->prepare('SELECT p.*, b.check_in_date, b.check_out_date, r.room_number
    FROM payments p JOIN bookings b ON b.booking_id = p.booking_id JOIN rooms r ON r.room_id = b.room_id
    WHERE b.customer_id = ? ORDER BY p.payment_date DESC, p.payment_id DESC');
$st->execute([$cid]);
$payments = $st->fetchAll();
$totalPaid = 0;
foreach ($payments as $p) if ($p['payment_status'] === 'Paid') $totalPaid += (float)$p['amount'];

$st = $pdo->prepare("SELECT b.booking_id, b.total_amount, r.room_number,
        COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = 'Paid'),0) AS paid
    FROM bookings b JOIN rooms r ON r.room_id = b.room_id
    WHERE b.customer_id = ? AND b.booking_status <> 'Cancelled' ORDER BY b.booking_id DESC");
$st->execute([$cid]);
$due = array_filter($st->fetchAll(), fn($b) => (float)$b['total_amount'] - (float)$b['paid'] > 0.009);

$pageTitle = 'My Payments';
$active = 'payments';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div><div><div class="stat-value"><?= e(money($totalPaid)) ?></div><div class="stat-label">Total paid</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon"><i class="fa-solid fa-receipt"></i></div><div><div class="stat-value"><?= count($payments) ?></div><div class="stat-label">Payment records</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon gold"><i class="fa-solid fa-file-invoice-dollar"></i></div><div><div class="stat-value"><?= count($due) ?></div><div class="stat-label">Bookings with balance</div></div></div></div>
</div>

<?php if ($due): ?>
<div class="alert alert-warning">
    <strong>Outstanding balances:</strong>
    <?php foreach ($due as $b): ?>
        <a class="ms-2" href="<?= e(url('customer/booking_detail.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?> (Room <?= e($b['room_number']) ?>): <?= e(money((float)$b['total_amount'] - (float)$b['paid'])) ?></a>
    <?php endforeach; ?>
    <div class="small mt-1">Payments are recorded by our front desk &mdash; please settle at check-in or check-out.</div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">Payment history</div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Date</th><th>Booking</th><th>Method</th><th>Reference</th><th>Status</th><th class="text-end">Amount</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td class="text-nowrap"><?= e(fdate($p['payment_date'], 'd M Y, H:i')) ?></td>
                    <td><a href="<?= e(url('customer/booking_detail.php?id=' . $p['booking_id'])) ?>">#<?= (int)$p['booking_id'] ?></a> <span class="text-muted small">Room <?= e($p['room_number']) ?></span></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td class="small"><?= e($p['transaction_reference']) ?></td>
                    <td><?= status_badge($p['payment_status']) ?></td>
                    <td class="text-end fw-semibold"><?= e(money($p['amount'])) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-navy" target="_blank" href="<?= e(url('customer/receipt.php?id=' . $p['payment_id'])) ?>"><i class="fa-solid fa-receipt me-1"></i>Receipt</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-receipt"></i><div>No payments yet.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
