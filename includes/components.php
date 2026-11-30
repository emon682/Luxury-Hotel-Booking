<?php
/**
 * Reusable UI components (loaded by functions.php).
 */

/**
 * Renders one room card.
 *
 * @param array  $r      row from `rooms`
 * @param string $query  extra query string to carry along, e.g. "&check_in=2026-12-01&check_out=2026-12-04&guests=2"
 * @param int    $nights number of nights when dates were searched (0 = no dates)
 */
function room_card(array $r, string $query = '', int $nights = 0): void
{
    $type = (string)$r['room_type'];
    $detail = url('room.php?id=' . (int)$r['room_id'] . $query);
    $book = url('customer/book.php?room_id=' . (int)$r['room_id'] . $query);
    $fac = array_slice(room_facilities($type), 0, 4);
    $desc = mb_strimwidth((string)$r['description'], 0, 100, '...');
    ?>
    <div class="card room-card">
        <div class="room-media">
            <a href="<?= e($detail) ?>" tabindex="-1"><img src="<?= e(room_image($type, (string)$r['room_number'])) ?>" alt="<?= e($type) ?>, room <?= e($r['room_number']) ?>" loading="lazy"></a>
            <span class="room-tag"><?= e($type) ?></span>
            <?php if ($nights > 0): ?>
                <span class="room-tag right ok"><i class="fa-solid fa-circle-check me-1"></i>Available</span>
            <?php elseif ($r['status'] === 'Occupied'): ?>
                <span class="room-tag right warn">Occupied today</span>
            <?php endif; ?>
            <div class="price-chip"><?= e(money($r['price_per_night'])) ?> <small>/ night</small></div>
        </div>
        <div class="card-body p-4 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <h5 class="brand-font mb-1" style="color:var(--navy)">Room <?= e($r['room_number']) ?></h5>
                <span class="small text-muted text-nowrap"><i class="fa-solid fa-user-group me-1"></i><?= (int)$r['capacity'] ?></span>
            </div>
            <div class="small fw-semibold mb-2" style="color:var(--gold-dark)"><?= e(room_tagline($type)) ?></div>
            <p class="text-muted small flex-grow-1"><?= e($desc) ?></p>
            <div class="mb-3">
                <?php foreach ($fac as [$icon, $label]): ?>
                    <span class="amenity"><i class="fa-solid <?= e($icon) ?>"></i><?= e($label) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center gap-2">
                <div>
                    <?php if ($nights > 0): ?>
                        <div class="room-price" style="font-size:1.1rem"><?= e(money($nights * (float)$r['price_per_night'])) ?></div>
                        <small class="text-muted"><?= $nights ?> night<?= $nights > 1 ? 's' : '' ?> total</small>
                    <?php else: ?>
                        <small class="text-muted d-block">from</small>
                        <div class="room-price" style="font-size:1.1rem"><?= e(money($r['price_per_night'])) ?> <small>/ night</small></div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-1">
                    <a class="btn btn-outline-navy btn-sm" href="<?= e($detail) ?>">Details</a>
                    <a class="btn btn-gold btn-sm" href="<?= e($book) ?>">Book</a>
                </div>
            </div>
        </div>
    </div>
    <?php
}
