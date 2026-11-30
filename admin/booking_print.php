<?php
// Printable booking confirmation. Admin/staff (own or unassigned bookings) and the owning customer.
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff', 'customer');
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$b = load_booking($pdo, $id);
$allowed = false;
if ($b) {
    if ($user['role'] === 'customer') $allowed = (int)$b['customer_id'] === (int)$user['profile_id'];
    else $allowed = staff_can_access_booking($b);
}
if (!$allowed) {
    flash('danger', 'Booking not found.');
    redirect(home_for_role($user['role']));
}

$st = $pdo->prepare('SELECT bs.*, s.service_name FROM booking_services bs JOIN services s ON s.service_id = bs.service_id WHERE bs.booking_id = ?');
$st->execute([$id]);
$services = $st->fetchAll();
$n = nights($b['check_in_date'], $b['check_out_date']);
$paid = booking_paid($pdo, $id);
$balance = $b['booking_status'] === 'Cancelled' ? 0 : max(0, (float)$b['total_amount'] - $paid);
$back = $user['role'] === 'customer' ? url('customer/bookings.php') : url('admin/booking_view.php?id=' . $id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Booking confirmation #<?= $id ?> | <?= e(HOTEL_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="container py-3">
    <div class="d-flex justify-content-between no-print" style="max-width:780px;margin:0 auto">
        <a class="btn btn-outline-secondary" href="<?= e($back) ?>"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        <button class="btn btn-navy" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print confirmation</button>
    </div>
    <div class="print-sheet">
        <div class="brandbar d-flex justify-content-between align-items-center">
            <div>
                <h2 class="brand-font mb-0" style="color:var(--navy)"><i class="fa-solid fa-hotel me-2" style="color:var(--gold)"></i><?= e(HOTEL_NAME) ?></h2>
                <small class="text-muted">12 Gulshan Avenue, Dhaka &middot; +880 1700-000000</small>
            </div>
            <div class="text-end">
                <div class="eyebrow">Booking confirmation</div>
                <div class="fw-bold fs-5">#<?= str_pad((string)$id, 5, '0', STR_PAD_LEFT) ?></div>
                <?= booking_badge($b['booking_status']) ?>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-6">
                <div class="text-muted small text-uppercase">Guest</div>
                <div class="fw-semibold"><?= e($b['customer_name']) ?></div>
                <div class="small text-muted"><?= e($b['customer_email']) ?><br><?= e($b['customer_phone']) ?><br><?= e($b['customer_address']) ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="text-muted small text-uppercase">Booked on</div>
                <div class="fw-semibold"><?= e(fdate($b['booking_date'], 'd M Y, H:i')) ?></div>
                <div class="text-muted small text-uppercase mt-2">Guests</div>
                <div class="fw-semibold"><?= (int)$b['number_of_guests'] ?></div>
            </div>
        </div>
        <table class="table table-bordered">
            <tbody>
                <tr><th style="width:30%">Room</th><td><?= e($b['room_number']) ?> &mdash; <?= e($b['room_type']) ?></td></tr>
                <tr><th>Check-in</th><td><?= e(fdate($b['check_in_date'], 'l, d F Y')) ?> (from 14:00)</td></tr>
                <tr><th>Check-out</th><td><?= e(fdate($b['check_out_date'], 'l, d F Y')) ?> (until 12:00)</td></tr>
                <tr><th>Nights</th><td><?= $n ?></td></tr>
            </tbody>
        </table>
        <table class="table">
            <thead><tr><th>Description</th><th class="text-center">Qty</th><th class="text-end">Rate</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
                <tr><td>Room <?= e($b['room_number']) ?> accommodation</td><td class="text-center"><?= $n ?></td><td class="text-end"><?= e(money($b['price_per_night'])) ?></td><td class="text-end"><?= e(money($n * (float)$b['price_per_night'])) ?></td></tr>
                <?php foreach ($services as $s): ?>
                    <tr><td><?= e($s['service_name']) ?></td><td class="text-center"><?= (int)$s['quantity'] ?></td><td class="text-end"><?= e(money($s['service_price'])) ?></td><td class="text-end"><?= e(money($s['subtotal'])) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="3" class="text-end">Total</th><th class="text-end"><?= e(money($b['total_amount'])) ?></th></tr>
                <tr><td colspan="3" class="text-end text-muted">Paid</td><td class="text-end"><?= e(money($paid)) ?></td></tr>
                <tr><th colspan="3" class="text-end">Balance due</th><th class="text-end"><?= e(money($balance)) ?></th></tr>
            </tfoot>
        </table>
        <p class="text-center text-muted small mt-4 mb-0">Please present this confirmation and a valid ID at check-in. We look forward to welcoming you!</p>
    </div>
</div>
</body>
</html>
