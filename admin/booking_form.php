<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff');
$pdo = db();
$isStaff = $user['role'] === 'staff';

$id = (int)($_GET['id'] ?? $_POST['booking_id'] ?? 0);
$editing = $id > 0;
$booking = null;
if ($editing) {
    $booking = load_booking($pdo, $id);
    if (!$booking || !staff_can_access_booking($booking)) {
        flash('danger', 'Booking not found or not accessible.');
        redirect('admin/bookings.php');
    }
    if (!in_array($booking['booking_status'], ['Pending', 'Confirmed'], true)) {
        flash('warning', 'Only Pending or Confirmed bookings can be edited.');
        redirect('admin/booking_view.php?id=' . $id);
    }
}

$customers = $pdo->query('SELECT customer_id, full_name, email FROM customers ORDER BY full_name')->fetchAll();
$rooms = $pdo->query("SELECT room_id, room_number, room_type, price_per_night, capacity, status FROM rooms WHERE status <> 'Maintenance' ORDER BY room_number")->fetchAll();
$staffList = $pdo->query('SELECT staff_id, full_name, position FROM staff ORDER BY full_name')->fetchAll();

$f = [
    'customer_id'   => (string)($booking['customer_id'] ?? ($_GET['customer_id'] ?? '')),
    'room_id'       => (string)($booking['room_id'] ?? ($_GET['room_id'] ?? '')),
    'staff_id'      => (string)($booking['staff_id'] ?? ($isStaff ? $user['profile_id'] : '')),
    'check_in_date' => $booking['check_in_date'] ?? (valid_date($_GET['check_in'] ?? '') ? $_GET['check_in'] : ''),
    'check_out_date'=> $booking['check_out_date'] ?? (valid_date($_GET['check_out'] ?? '') ? $_GET['check_out'] : ''),
    'number_of_guests' => (string)($booking['number_of_guests'] ?? '1'),
    'booking_status'=> $booking['booking_status'] ?? 'Pending',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k, $f[$k]);
    if ($isStaff) $f['staff_id'] = (string)$user['profile_id'];

    $cid = (int)$f['customer_id'];
    $rid = (int)$f['room_id'];
    $guests = (int)$f['number_of_guests'];
    $in = $f['check_in_date'];
    $out = $f['check_out_date'];

    $st = $pdo->prepare('SELECT * FROM customers WHERE customer_id = ?'); $st->execute([$cid]);
    if (!$st->fetch()) $errors[] = 'Please select a valid customer.';
    $st = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?'); $st->execute([$rid]);
    $roomRow = $st->fetch();
    if (!$roomRow) $errors[] = 'Please select a valid room.';
    elseif ($roomRow['status'] === 'Maintenance') $errors[] = 'That room is under maintenance and cannot be booked.';

    if (!valid_date($in) || !valid_date($out)) {
        $errors[] = 'Please enter valid check-in and check-out dates.';
    } else {
        if ($out <= $in) $errors[] = 'Check-out date must be after the check-in date.';
        if (!$editing && $in < date('Y-m-d')) $errors[] = 'Check-in date cannot be in the past.';
        if (nights($in, $out) > 90) $errors[] = 'A single booking cannot exceed 90 nights.';
    }
    if ($guests < 1) $errors[] = 'Number of guests must be at least 1.';
    if ($roomRow && $guests > (int)$roomRow['capacity']) $errors[] = 'Room ' . $roomRow['room_number'] . ' holds at most ' . $roomRow['capacity'] . ' guests.';
    if ($f['staff_id'] !== '') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM staff WHERE staff_id = ?'); $st->execute([(int)$f['staff_id']]);
        if (!(int)$st->fetchColumn()) $errors[] = 'Invalid staff member.';
    }
    if (!$editing && !in_array($f['booking_status'], ['Pending', 'Confirmed'], true)) $errors[] = 'New bookings must start as Pending or Confirmed.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            // Serialise concurrent bookings of the same room, then check for overlaps.
            $pdo->prepare('SELECT room_id FROM rooms WHERE room_id = ? FOR UPDATE')->execute([$rid]);
            if (!room_is_free($pdo, $rid, $in, $out, $id)) {
                $pdo->rollBack();
                $errors[] = 'Room ' . $roomRow['room_number'] . ' is already booked for part of those dates. Choose different dates or another room.';
            } else {
                $staffId = $f['staff_id'] === '' ? null : (int)$f['staff_id'];
                if ($editing) {
                    $pdo->prepare('UPDATE bookings SET customer_id=?, room_id=?, staff_id=?, check_in_date=?, check_out_date=?, number_of_guests=? WHERE booking_id=?')
                        ->execute([$cid, $rid, $staffId, $in, $out, $guests, $id]);
                    $bid = $id;
                } else {
                    $pdo->prepare('INSERT INTO bookings (customer_id, room_id, staff_id, check_in_date, check_out_date, number_of_guests, booking_status, total_amount)
                                   VALUES (?,?,?,?,?,?,?,0)')
                        ->execute([$cid, $rid, $staffId, $in, $out, $guests, $f['booking_status']]);
                    $bid = (int)$pdo->lastInsertId();
                }
                $total = recalc_booking_total($pdo, $bid);
                $pdo->commit();
                flash('success', ($editing ? 'Booking updated' : 'Booking created') . ' successfully. Total: ' . money($total) . '.');
                redirect('admin/booking_view.php?id=' . $bid);
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: the booking could not be saved.';
        }
    }
}

$pageTitle = $editing ? 'Edit Booking #' . $id : 'New Booking';
$active = 'bookings';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><?= $editing ? 'Edit booking #' . $id : 'Create a reservation' ?></div>
            <div class="card-body p-4">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="booking_id" value="<?= (int)$id ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="customer_id">Customer</label>
                            <select class="form-select" id="customer_id" name="customer_id" required>
                                <option value="">Select customer...</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= (int)$c['customer_id'] ?>" <?= (int)$f['customer_id'] === (int)$c['customer_id'] ? 'selected' : '' ?>><?= e($c['full_name']) ?> (<?= e($c['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text"><a href="<?= e(url('admin/customer_form.php')) ?>">Add a new customer</a> first if needed.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="room_id">Room</label>
                            <select class="form-select" id="room_id" name="room_id" required>
                                <option value="">Select room...</option>
                                <?php foreach ($rooms as $r): ?>
                                    <option value="<?= (int)$r['room_id'] ?>" data-price="<?= e($r['price_per_night']) ?>" <?= (int)$f['room_id'] === (int)$r['room_id'] ? 'selected' : '' ?>>
                                        <?= e($r['room_number']) ?> &middot; <?= e($r['room_type']) ?> &middot; <?= e(money($r['price_per_night'])) ?>/night &middot; max <?= (int)$r['capacity'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="check_in">Check-in</label>
                            <input type="date" class="form-control" id="check_in" name="check_in_date" min="<?= $editing ? '' : date('Y-m-d') ?>" value="<?= e($f['check_in_date']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="check_out">Check-out</label>
                            <input type="date" class="form-control" id="check_out" name="check_out_date" value="<?= e($f['check_out_date']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="number_of_guests">Guests</label>
                            <input type="number" min="1" max="20" class="form-control" id="number_of_guests" name="number_of_guests" value="<?= e($f['number_of_guests']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="staff_id">Assigned staff</label>
                            <?php if ($isStaff): ?>
                                <input class="form-control" value="<?= e($user['name']) ?> (you)" disabled>
                            <?php else: ?>
                                <select class="form-select" id="staff_id" name="staff_id">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($staffList as $s): ?>
                                        <option value="<?= (int)$s['staff_id'] ?>" <?= (int)$f['staff_id'] === (int)$s['staff_id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?> &mdash; <?= e($s['position']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        <?php if (!$editing): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="booking_status">Initial status</label>
                            <select class="form-select" id="booking_status" name="booking_status">
                                <option <?= $f['booking_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option <?= $f['booking_status'] === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="total-box mt-4 d-flex justify-content-between align-items-center">
                        <div><div class="text-muted small">Estimated room charge</div><div class="amount" id="estimate">$0.00</div></div>
                        <small class="text-muted text-end">Room availability is verified on save.<br>Services can be added after the booking is created.</small>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i><?= $editing ? 'Update booking' : 'Create booking' ?></button>
                        <a class="btn btn-outline-secondary" href="<?= e(url('admin/bookings.php')) ?>">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
