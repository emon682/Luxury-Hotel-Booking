<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$id = (int)($_GET['id'] ?? $_POST['booking_id'] ?? 0);
$b = load_booking($pdo, $id);
if (!$b || (int)$b['customer_id'] !== $cid) {
    flash('danger', 'Booking not found.');
    redirect('customer/bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'request_service') {
        $svcId = (int)($_POST['service_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM services WHERE service_id = ?');
        $st->execute([$svcId]);
        $svc = $st->fetch();
        if (!in_array($b['booking_status'], ['Pending', 'Confirmed', 'Checked-in'], true)) {
            flash('danger', 'Services can only be requested for active bookings.');
        } elseif (!$svc || $svc['availability_status'] !== 'Available') {
            flash('danger', 'That service is not available right now.');
        } elseif ($qty < 1 || $qty > 20) {
            flash('danger', 'Quantity must be between 1 and 20.');
        } else {
            try {
                $pdo->beginTransaction();
                $price = (float)$svc['price'];
                $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, quantity, service_price, subtotal) VALUES (?,?,?,?,?)')
                    ->execute([$id, $svcId, $qty, $price, round($price * $qty, 2)]);
                $total = recalc_booking_total($pdo, $id);
                $pdo->commit();
                flash('success', $svc['service_name'] . ' x' . $qty . ' added to your booking. New total: ' . money($total) . '.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('danger', 'Could not add the service. Please try again.');
            }
        }
    } elseif ($action === 'review') {
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim((string)($_POST['comment'] ?? ''));
        if ($b['booking_status'] !== 'Checked-out') {
            flash('danger', 'You can review a stay after you have checked out.');
        } elseif ($rating < 1 || $rating > 5) {
            flash('danger', 'Please choose a star rating from 1 to 5.');
        } elseif (mb_strlen($comment) > 1000) {
            flash('danger', 'Your comment is too long (maximum 1000 characters).');
        } elseif (!ensure_reviews_table($pdo)) {
            flash('danger', 'Reviews are not available right now. Please try again later.');
        } else {
            try {
                $pdo->prepare('INSERT INTO reviews (booking_id, customer_id, room_id, rating, comment) VALUES (?,?,?,?,?)')
                    ->execute([$id, $cid, (int)$b['room_id'], $rating, $comment === '' ? null : $comment]);
                flash('success', 'Thank you! Your review has been published.');
            } catch (PDOException $ex) {
                flash('warning', 'You have already reviewed this stay.');
            }
        }
    } elseif ($action === 'cancel') {
        if (!in_array($b['booking_status'], ['Pending', 'Confirmed'], true)) {
            flash('danger', 'Only Pending or Confirmed bookings can be cancelled.');
        } else {
            $pdo->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE booking_id = ? AND customer_id = ?")->execute([$id, $cid]);
            flash('warning', 'Your booking #' . $id . ' has been cancelled.');
        }
    }
    redirect('customer/booking_detail.php?id=' . $id);
}

$st = $pdo->prepare('SELECT bs.*, s.service_name FROM booking_services bs JOIN services s ON s.service_id = bs.service_id WHERE bs.booking_id = ? ORDER BY bs.booking_service_id');
$st->execute([$id]);
$services = $st->fetchAll();
$st = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY payment_date DESC');
$st->execute([$id]);
$payments = $st->fetchAll();
$available = $pdo->query("SELECT * FROM services WHERE availability_status = 'Available' ORDER BY service_name")->fetchAll();

$review = null;
if ($b['booking_status'] === 'Checked-out' && ensure_reviews_table($pdo)) {
    $st = $pdo->prepare('SELECT * FROM reviews WHERE booking_id = ?');
    $st->execute([$id]);
    $review = $st->fetch() ?: null;
}

$n = nights($b['check_in_date'], $b['check_out_date']);
$paid = booking_paid($pdo, $id);
$balance = $b['booking_status'] === 'Cancelled' ? 0 : max(0, (float)$b['total_amount'] - $paid);
$activeBooking = in_array($b['booking_status'], ['Pending', 'Confirmed', 'Checked-in'], true);

$pageTitle = 'Booking #' . $id;
$active = 'bookings';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <a href="<?= e(url('customer/bookings.php')) ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>My bookings</a>
    <div class="d-flex gap-2">
        <a href="<?= e(url('customer/booking_print.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-navy"><i class="fa-solid fa-print me-2"></i>Print confirmation</a>
        <?php if (in_array($b['booking_status'], ['Pending', 'Confirmed'], true)): ?>
            <form method="post" data-confirm="Cancel booking #<?= $id ?>? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <input type="hidden" name="booking_id" value="<?= $id ?>">
                <button class="btn btn-outline-danger" type="submit"><i class="fa-solid fa-ban me-2"></i>Cancel booking</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Reservation</span><?= booking_badge($b['booking_status']) ?></div>
            <div class="card-body p-4">
                <div class="mb-4"><?= booking_stepper($b['booking_status']) ?></div>
                <div class="row">
                    <div class="col-md-6"><dl class="info-grid mb-0">
                        <dt>Room</dt><dd><?= e($b['room_number']) ?> &middot; <?= e($b['room_type']) ?></dd>
                        <dt>Guests</dt><dd><?= (int)$b['number_of_guests'] ?></dd>
                    </dl></div>
                    <div class="col-md-6"><dl class="info-grid mb-0">
                        <dt>Stay</dt><dd><?= e(fdate($b['check_in_date'], 'D, d M Y')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'D, d M Y')) ?> (<?= $n ?> night<?= $n > 1 ? 's' : '' ?>)</dd>
                        <dt>Booked on</dt><dd><?= e(fdate($b['booking_date'], 'd M Y, H:i')) ?></dd>
                    </dl></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Requested services</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Service</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr></thead>
                    <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr><td><?= e($s['service_name']) ?></td><td class="text-center"><?= (int)$s['quantity'] ?></td><td class="text-end"><?= e(money($s['service_price'])) ?></td><td class="text-end fw-semibold"><?= e(money($s['subtotal'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$services): ?><tr><td colspan="4" class="text-center text-muted py-4">No additional services requested.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($activeBooking): ?>
            <div class="card-body border-top bg-light">
                <form method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="request_service">
                    <input type="hidden" name="booking_id" value="<?= $id ?>">
                    <div class="col-md-5">
                        <label class="form-label" for="service_id">Request a service</label>
                        <select class="form-select" id="service_id" name="service_id" required>
                            <option value="">Select service...</option>
                            <?php foreach ($available as $s): ?>
                                <option value="<?= (int)$s['service_id'] ?>" data-price="<?= e($s['price']) ?>"><?= e($s['service_name']) ?> &mdash; <?= e(money($s['price'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2"><label class="form-label" for="quantity">Qty</label><input type="number" class="form-control" id="quantity" name="quantity" min="1" max="20" value="1" required></div>
                    <div class="col-md-2"><label class="form-label">Subtotal</label><div class="form-control-plaintext fw-bold" id="svc_subtotal">$0.00</div></div>
                    <div class="col-md-3 d-grid"><button class="btn btn-navy" type="submit"><i class="fa-solid fa-plus me-2"></i>Add</button></div>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">Payments</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Date</th><th>Method</th><th>Status</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr><td><?= e(fdate($p['payment_date'], 'd M Y, H:i')) ?></td><td><?= e($p['payment_method']) ?></td><td><?= status_badge($p['payment_status']) ?></td>
                            <td class="text-end fw-semibold"><?= e(money($p['amount'])) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-navy" target="_blank" href="<?= e(url('customer/receipt.php?id=' . $p['payment_id'])) ?>"><i class="fa-solid fa-receipt"></i></a></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$payments): ?><tr><td colspan="5" class="text-center text-muted py-4">No payments recorded yet. Payments are taken at the front desk.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if ($b['booking_status'] === 'Checked-out'): ?>
        <div class="card mt-4">
            <div class="card-header"><i class="fa-solid fa-star me-2" style="color:var(--gold)"></i>Your review</div>
            <div class="card-body p-4">
                <?php if ($review): ?>
                    <div class="mb-2"><?= stars_html((float)$review['rating'], true) ?> <small class="text-muted ms-2"><?= e(fdate($review['created_at'])) ?></small></div>
                    <p class="mb-0"><?= $review['comment'] !== null && $review['comment'] !== '' ? nl2br(e($review['comment'])) : '<span class="text-muted">No comment added.</span>' ?></p>
                    <?php if (!(int)$review['is_visible']): ?><div class="small text-muted mt-2"><i class="fa-solid fa-eye-slash me-1"></i>This review is currently hidden from the website.</div><?php endif; ?>
                <?php else: ?>
                    <p class="text-muted">How was your stay in room <?= e($b['room_number']) ?>? Your feedback helps future guests.</p>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="review">
                        <input type="hidden" name="booking_id" value="<?= $id ?>">
                        <div class="star-input mb-3" role="radiogroup" aria-label="Rating">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" required>
                                <label for="star<?= $i ?>" title="<?= $i ?> star<?= $i > 1 ? 's' : '' ?>"><i class="fa-solid fa-star"></i></label>
                            <?php endfor; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="comment">Comment (optional)</label>
                            <textarea class="form-control" id="comment" name="comment" rows="3" maxlength="1000" placeholder="Tell us what you liked or what we can improve"></textarea>
                        </div>
                        <button class="btn btn-gold" type="submit"><i class="fa-solid fa-paper-plane me-2"></i>Submit review</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <div class="card overflow-hidden">
            <img src="<?= e(room_image($b['room_type'], (string)$b['room_number'])) ?>" alt="<?= e($b['room_type']) ?>" style="height:170px;width:100%;object-fit:cover">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Billing summary</span><?= payment_badge((float)$b['total_amount'], $paid, $b['booking_status']) ?></div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Room (<?= $n ?> &times; <?= e(money($b['price_per_night'])) ?>)</span><span><?= e(money($n * (float)$b['price_per_night'])) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Services</span><span><?= e(money(array_sum(array_column($services, 'subtotal')))) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between fs-5 fw-bold mb-2"><span>Total</span><span><?= e(money($b['total_amount'])) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Paid</span><span class="text-success fw-semibold"><?= e(money($paid)) ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Balance due</span><span class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($balance)) ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
