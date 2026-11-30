<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$rooms = $pdo->query("SELECT room_id, room_number, room_type, price_per_night, capacity FROM rooms WHERE status <> 'Maintenance' ORDER BY price_per_night, room_number")->fetchAll();

$f = [
    'room_id' => (string)($_GET['room_id'] ?? ''),
    'check_in_date' => valid_date($_GET['check_in'] ?? '') ? $_GET['check_in'] : '',
    'check_out_date' => valid_date($_GET['check_out'] ?? '') ? $_GET['check_out'] : '',
    'number_of_guests' => ctype_digit((string)($_GET['guests'] ?? '')) && (int)$_GET['guests'] > 0 ? (string)(int)$_GET['guests'] : '1',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    $rid = (int)$f['room_id'];
    $in = $f['check_in_date'];
    $out = $f['check_out_date'];
    $guests = (int)$f['number_of_guests'];

    $st = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?');
    $st->execute([$rid]);
    $room = $st->fetch();
    if (!$room) $errors[] = 'Please select a room.';
    elseif ($room['status'] === 'Maintenance') $errors[] = 'That room is not available for booking.';

    if (!valid_date($in) || !valid_date($out)) {
        $errors[] = 'Please choose valid check-in and check-out dates.';
    } else {
        if ($in < date('Y-m-d')) $errors[] = 'Check-in date cannot be in the past.';
        if ($out <= $in) $errors[] = 'Check-out must be after check-in.';
        elseif (nights($in, $out) > 30) $errors[] = 'Online bookings are limited to 30 nights. Please contact us for longer stays.';
    }
    if ($guests < 1) $errors[] = 'At least one guest is required.';
    if ($room && $guests > (int)$room['capacity']) $errors[] = 'Room ' . $room['room_number'] . ' accommodates up to ' . $room['capacity'] . ' guests.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare('SELECT room_id FROM rooms WHERE room_id = ? FOR UPDATE')->execute([$rid]);
            if (!room_is_free($pdo, $rid, $in, $out)) {
                $pdo->rollBack();
                $errors[] = 'Sorry, room ' . $room['room_number'] . ' is already reserved for part of those dates. Please try other dates or another room.';
            } else {
                $pdo->prepare("INSERT INTO bookings (customer_id, room_id, staff_id, check_in_date, check_out_date, number_of_guests, booking_status, total_amount)
                               VALUES (?, ?, NULL, ?, ?, ?, 'Pending', 0)")
                    ->execute([$cid, $rid, $in, $out, $guests]);
                $bid = (int)$pdo->lastInsertId();
                $total = recalc_booking_total($pdo, $bid);
                $pdo->commit();
                flash('success', 'Reservation request #' . $bid . ' received (total ' . money($total) . '). Our team will confirm it shortly.');
                redirect('customer/booking_detail.php?id=' . $bid);
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'We could not save your reservation. Please try again.';
        }
    }
}

$pageTitle = 'Book a Room';
$active = 'book';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Reservation details</div>
            <div class="card-body p-4">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label required" for="room_id">Room</label>
                            <select class="form-select" id="room_id" name="room_id" required>
                                <option value="">Select a room...</option>
                                <?php foreach ($rooms as $r): ?>
                                    <option value="<?= (int)$r['room_id'] ?>" data-price="<?= e($r['price_per_night']) ?>" data-img="<?= e(room_image($r['room_type'], (string)$r['room_number'])) ?>" <?= (int)$f['room_id'] === (int)$r['room_id'] ? 'selected' : '' ?>>
                                        <?= e($r['room_type']) ?> &middot; Room <?= e($r['room_number']) ?> &middot; <?= e(money($r['price_per_night'])) ?>/night &middot; up to <?= (int)$r['capacity'] ?> guests
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="check_in">Check-in</label>
                            <input type="date" class="form-control" id="check_in" name="check_in_date" min="<?= date('Y-m-d') ?>" value="<?= e($f['check_in_date']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="check_out">Check-out</label>
                            <input type="date" class="form-control" id="check_out" name="check_out_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($f['check_out_date']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label required" for="number_of_guests">Guests</label>
                            <input type="number" min="1" max="20" class="form-control" id="number_of_guests" name="number_of_guests" value="<?= e($f['number_of_guests']) ?>" required>
                        </div>
                    </div>
                    <div class="total-box mt-4">
                        <div class="text-muted small">Estimated room charge</div>
                        <div class="amount" id="estimate">$0.00</div>
                    </div>
                    <button class="btn btn-gold btn-lg mt-4" type="submit"><i class="fa-solid fa-check me-2"></i>Confirm reservation request</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card overflow-hidden">
            <img id="room_preview" src="<?= e(url('assets/img/rooms/double.svg')) ?>" alt="Selected room preview" style="height:200px;width:100%;object-fit:cover">
            <div class="card-body p-4">
                <h5 class="brand-font" style="color:var(--navy)">Good to know</h5>
                <ul class="text-muted ps-3 mb-0">
                    <li class="mb-2">Your request is saved as <strong>Pending</strong> until our team confirms it.</li>
                    <li class="mb-2">Check-in from 14:00, check-out until 12:00.</li>
                    <li class="mb-2">Add spa, laundry, airport pickup and more from your booking page after reserving.</li>
                    <li>You can cancel a Pending or Confirmed booking at any time before arrival.</li>
                </ul>
                <hr>
                <a href="<?= e(url('rooms.php')) ?>" class="btn btn-outline-navy w-100">Browse rooms &amp; availability</a>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
