<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();

$featured = $pdo->query("SELECT * FROM rooms WHERE status <> 'Maintenance' ORDER BY price_per_night DESC LIMIT 3")->fetchAll();
$services = $pdo->query("SELECT * FROM services WHERE availability_status = 'Available' ORDER BY price DESC LIMIT 4")->fetchAll();

// Live numbers for the stats strip (read-only queries on existing tables)
$roomCount = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
$typeCount = (int)$pdo->query("SELECT COUNT(DISTINCT room_type) FROM rooms")->fetchColumn();
$serviceCount = (int)$pdo->query("SELECT COUNT(*) FROM services WHERE availability_status = 'Available'")->fetchColumn();
$guestCount = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();

$hotelRating = review_stats($pdo);
$homeReviews = latest_reviews($pdo, 0, 3);

$pageTitle = 'Luxury Hotel & Online Booking';
$nav = 'home';
include __DIR__ . '/includes/public_header.php';
?>
<section class="hero">
    <div class="hero-bg" aria-hidden="true"></div>
    <div class="hero-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div>
    <div class="container">
        <div class="row">
            <div class="col-lg-8 col-xl-7">
                <p class="eyebrow reveal">Welcome to <?= e(HOTEL_NAME) ?></p>
                <h1 class="brand-font mb-4 reveal" style="--d:.1s">Where every stay becomes a <em>story</em> worth telling.</h1>
                <p class="lead text-white-50 mb-4 reveal" style="max-width:560px;--d:.2s">Elegant rooms, attentive service and a prime city location &mdash; book directly and enjoy the best rates.</p>
                <div class="reveal" style="--d:.3s">
                    <a href="<?= e(url('rooms.php')) ?>" class="btn btn-gold btn-lg me-2 px-4">Explore rooms</a>
                    <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-light btn-lg px-4">Our services</a>
                </div>
                <div class="hero-badges reveal" style="--d:.4s">
                    <span><i class="fa-solid fa-wifi"></i>Free high-speed Wi-Fi</span>
                    <span><i class="fa-solid fa-bell-concierge"></i>24/7 front desk</span>
                    <span><i class="fa-solid fa-tag"></i>Best rate when you book direct</span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <form class="search-panel reveal" method="get" action="<?= e(url('rooms.php')) ?>">
        <div class="row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label" for="s_in">Check-in</label><input id="s_in" type="date" class="form-control form-control-lg" name="check_in" min="<?= date('Y-m-d') ?>" required></div>
            <div class="col-md-3"><label class="form-label" for="s_out">Check-out</label><input id="s_out" type="date" class="form-control form-control-lg" name="check_out" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
            <div class="col-md-3"><label class="form-label" for="s_guests">Guests</label><input id="s_guests" type="number" class="form-control form-control-lg" name="guests" min="1" max="20" value="2"></div>
            <div class="col-md-3 d-grid"><button class="btn btn-gold btn-lg" type="submit" data-no-loading><i class="fa-solid fa-magnifying-glass me-2"></i>Check availability</button></div>
        </div>
    </form>
</div>

<section class="section">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <p class="eyebrow mb-1">Accommodation</p>
            <h2 class="section-title brand-font">Featured rooms &amp; suites</h2>
            <div class="gold-line"></div>
        </div>
        <div class="row g-4" data-stagger>
            <?php foreach ($featured as $r): ?>
                <div class="col-md-6 col-lg-4"><?php room_card($r); ?></div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5"><a href="<?= e(url('rooms.php')) ?>" class="btn btn-navy btn-lg px-4">See all rooms</a></div>
    </div>
</section>

<section class="stats-strip">
    <div class="container">
        <div class="row g-4 text-center" data-stagger>
            <div class="col-6 col-lg-3"><div class="num" data-count="<?= $roomCount ?>">0</div><div class="lbl">Rooms &amp; suites</div></div>
            <div class="col-6 col-lg-3"><div class="num" data-count="<?= $typeCount ?>">0</div><div class="lbl">Room categories</div></div>
            <div class="col-6 col-lg-3"><div class="num" data-count="<?= $serviceCount ?>">0</div><div class="lbl">Guest services</div></div>
            <div class="col-6 col-lg-3"><div class="num" data-count="<?= $guestCount ?>" data-suffix="+">0</div><div class="lbl">Registered guests</div></div>
        </div>
    </div>
</section>

<section class="section" style="background:#fff">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6 reveal">
                <div class="split-media"><img src="<?= e(url('assets/img/lobby.svg')) ?>" alt="The Grand Crest lobby" loading="lazy"></div>
            </div>
            <div class="col-lg-6 reveal" style="--d:.15s">
                <p class="eyebrow mb-1">Why choose us</p>
                <h2 class="section-title brand-font">Comfort in every detail</h2>
                <div class="gold-line"></div>
                <div class="row g-3">
                    <?php foreach ([
                        ['fa-shield-heart', 'Warm hospitality', 'A dedicated team available around the clock.'],
                        ['fa-location-dot', 'Prime location', 'Minutes from business districts and dining.'],
                        ['fa-utensils', 'Fine dining', 'Chef-crafted menus and in-room service.'],
                        ['fa-spa', 'Spa & wellness', 'Signature treatments at our Serenity Spa.'],
                    ] as [$icon, $title, $text]): ?>
                        <div class="col-sm-6">
                            <div class="d-flex gap-3">
                                <div class="feature-icon m-0 flex-shrink-0" style="width:50px;height:50px;font-size:1.1rem"><i class="fa-solid <?= e($icon) ?>"></i></div>
                                <div><h6 class="fw-bold mb-1"><?= e($title) ?></h6><p class="text-muted small mb-0"><?= e($text) ?></p></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <p class="eyebrow mb-1">Experiences</p>
            <h2 class="section-title brand-font">Beyond the room</h2>
            <div class="gold-line"></div>
        </div>
        <div class="row g-4" data-stagger>
            <div class="col-md-4"><a class="experience text-decoration-none" href="<?= e(url('services.php')) ?>"><img src="<?= e(url('assets/img/dining.svg')) ?>" alt="Restaurant" loading="lazy"><div class="txt"><h4 class="brand-font mb-1">Crest Restaurant</h4><span class="small text-white-50">Chef tasting menus and 24-hour room service</span></div></a></div>
            <div class="col-md-4"><a class="experience text-decoration-none" href="<?= e(url('services.php')) ?>"><img src="<?= e(url('assets/img/spa.svg')) ?>" alt="Spa" loading="lazy"><div class="txt"><h4 class="brand-font mb-1">Serenity Spa</h4><span class="small text-white-50">Sixty-minute signature massages</span></div></a></div>
            <div class="col-md-4"><a class="experience text-decoration-none" href="<?= e(url('rooms.php?type=Suite')) ?>"><img src="<?= e(url('assets/img/rooms/suite.svg')) ?>" alt="Suites" loading="lazy"><div class="txt"><h4 class="brand-font mb-1">Luxury Suites</h4><span class="small text-white-50">Jacuzzi, lounge access and breakfast included</span></div></a></div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4 reveal">
            <div><p class="eyebrow mb-1">Extras</p><h2 class="section-title brand-font mb-0">Popular hotel services</h2></div>
            <a href="<?= e(url('services.php')) ?>" class="btn btn-outline-navy d-none d-sm-inline-block">All services</a>
        </div>
        <div class="row g-3" data-stagger>
            <?php foreach ($services as $s): ?>
                <div class="col-md-6">
                    <div class="card service-chip">
                        <div class="feature-icon m-0 flex-shrink-0" style="width:54px;height:54px"><i class="fa-solid fa-bell-concierge"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between"><h6 class="fw-bold mb-1"><?= e($s['service_name']) ?></h6><span class="fw-bold" style="color:var(--gold-dark)"><?= e(money($s['price'])) ?></span></div>
                            <p class="text-muted small mb-0"><?= e($s['description']) ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($homeReviews): ?>
<section class="section" style="background:#fff">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <p class="eyebrow mb-1">Guest reviews</p>
            <h2 class="section-title brand-font">What our guests say</h2>
            <div class="gold-line"></div>
            <div><?= stars_html($hotelRating['avg'], true) ?> <span class="text-muted">from <?= $hotelRating['cnt'] ?> review<?= $hotelRating['cnt'] > 1 ? 's' : '' ?></span></div>
        </div>
        <div class="row g-4" data-stagger>
            <?php foreach ($homeReviews as $rv): ?>
                <div class="col-md-4">
                    <div class="card h-100 p-4 review-card">
                        <i class="fa-solid fa-quote-left review-quote"></i>
                        <div class="mb-2"><?= stars_html((float)$rv['rating']) ?></div>
                        <p class="text-muted flex-grow-1"><?= $rv['comment'] !== null && $rv['comment'] !== '' ? e(mb_strimwidth($rv['comment'], 0, 180, '...')) : 'A wonderful stay.' ?></p>
                        <div class="fw-semibold"><?= e(short_name($rv['full_name'])) ?></div>
                        <small class="text-muted"><?= e($rv['room_type']) ?> &middot; Room <?= e($rv['room_number']) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="cta-band">
    <div class="container text-center reveal">
        <h2 class="brand-font mb-3">Ready for an unforgettable stay?</h2>
        <?php if (is_logged_in()): ?>
            <p class="text-white-50 mb-4">Pick your dates and reserve your room in a few clicks.</p>
            <a href="<?= e(url('customer/book.php')) ?>" class="btn btn-gold btn-lg me-2 px-4">Book a room</a>
            <a href="<?= e(url(home_for_role(auth_user()['role']))) ?>" class="btn btn-outline-light btn-lg px-4">My dashboard</a>
        <?php else: ?>
            <p class="text-white-50 mb-4">Create a free account to reserve rooms, add services and manage your bookings online.</p>
            <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-gold btn-lg me-2 px-4">Register now</a>
            <a href="<?= e(url('auth/login.php')) ?>" class="btn btn-outline-light btn-lg px-4">Login</a>
        <?php endif; ?>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
