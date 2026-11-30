<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM rooms WHERE room_id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    flash('danger', 'Room not found.');
    redirect('rooms.php');
}

$ci = $_GET['check_in'] ?? '';
$co = $_GET['check_out'] ?? '';
$guests = ctype_digit((string)($_GET['guests'] ?? '')) ? (int)$_GET['guests'] : 0;
$datesOk = valid_date($ci) && valid_date($co) && $co > $ci && $ci >= date('Y-m-d');
$free = null;
if ($datesOk) $free = $r['status'] !== 'Maintenance' && room_is_free($pdo, $id, $ci, $co);
$n = $datesOk ? nights($ci, $co) : 0;

$similar = $pdo->prepare("SELECT * FROM rooms WHERE room_id <> ? AND room_type = ? AND status <> 'Maintenance' LIMIT 3");
$similar->execute([$id, $r['room_type']]);
$similar = $similar->fetchAll();

$roomRating = review_stats($pdo, $id);
$roomReviews = latest_reviews($pdo, $id, 6);

$bookQuery = $datesOk ? '&check_in=' . urlencode($ci) . '&check_out=' . urlencode($co) . ($guests ? '&guests=' . $guests : '') : '';
$facilities = room_facilities($r['room_type'], (int)$r['capacity']);

$pageTitle = $r['room_type'] . ' - Room ' . $r['room_number'];
$nav = 'rooms';
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-hero">
    <div class="container">
        <a href="<?= e(url('rooms.php')) ?>" class="text-white-50 small text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i>All rooms</a>
        <h1 class="brand-font mt-2"><?= e($r['room_type']) ?> &middot; Room <?= e($r['room_number']) ?></h1>
        <p class="text-white-50 mb-0"><?= e(room_tagline($r['room_type'])) ?></p>
    </div>
</section>
<section class="section pt-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card overflow-hidden mb-4">
                    <div class="room-media" style="height:380px">
                        <img src="<?= e(room_image($r['room_type'], (string)$r['room_number'])) ?>" alt="<?= e($r['room_type']) ?>, room <?= e($r['room_number']) ?>">
                        <span class="room-tag"><?= e($r['room_type']) ?></span>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                            <h3 class="brand-font mb-0" style="color:var(--navy)"><?= e($r['room_type']) ?><?php if ($roomRating['cnt'] > 0): ?> <small class="fs-6 ms-2"><?= stars_html($roomRating['avg'], true) ?></small><?php endif; ?></h3>
                            <?= status_badge($r['status']) ?>
                        </div>
                        <p class="text-muted"><?= nl2br(e($r['description'])) ?></p>
                        <hr>
                        <h6 class="fw-bold mb-3">Room facilities</h6>
                        <div class="facility-grid">
                            <?php foreach ($facilities as [$icon, $label]): ?>
                                <div class="facility"><i class="fa-solid <?= e($icon) ?>"></i><?= e($label) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center"><span><i class="fa-regular fa-calendar-days me-2"></i>Availability calendar</span><small class="text-muted fw-normal">Next two months</small></div>
                    <div class="card-body">
                        <?= availability_calendar($pdo, $id, 2) ?>
                        <div class="cal-legend">
                            <span><i style="background:#ecfdf3;border:1px solid #abefc6"></i>Available</span>
                            <span><i style="background:#fee4e2;border:1px solid #fda29b"></i>Reserved</span>
                            <span><i style="border:2px solid var(--gold)"></i>Today</span>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span><i class="fa-solid fa-star me-2" style="color:var(--gold)"></i>Guest reviews</span>
                        <?php if ($roomRating['cnt'] > 0): ?>
                            <span><?= stars_html($roomRating['avg'], true) ?> <small class="text-muted fw-normal">(<?= $roomRating['cnt'] ?> review<?= $roomRating['cnt'] > 1 ? 's' : '' ?>)</small></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <?php if (!$roomReviews): ?>
                            <p class="text-muted mb-0">No reviews for this room yet. Guests can leave a review after check-out.</p>
                        <?php else: foreach ($roomReviews as $rv): ?>
                            <div class="review-item">
                                <div class="d-flex justify-content-between flex-wrap gap-1">
                                    <strong><?= e(short_name($rv['full_name'])) ?></strong>
                                    <small class="text-muted"><?= e(fdate($rv['created_at'])) ?></small>
                                </div>
                                <div class="mb-1"><?= stars_html((float)$rv['rating']) ?></div>
                                <?php if ($rv['comment'] !== null && $rv['comment'] !== ''): ?><p class="mb-0 text-muted"><?= nl2br(e($rv['comment'])) ?></p><?php endif; ?>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-4">
                        <h6 class="fw-bold mb-3">Stay information</h6>
                        <div class="row g-3 small text-muted">
                            <div class="col-sm-6"><i class="fa-solid fa-right-to-bracket me-2" style="color:var(--gold)"></i>Check-in from 14:00</div>
                            <div class="col-sm-6"><i class="fa-solid fa-right-from-bracket me-2" style="color:var(--gold)"></i>Check-out until 12:00</div>
                            <div class="col-sm-6"><i class="fa-solid fa-ban me-2" style="color:var(--gold)"></i>Pending or Confirmed bookings can be cancelled before arrival</div>
                            <div class="col-sm-6"><i class="fa-solid fa-credit-card me-2" style="color:var(--gold)"></i>Payment is recorded by our front desk (cash, card or bank transfer)</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card sticky-top" style="top:96px">
                    <div class="card-body p-4">
                        <div class="room-price mb-3" style="font-size:2rem"><?= e(money($r['price_per_night'])) ?> <small>/ night</small></div>
                        <form method="get">
                            <input type="hidden" name="id" value="<?= (int)$id ?>">
                            <div class="mb-2"><label class="form-label" for="r_in">Check-in</label><input id="r_in" type="date" class="form-control" name="check_in" min="<?= date('Y-m-d') ?>" value="<?= e($ci) ?>"></div>
                            <div class="mb-2"><label class="form-label" for="r_out">Check-out</label><input id="r_out" type="date" class="form-control" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($co) ?>"></div>
                            <div class="mb-3"><label class="form-label" for="r_guests">Guests</label><input id="r_guests" type="number" class="form-control" name="guests" min="1" max="<?= (int)$r['capacity'] ?>" value="<?= $guests ?: 1 ?>"></div>
                            <button class="btn btn-outline-navy w-100 mb-2" type="submit" data-no-loading>Check availability</button>
                        </form>
                        <?php if ($datesOk): ?>
                            <?php if ($free): ?>
                                <div class="alert alert-success py-2 small mb-2"><i class="fa-solid fa-circle-check me-1"></i>Available! <?= e(money($n * (float)$r['price_per_night'])) ?> for <?= $n ?> night<?= $n > 1 ? 's' : '' ?>.</div>
                            <?php else: ?>
                                <div class="alert alert-danger py-2 small mb-2"><i class="fa-solid fa-circle-xmark me-1"></i>Not available for those dates.</div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($r['status'] !== 'Maintenance' && $free !== false): ?>
                            <a class="btn btn-gold w-100" href="<?= e(url('customer/book.php?room_id=' . $id . $bookQuery)) ?>"><i class="fa-solid fa-calendar-plus me-2"></i>Book this room</a>
                            <?php if (!is_logged_in()): ?><p class="text-muted small text-center mt-2 mb-0">You'll be asked to log in or register.</p><?php endif; ?>
                        <?php elseif ($r['status'] === 'Maintenance'): ?>
                            <div class="alert alert-warning small mb-0">This room is temporarily unavailable.</div>
                        <?php else: ?>
                            <a class="btn btn-outline-navy w-100" href="<?= e(url('rooms.php?type=' . urlencode($r['room_type']) . $bookQuery)) ?>">See other <?= e($r['room_type']) ?> rooms</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php if ($similar): ?>
        <h4 class="brand-font mt-5 mb-3" style="color:var(--navy)">Similar rooms</h4>
        <div class="row g-4">
            <?php foreach ($similar as $s): ?>
                <div class="col-md-6 col-lg-4"><?php room_card($s, $bookQuery); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
