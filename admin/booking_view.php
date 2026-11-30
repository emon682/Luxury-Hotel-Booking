<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff');
$pdo = db();
$isStaff = $user['role'] === 'staff';

$id = (int)($_GET['id'] ?? $_POST['booking_id'] ?? 0);
$b = load_booking($pdo, $id);
if (!$b || !staff_can_access_booking($b)) {
    flash('danger', 'Booking not found or not accessible.');
    redirect('admin/bookings.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $new = post('new_status');
        if (!in_array($new, allowed_next_statuses($b['booking_status']), true)) {
            flash('danger', 'That status change is not allowed from "' . $b['booking_status'] . '".');
        } elseif ($new === 'Checked-in' && $b['check_in_date'] > date('Y-m-d')) {
            flash('danger', 'Guests cannot be checked in before the check-in date (' . fdate($b['check_in_date']) . ').');
        } elseif ($new === 'Checked-in' && $b['room_status'] === 'Maintenance') {
            flash('danger', 'The room is under maintenance. Change the room first.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('SELECT room_id FROM rooms WHERE room_id = ? FOR UPDATE')->execute([$b['room_id']]);
                if ($new === 'Confirmed' && !room_is_free($pdo, (int)$b['room_id'], $b['check_in_date'], $b['check_out_date'], $id)) {
                    throw new RuntimeException('overlap');
                }
                $upd = $pdo->prepare('UPDATE bookings SET booking_status = ?, staff_id = COALESCE(staff_id, ?) WHERE booking_id = ?');
                $upd->execute([$new, $isStaff ? $user['profile_id'] : null, $id]);
                sync_room_status($pdo, (int)$b['room_id']);
                $pdo->commit();
                $msg = 'Booking status changed to ' . $new . '.';
                if ($new === 'Checked-out') {
                    $due = (float)$b['total_amount'] - booking_paid($pdo, $id);
                    if ($due > 0.009) $msg .= ' Note: an outstanding balance of ' . money($due) . ' remains.';
                }
                flash($new === 'Cancelled' ? 'warning' : 'success', $msg);
            } catch (RuntimeException $ex) {
                $pdo->rollBack();
                flash('danger', 'Cannot confirm: the room is already booked by another active reservation for these dates.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('danger', 'Could not update the booking status.');
            }
        }
    } elseif ($action === 'assign') {
        if ($isStaff) {
            $sid = (int)$user['profile_id'];
        } else {
            $sid = post('staff_id') === '' ? null : (int)post('staff_id');
        }
        if ($isStaff && $b['staff_id'] !== null && (int)$b['staff_id'] !== $sid) {
            flash('danger', 'This booking is assigned to another staff member.');
        } else {
            try {
                $pdo->prepare('UPDATE bookings SET staff_id = ? WHERE booking_id = ?')->execute([$sid, $id]);
                flash('success', $sid ? 'Staff assignment updated.' : 'Booking is now unassigned.');
            } catch (PDOException $ex) {
                flash('danger', 'Invalid staff member.');
            }
        }
    } elseif ($action === 'add_service') {
        $svcId = (int)($_POST['service_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);
        $st = $pdo->prepare('SELECT * FROM services WHERE service_id = ?');
        $st->execute([$svcId]);
        $svc = $st->fetch();
        if (!in_array($b['booking_status'], ['Pending', 'Confirmed', 'Checked-in'], true)) {
            flash('danger', 'Services can only be added to active bookings.');
        } elseif (!$svc || $svc['availability_status'] !== 'Available') {
            flash('danger', 'Please choose an available service.');
        } elseif ($qty < 1 || $qty > 99) {
            flash('danger', 'Quantity must be between 1 and 99.');
        } else {
            try {
                $pdo->beginTransaction();
                $price = (float)$svc['price'];
                $pdo->prepare('INSERT INTO booking_services (booking_id, service_id, quantity, service_price, subtotal) VALUES (?,?,?,?,?)')
                    ->execute([$id, $svcId, $qty, $price, round($price * $qty, 2)]);
                $total = recalc_booking_total($pdo, $id);
                $pdo->commit();
                flash('success', $svc['service_name'] . ' x' . $qty . ' added. New booking total: ' . money($total) . '.');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('danger', 'Could not add the service.');
            }
        }
    } elseif ($action === 'remove_service') {
        if (!in_array($b['booking_status'], ['Pending', 'Confirmed', 'Checked-in'], true)) {
            flash('danger', 'Services can only be changed on active bookings.');
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM booking_services WHERE booking_service_id = ? AND booking_id = ?')
                ->execute([(int)($_POST['booking_service_id'] ?? 0), $id]);
            $total = recalc_booking_total($pdo, $id);
            $pdo->commit();
            flash('success', 'Service removed. New booking total: ' . money($total) . '.');
        }
    }
    redirect('admin/booking_view.php?id=' . $id);
}

$st = $pdo->prepare('SELECT bs.*, s.service_name FROM booking_services bs JOIN services s ON s.service_id = bs.service_id WHERE bs.booking_id = ? ORDER BY bs.booking_service_id');
$st->execute([$id]);
$bookingServices = $st->fetchAll();
$st = $pdo->prepare('SELECT * FROM payments WHERE booking_id = ? ORDER BY payment_date DESC');
$st->execute([$id]);
$payments = $st->fetchAll();
$availableServices = $pdo->query("SELECT * FROM services WHERE availability_status = 'Available' ORDER BY service_name")->fetchAll();
$staffList = $isStaff ? [] : $pdo->query('SELECT staff_id, full_name FROM staff ORDER BY full_name')->fetchAll();

$n = nights($b['check_in_date'], $b['check_out_date']);
$roomCharge = $n * (float)$b['price_per_night'];
$servicesTotal = array_sum(array_column($bookingServices, 'subtotal'));
$paid = booking_paid($pdo, $id);
$balance = $b['booking_status'] === 'Cancelled' ? 0 : max(0, (float)$b['total_amount'] - $paid);
$next = allowed_next_statuses($b['booking_status']);
$active_booking = in_array($b['booking_status'], ['Pending', 'Confirmed', 'Checked-in'], true);

$pageTitle = 'Booking #' . $id;
$active = 'bookings';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3 no-print">
    <a href="<?= e(url('admin/bookings.php')) ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>All bookings</a>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e(url('admin/booking_print.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-navy"><i class="fa-solid fa-print me-2"></i>Print confirmation</a>
        <?php if (in_array($b['booking_status'], ['Pending', 'Confirmed'], true)): ?>
            <a href="<?= e(url('admin/booking_form.php?id=' . $id)) ?>" class="btn btn-outline-primary"><i class="fa-solid fa-pen me-2"></i>Edit</a>
        <?php endif; ?>
        <?php if ($b['booking_status'] !== 'Cancelled'): ?>
            <a href="<?= e(url('admin/payment_form.php?booking_id=' . $id)) ?>" class="btn btn-gold"><i class="fa-solid fa-credit-card me-2"></i>Record payment</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Reservation details</span><?= booking_badge($b['booking_status']) ?>
            </div>
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-6">
                        <dl class="info-grid">
                            <dt>Guest</dt><dd><a href="<?= e(url('admin/customer_view.php?id=' . $b['customer_id'])) ?>"><?= e($b['customer_name']) ?></a><div class="small text-muted"><?= e($b['customer_email']) ?> &middot; <?= e($b['customer_phone']) ?></div></dd>
                            <dt>Room</dt><dd><?= e($b['room_number']) ?> &middot; <?= e($b['room_type']) ?> <span class="text-muted">(<?= e(money($b['price_per_night'])) ?>/night)</span></dd>
                            <dt>Assigned staff</dt><dd><?= $b['staff_name'] ? e($b['staff_name']) : '<span class="text-muted">Unassigned</span>' ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="info-grid">
                            <dt>Stay</dt><dd><?= e(fdate($b['check_in_date'], 'D, d M Y')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'D, d M Y')) ?> <span class="text-muted">(<?= $n ?> night<?= $n > 1 ? 's' : '' ?>)</span></dd>
                            <dt>Guests</dt><dd><?= (int)$b['number_of_guests'] ?> of <?= (int)$b['capacity'] ?> max</dd>
                            <dt>Booked on</dt><dd><?= e(fdate($b['booking_date'], 'd M Y, H:i')) ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Additional services</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Service</th><th class="text-center">Qty</th><th class="text-end">Unit price</th><th class="text-end">Subtotal</th><?php if ($active_booking): ?><th></th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php foreach ($bookingServices as $s): ?>
                        <tr>
                            <td><?= e($s['service_name']) ?></td>
                            <td class="text-center"><?= (int)$s['quantity'] ?></td>
                            <td class="text-end"><?= e(money($s['service_price'])) ?></td>
                            <td class="text-end fw-semibold"><?= e(money($s['subtotal'])) ?></td>
                            <?php if ($active_booking): ?>
                            <td class="text-end">
                                <form method="post" data-confirm="Remove this service from the booking?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_service">
                                    <input type="hidden" name="booking_id" value="<?= $id ?>">
                                    <input type="hidden" name="booking_service_id" value="<?= (int)$s['booking_service_id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                </form>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$bookingServices): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No additional services on this booking.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($active_booking): ?>
            <div class="card-body border-top bg-light">
                <form method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_service">
                    <input type="hidden" name="booking_id" value="<?= $id ?>">
                    <div class="col-md-5">
                        <label class="form-label" for="service_id">Service</label>
                        <select class="form-select" id="service_id" name="service_id" required>
                            <option value="">Select service...</option>
                            <?php foreach ($availableServices as $s): ?>
                                <option value="<?= (int)$s['service_id'] ?>" data-price="<?= e($s['price']) ?>"><?= e($s['service_name']) ?> &mdash; <?= e(money($s['price'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="quantity">Quantity</label>
                        <input type="number" min="1" max="99" value="1" class="form-control" id="quantity" name="quantity" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Subtotal</label>
                        <div class="form-control-plaintext fw-bold" id="svc_subtotal">$0.00</div>
                    </div>
                    <div class="col-md-3 d-grid"><button class="btn btn-navy" type="submit"><i class="fa-solid fa-plus me-2"></i>Add service</button></div>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">Payments</div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Status</th><th class="text-end">Amount</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?= e(fdate($p['payment_date'], 'd M Y, H:i')) ?></td>
                            <td><?= e($p['payment_method']) ?></td>
                            <td class="small"><?= e($p['transaction_reference']) ?></td>
                            <td><?= status_badge($p['payment_status']) ?></td>
                            <td class="text-end fw-semibold"><?= e(money($p['amount'])) ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-navy" target="_blank" href="<?= e(url('admin/receipt.php?id=' . $p['payment_id'])) ?>" title="Receipt"><i class="fa-solid fa-receipt"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$payments): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments recorded yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Billing summary</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Room (<?= $n ?> &times; <?= e(money($b['price_per_night'])) ?>)</span><span><?= e(money($roomCharge)) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Services</span><span><?= e(money($servicesTotal)) ?></span></div>
                <hr>
                <div class="d-flex justify-content-between mb-2 fs-5 fw-bold"><span>Total</span><span><?= e(money($b['total_amount'])) ?></span></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Paid</span><span class="text-success fw-semibold"><?= e(money($paid)) ?></span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Balance due</span><span class="fw-bold <?= $balance > 0 ? 'text-danger' : 'text-success' ?>"><?= e(money($balance)) ?></span></div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Update status</div>
            <div class="card-body">
                <?php if ($next): ?>
                    <div class="d-grid gap-2">
                    <?php foreach ($next as $ns):
                        $cls = $ns === 'Cancelled' ? 'btn-outline-danger' : 'btn-navy';
                        $icons = ['Confirmed' => 'fa-circle-check', 'Checked-in' => 'fa-right-to-bracket', 'Checked-out' => 'fa-right-from-bracket', 'Cancelled' => 'fa-ban']; ?>
                        <form method="post" <?= $ns === 'Cancelled' ? 'data-confirm="Cancel this booking? This cannot be undone."' : '' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="booking_id" value="<?= $id ?>">
                            <input type="hidden" name="new_status" value="<?= e($ns) ?>">
                            <button class="btn <?= $cls ?> w-100" type="submit"><i class="fa-solid <?= e($icons[$ns]) ?> me-2"></i><?= $ns === 'Cancelled' ? 'Cancel booking' : 'Mark as ' . e($ns) ?></button>
                        </form>
                    <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">This booking is <?= e(strtolower($b['booking_status'])) ?> &mdash; no further status changes are possible.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Staff assignment</div>
            <div class="card-body">
                <?php if ($isStaff): ?>
                    <?php if ($b['staff_id'] === null): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="assign">
                            <input type="hidden" name="booking_id" value="<?= $id ?>">
                            <button class="btn btn-outline-navy w-100" type="submit"><i class="fa-solid fa-hand me-2"></i>Assign to me</button>
                        </form>
                    <?php else: ?>
                        <p class="mb-0 text-muted">Assigned to <strong><?= e($b['staff_name']) ?></strong>.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <form method="post" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="assign">
                        <input type="hidden" name="booking_id" value="<?= $id ?>">
                        <select name="staff_id" class="form-select" aria-label="Staff">
                            <option value="">Unassigned</option>
                            <?php foreach ($staffList as $s): ?>
                                <option value="<?= (int)$s['staff_id'] ?>" <?= (int)$b['staff_id'] === (int)$s['staff_id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-navy" type="submit">Save</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
