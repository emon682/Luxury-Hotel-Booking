<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['room_id'] ?? 0);

    if ($action === 'delete') {
        require_role('admin');
        try {
            $pdo->prepare('DELETE FROM rooms WHERE room_id = ?')->execute([$id]);
            flash('success', 'Room deleted successfully.');
        } catch (PDOException $ex) {
            flash('danger', 'This room has booking records and cannot be deleted. Set it to Maintenance instead.');
        }
    } elseif ($action === 'status') {
        $new = post('status');
        if (!in_array($new, ROOM_STATUSES, true)) {
            flash('danger', 'Invalid room status.');
        } else {
            $st = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status = 'Checked-in'");
            $st->execute([$id]);
            if ($new !== 'Occupied' && (int)$st->fetchColumn() > 0) {
                flash('warning', 'A guest is currently checked in to this room. Check them out first.');
            } else {
                $pdo->prepare('UPDATE rooms SET status = ? WHERE room_id = ?')->execute([$new, $id]);
                flash('success', 'Room status updated.');
            }
        }
    }
    redirect('admin/rooms.php?' . http_build_query(array_filter([
        'q' => $_POST['q'] ?? '', 'type' => $_POST['type'] ?? '', 'status_f' => $_POST['status_f'] ?? '',
    ])));
}

$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? '';
$statusF = $_GET['status_f'] ?? '';
$ci = $_GET['check_in'] ?? '';
$co = $_GET['check_out'] ?? '';
$checkDates = valid_date($ci) && valid_date($co) && $co > $ci;

$sql = 'SELECT * FROM rooms WHERE 1=1';
$params = [];
if ($q !== '') { $sql .= ' AND (room_number LIKE ? OR description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if (in_array($type, ROOM_TYPES, true)) { $sql .= ' AND room_type = ?'; $params[] = $type; }
if (in_array($statusF, ROOM_STATUSES, true)) { $sql .= ' AND status = ?'; $params[] = $statusF; }
$sortOptions = [
    'number'     => ['Room number', 'room_number ASC'],
    'price_asc'  => ['Price: low to high', 'price_per_night ASC, room_number ASC'],
    'price_desc' => ['Price: high to low', 'price_per_night DESC, room_number ASC'],
    'capacity'   => ['Capacity', 'capacity DESC, room_number ASC'],
];
$sort = $_GET['sort'] ?? 'number';
if (!isset($sortOptions[$sort])) $sort = 'number';
$sql .= ' ORDER BY ' . $sortOptions[$sort][1]; // whitelisted fragment, never user input
$st = $pdo->prepare($sql);
$st->execute($params);
$rooms = $st->fetchAll();

$availability = [];
if ($checkDates) {
    foreach ($rooms as $r) {
        $availability[$r['room_id']] = $r['status'] !== 'Maintenance' && room_is_free($pdo, (int)$r['room_id'], $ci, $co);
    }
}

$pageTitle = is_admin() ? 'Rooms' : 'Rooms & Availability';
$active = 'rooms';
include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="search" class="form-control" name="q" placeholder="Room no. / description" value="<?= e($q) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Type</label>
                <select class="form-select" name="type">
                    <option value="">All types</option>
                    <?php foreach (ROOM_TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status_f">
                    <option value="">All statuses</option>
                    <?php foreach (ROOM_STATUSES as $s): ?><option <?= $statusF === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Check-in</label>
                <input type="date" class="form-control" name="check_in" value="<?= e($ci) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Check-out</label>
                <input type="date" class="form-control" name="check_out" value="<?= e($co) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Sort by</label>
                <select class="form-select" name="sort">
                    <?php foreach ($sortOptions as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 d-grid"><button class="btn btn-navy" type="submit" title="Apply filters"><i class="fa-solid fa-filter"></i></button></div>
        </form>
        <?php if (($ci !== '' || $co !== '') && !$checkDates): ?>
            <div class="text-danger small mt-2">Enter both dates, with check-out after check-in, to check availability.</div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="filter-bar d-flex justify-content-between align-items-center">
        <span class="text-muted small"><?= count($rooms) ?> room(s) shown<?= $checkDates ? ' &middot; availability for ' . e(fdate($ci)) . ' &rarr; ' . e(fdate($co)) : '' ?></span>
        <?php if (is_admin()): ?>
            <a href="<?= e(url('admin/room_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-plus me-2"></i>Add Room</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Room</th><th>Type</th><th>Capacity</th><th>Price / night</th><th>Status</th><?php if ($checkDates): ?><th>For selected dates</th><?php endif; ?><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rooms as $r): ?>
                <tr>
                    <td class="fw-semibold"><div class="d-flex align-items-center gap-3">
                        <img src="<?= e(room_image($r['room_type'], (string)$r['room_number'])) ?>" alt="" loading="lazy" style="width:68px;height:46px;object-fit:cover;border-radius:8px">
                        <div><?= e($r['room_number']) ?>
                        <div class="small text-muted fw-normal" style="max-width:320px"><?= e(mb_strimwidth($r['description'], 0, 80, '...')) ?></div></div></div></td>
                    <td><?= e($r['room_type']) ?></td>
                    <td><i class="fa-solid fa-user-group text-muted me-1"></i><?= (int)$r['capacity'] ?></td>
                    <td class="fw-semibold"><?= e(money($r['price_per_night'])) ?></td>
                    <td>
                        <form method="post" class="d-flex gap-1" style="min-width:170px">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                            <input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="status_f" value="<?= e($statusF) ?>">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Room status">
                                <?php foreach (ROOM_STATUSES as $s): ?><option <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <?php if ($checkDates): ?>
                        <td><?= $availability[$r['room_id']]
                            ? '<span class="badge bg-success">Free</span>'
                            : '<span class="badge bg-danger">Not available</span>' ?></td>
                    <?php endif; ?>
                    <td class="text-end text-nowrap">
                        <?php if ($r['status'] !== 'Maintenance'): ?>
                            <a class="btn btn-sm btn-outline-navy" title="Book this room" href="<?= e(url('admin/booking_form.php?room_id=' . $r['room_id'] . ($checkDates ? '&check_in=' . $ci . '&check_out=' . $co : ''))) ?>"><i class="fa-solid fa-calendar-plus"></i></a>
                        <?php endif; ?>
                        <?php if (is_admin()): ?>
                            <a class="btn btn-sm btn-outline-primary" title="Edit" href="<?= e(url('admin/room_form.php?id=' . $r['room_id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                            <form method="post" class="d-inline" data-confirm="Delete room <?= e($r['room_number']) ?>?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rooms): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-bed"></i><div>No rooms match your filters.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
