<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$roomCount = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$serviceCount = (int)$pdo->query("SELECT COUNT(*) FROM services WHERE availability_status = 'Available'")->fetchColumn();
$pageTitle = 'About Us';
$nav = 'about';
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-hero">
    <div class="container"><p class="eyebrow mb-1">Our story</p><h1 class="brand-font">About <?= e(HOTEL_NAME) ?></h1></div>
</section>
<section class="section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <p class="eyebrow mb-1">Since 2009</p>
                <h2 class="section-title brand-font">A tradition of refined hospitality</h2>
                <div class="gold-line"></div>
                <p class="text-muted">Grand Crest Hotel opened its doors with a simple belief: a great stay is made of thoughtful details. From our carefully appointed rooms to our attentive front-desk team, every part of the hotel is designed so guests feel at home from the moment they arrive.</p>
                <p class="text-muted">Whether you are travelling for business, celebrating a milestone or exploring the city, our rooms, suites and in-house services &mdash; dining, spa, laundry and airport transfers &mdash; are ready to make your visit effortless.</p>
            </div>
            <div class="col-lg-6 reveal">
                <div class="split-media mb-3"><img src="<?= e(url('assets/img/lobby.svg')) ?>" alt="Hotel lobby" loading="lazy"></div>
                <div class="row g-3 text-center">
                    <?php foreach ([[(string)$roomCount, 'Rooms & suites'], [(string)$serviceCount, 'Guest services'], ['24/7', 'Front desk']] as [$n, $l]): ?>
                        <div class="col-4"><div class="card p-3"><div class="stat-value brand-font" style="font-size:1.8rem"><?= e($n) ?></div><div class="stat-label"><?= e($l) ?></div></div></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>
<section class="section" style="background:#fff">
    <div class="container">
        <div class="text-center mb-5"><p class="eyebrow mb-1">What we value</p><h2 class="section-title brand-font">Our promise</h2><div class="gold-line"></div></div>
        <div class="row g-4" data-stagger>
            <?php foreach ([
                ['fa-heart', 'Genuine care', 'Every guest is treated like family, and every request matters.'],
                ['fa-gem', 'Quality first', 'Premium bedding, spotless rooms and carefully maintained facilities.'],
                ['fa-leaf', 'Responsible stays', 'Efficient energy use, reduced waste and local sourcing in our kitchen.'],
            ] as [$i, $t, $d]): ?>
                <div class="col-md-4"><div class="card feature-box"><div class="feature-icon"><i class="fa-solid <?= e($i) ?>"></i></div><h6 class="fw-bold"><?= e($t) ?></h6><p class="text-muted small mb-0"><?= e($d) ?></p></div></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
