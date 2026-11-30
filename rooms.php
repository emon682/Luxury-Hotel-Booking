<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();

$type = $_GET['type'] ?? '';
$ci = $_GET['check_in'] ?? '';
$co = $_GET['check_out'] ?? '';
$guests = ctype_digit((string)($_GET['guests'] ?? '')) ? (int)$_GET['guests'] : 0;
$maxPrice = is_numeric($_GET['max_price'] ?? '') ? (float)$_GET['max_price'] : 0;
$sortOptions = room_sort_options();
$sort = $_GET['sort'] ?? 'price_asc';
if (!isset($sortOptions[$sort])) $sort = 'price_asc';
$datesOk = valid_date($ci) && valid_date($co) && $co > $ci && $ci >= date('Y-m-d');

$sql = "SELECT * FROM rooms WHERE status <> 'Maintenance'";
$params = [];
if (in_array($type, ROOM_TYPES, true)) { $sql .= ' AND room_type = ?'; $params[] = $type; } else { $type = ''; }
if ($guests > 0) { $sql .= ' AND capacity >= ?'; $params[] = $guests; }
if ($maxPrice > 0) { $sql .= ' AND price_per_night <= ?'; $params[] = $maxPrice; }
$sql .= ' ORDER BY ' . $sortOptions[$sort][1]; // whitelisted fragment, never user input
$st = $pdo->prepare($sql);
$st->execute($params);
$rooms = $st->fetchAll();

$dateError = '';
if (($ci !== '' || $co !== '') && !$datesOk) {
    $dateError = 'Please choose valid dates (check-in today or later, check-out after check-in).';
}
if ($datesOk) {
    $rooms = array_values(array_filter($rooms, fn($r) => room_is_free($pdo, (int)$r['room_id'], $ci, $co)));
}
$n = $datesOk ? nights($ci, $co) : 0;

// Query string carried to detail / booking pages when dates were searched
$q = $datesOk ? '&check_in=' . urlencode($ci) . '&check_out=' . urlencode($co) . ($guests ? '&guests=' . $guests : '') : '';

// Link builder for the room-type pills (keeps the other filters)
$pillBase = array_filter(['check_in' => $datesOk ? $ci : '', 'check_out' => $datesOk ? $co : '', 'guests' => $guests ?: '',
                          'max_price' => $maxPrice ?: '', 'sort' => $sort !== 'price_asc' ? $sort : ''], fn($v) => $v !== '');

$pageTitle = 'Rooms & Suites';
$nav = 'rooms';
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-hero">
    <div class="container"><p class="eyebrow mb-1">Accommodation</p><h1 class="brand-font">Rooms &amp; Suites</h1>
        <p class="text-white-50 mb-0">Choose your dates to see only the rooms that are free for your stay.</p></div>
</section>
<section class="section pt-4">
    <div class="container">
        <form method="get" class="card p-3 mb-3" style="margin-top:-2.6rem;position:relative;z-index:4">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2"><label class="form-label" for="f_in">Check-in</label><input id="f_in" type="date" class="form-control" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= e($ci) ?>"></div>
                <div class="col-6 col-md-2"><label class="form-label" for="f_out">Check-out</label><input id="f_out" type="date" class="form-control" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($co) ?>"></div>
                <div class="col-4 col-md-1"><label class="form-label" for="f_guests">Guests</label><input id="f_guests" type="number" class="form-control" name="guests" min="1" max="20" value="<?= $guests ?: '' ?>"></div>
                <div class="col-8 col-md-2"><label class="form-label" for="f_type">Room type</label>
                    <select id="f_type" class="form-select" name="type"><option value="">All types</option>
                        <?php foreach (ROOM_TYPES as $t): ?><option <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-6 col-md-1"><label class="form-label" for="f_price">Max $</label><input id="f_price" type="number" class="form-control" name="max_price" min="0" step="10" placeholder="Any" value="<?= $maxPrice ?: '' ?>"></div>
                <div class="col-6 col-md-2"><label class="form-label" for="f_sort">Sort by</label>
                    <select id="f_sort" class="form-select" name="sort">
                        <?php foreach ($sortOptions as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-12 col-md-2 d-grid"><button class="btn btn-navy" type="submit" data-no-loading><i class="fa-solid fa-magnifying-glass me-2"></i>Search</button></div>
            </div>
            <?php if ($dateError): ?><div class="text-danger small mt-2"><i class="fa-solid fa-circle-exclamation me-1"></i><?= e($dateError) ?></div><?php endif; ?>
        </form>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div class="type-pills">
                <a href="<?= e(url('rooms.php' . ($pillBase ? '?' . http_build_query($pillBase) : ''))) ?>" class="<?= $type === '' ? 'active' : '' ?>">All</a>
                <?php foreach (ROOM_TYPES as $t): ?>
                    <a href="<?= e(url('rooms.php?' . http_build_query($pillBase + ['type' => $t]))) ?>" class="<?= $type === $t ? 'active' : '' ?>"><?= e($t) ?></a>
                <?php endforeach; ?>
            </div>
            <span class="text-muted"><strong><?= count($rooms) ?></strong> room<?= count($rooms) === 1 ? '' : 's' ?> found<?= $datesOk ? ' for ' . e(fdate($ci)) . ' &rarr; ' . e(fdate($co)) . ' (' . $n . ' night' . ($n > 1 ? 's' : '') . ')' : '' ?></span>
        </div>

        <div class="row g-4" data-stagger>
            <?php foreach ($rooms as $r): ?>
                <div class="col-md-6 col-lg-4"><?php room_card($r, $q, $n); ?></div>
            <?php endforeach; ?>
        </div>
        <?php if (!$rooms): ?>
            <div class="card"><div class="empty-state"><i class="fa-solid fa-bed"></i><div class="mb-2">No rooms match your search. Try other dates, fewer filters or a different room type.</div><a href="<?= e(url('rooms.php')) ?>" class="btn btn-outline-navy btn-sm">Clear filters</a></div></div>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
