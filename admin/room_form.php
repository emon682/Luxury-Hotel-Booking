<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['room_id'] ?? 0);
$editing = $id > 0;
$room = null;
if ($editing) {
    $st = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?');
    $st->execute([$id]);
    $room = $st->fetch();
    if (!$room) {
        flash('danger', 'Room not found.');
        redirect('admin/rooms.php');
    }
}

$errors = [];
$f = [
    'room_number' => $room['room_number'] ?? '', 'room_type' => $room['room_type'] ?? 'Double',
    'price_per_night' => $room['price_per_night'] ?? '', 'capacity' => $room['capacity'] ?? '',
    'status' => $room['status'] ?? 'Available', 'description' => $room['description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);

    if ($f['room_number'] === '' || strlen($f['room_number']) > 20) $errors[] = 'Room number is required (max 20 characters).';
    if ($f['room_type'] === '' || strlen($f['room_type']) > 50) $errors[] = 'Room type is required.';
    if (!is_numeric($f['price_per_night']) || (float)$f['price_per_night'] <= 0 || (float)$f['price_per_night'] > 99999999) $errors[] = 'Price per night must be greater than 0.';
    if (!ctype_digit($f['capacity']) || (int)$f['capacity'] < 1 || (int)$f['capacity'] > 20) $errors[] = 'Capacity must be between 1 and 20.';
    if (!in_array($f['status'], ROOM_STATUSES, true)) $errors[] = 'Invalid status.';
    if ($f['description'] === '') $errors[] = 'Description is required.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM rooms WHERE room_number = ? AND room_id <> ?');
        $chk->execute([$f['room_number'], $id]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'Room number already exists.';
    }
    if (!$errors && $editing && $f['status'] !== 'Occupied') {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'Checked-in'");
        $chk->execute([$id]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'A guest is currently checked in, so the status must stay Occupied.';
    }

    if (!$errors) {
        $price = round((float)$f['price_per_night'], 2);
        if ($editing) {
            $pdo->prepare('UPDATE rooms SET room_number=?, room_type=?, price_per_night=?, capacity=?, status=?, description=? WHERE room_id=?')
                ->execute([$f['room_number'], $f['room_type'], $price, (int)$f['capacity'], $f['status'], $f['description'], $id]);
            flash('success', 'Room updated successfully.');
        } else {
            $pdo->prepare('INSERT INTO rooms (room_number, room_type, price_per_night, capacity, status, description) VALUES (?,?,?,?,?,?)')
                ->execute([$f['room_number'], $f['room_type'], $price, (int)$f['capacity'], $f['status'], $f['description']]);
            flash('success', 'Room added successfully.');
        }
        redirect('admin/rooms.php');
    }
}

$pageTitle = $editing ? 'Edit Room' : 'Add Room';
$active = 'rooms';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:820px">
    <div class="card-header"><?= $editing ? 'Edit room ' . e($room['room_number']) : 'New room' ?></div>
    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="room_id" value="<?= (int)$id ?>">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label required" for="room_number">Room number</label>
                    <input class="form-control" id="room_number" name="room_number" maxlength="20" value="<?= e($f['room_number']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="room_type">Room type</label>
                    <input class="form-control" id="room_type" name="room_type" list="types" maxlength="50" value="<?= e($f['room_type']) ?>" required>
                    <datalist id="types"><?php foreach (ROOM_TYPES as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="status">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <?php foreach (ROOM_STATUSES as $s): ?><option <?= $f['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="price_per_night">Price per night (<?= e(CURRENCY) ?>)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="price_per_night" name="price_per_night" value="<?= e($f['price_per_night']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="capacity">Capacity (guests)</label>
                    <input type="number" min="1" max="20" class="form-control" id="capacity" name="capacity" value="<?= e($f['capacity']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label required" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="4" required><?= e($f['description']) ?></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save room</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/rooms.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
