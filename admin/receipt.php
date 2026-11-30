<?php
// Printable payment receipt. Admin/staff (own or unassigned bookings) and the customer who owns the booking.
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff', 'customer');
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT p.*, b.booking_id, b.customer_id, b.staff_id, b.check_in_date, b.check_out_date, b.total_amount,
        c.full_name, c.email, c.phone, r.room_number, r.room_type
    FROM payments p
    JOIN bookings b ON b.booking_id = p.booking_id
    JOIN customers c ON c.customer_id = b.customer_id
    JOIN rooms r ON r.room_id = b.room_id
    WHERE p.payment_id = ?');
$st->execute([$id]);
$p = $st->fetch();

$allowed = false;
if ($p) {
    if ($user['role'] === 'customer') $allowed = (int)$p['customer_id'] === (int)$user['profile_id'];
    else $allowed = staff_can_access_booking($p);
}
if (!$allowed) {
    flash('danger', 'Receipt not found.');
    redirect(home_for_role($user['role']));
}

$paidTotal = booking_paid($pdo, (int)$p['booking_id']);
$balance = max(0, (float)$p['total_amount'] - $paidTotal);
$back = $user['role'] === 'customer' ? url('customer/payments.php') : url('admin/booking_view.php?id=' . $p['booking_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt #<?= (int)$p['payment_id'] ?> | <?= e(HOTEL_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="container py-3">
    <div class="d-flex justify-content-between no-print" style="max-width:780px;margin:0 auto">
        <a class="btn btn-outline-secondary" href="<?= e($back) ?>"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        <button class="btn btn-navy" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print receipt</button>
    </div>
    <div class="print-sheet">
        <div class="brandbar d-flex justify-content-between align-items-center">
            <div>
                <h2 class="brand-font mb-0" style="color:var(--navy)"><i class="fa-solid fa-hotel me-2" style="color:var(--gold)"></i><?= e(HOTEL_NAME) ?></h2>
                <small class="text-muted">12 Gulshan Avenue, Dhaka &middot; +880 1700-000000</small>
            </div>
            <div class="text-end">
                <div class="eyebrow">Payment receipt</div>
                <div class="fw-bold fs-5">#<?= str_pad((string)$p['payment_id'], 5, '0', STR_PAD_LEFT) ?></div>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-6">
                <div class="text-muted small text-uppercase">Received from</div>
                <div class="fw-semibold"><?= e($p['full_name']) ?></div>
                <div class="small text-muted"><?= e($p['email']) ?><br><?= e($p['phone']) ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="text-muted small text-uppercase">Payment date</div>
                <div class="fw-semibold"><?= e(fdate($p['payment_date'], 'd M Y, H:i')) ?></div>
                <div class="text-muted small text-uppercase mt-2">Status</div>
                <div><?= status_badge($p['payment_status']) ?></div>
            </div>
        </div>
        <table class="table table-bordered">
            <tbody>
                <tr><th style="width:38%">Booking</th><td>#<?= (int)$p['booking_id'] ?> &mdash; Room <?= e($p['room_number']) ?> (<?= e($p['room_type']) ?>)</td></tr>
                <tr><th>Stay</th><td><?= e(fdate($p['check_in_date'])) ?> &rarr; <?= e(fdate($p['check_out_date'])) ?></td></tr>
                <tr><th>Payment method</th><td><?= e($p['payment_method']) ?></td></tr>
                <tr><th>Transaction reference</th><td><?= e($p['transaction_reference']) ?></td></tr>
                <tr><th>Booking total</th><td><?= e(money($p['total_amount'])) ?></td></tr>
                <tr><th>Total paid to date</th><td><?= e(money($paidTotal)) ?></td></tr>
                <tr><th>Balance remaining</th><td><?= e(money($balance)) ?></td></tr>
            </tbody>
        </table>
        <div class="total-box d-flex justify-content-between align-items-center">
            <span class="fw-semibold text-uppercase small">Amount of this payment</span>
            <span class="amount"><?= e(money($p['amount'])) ?></span>
        </div>
        <p class="text-center text-muted small mt-4 mb-0">Thank you for staying with <?= e(HOTEL_NAME) ?>. This is a computer-generated receipt.</p>
    </div>
</div>
</body>
</html>
