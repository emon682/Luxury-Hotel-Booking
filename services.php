<?php
require_once __DIR__ . '/includes/functions.php';
$services = db()->query('SELECT * FROM services ORDER BY (availability_status = \'Available\') DESC, service_name')->fetchAll();

$icons = ['Room Service' => 'fa-bell-concierge', 'Laundry' => 'fa-shirt', 'Restaurant Dining' => 'fa-utensils', 'Spa Treatment' => 'fa-spa',
          'Airport Pickup' => 'fa-car-side', 'Extra Bed' => 'fa-bed', 'Mini Bar Refill' => 'fa-wine-glass', 'City Tour' => 'fa-map-location-dot'];

$pageTitle = 'Hotel Services';
$nav = 'services';
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-hero">
    <div class="container"><p class="eyebrow mb-1">Make your stay easier</p><h1 class="brand-font">Hotel Services</h1></div>
</section>
<section class="section pt-5">
    <div class="container">
        <div class="row g-4" data-stagger>
            <?php foreach ($services as $s): $ok = $s['availability_status'] === 'Available'; ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card service-chip <?= $ok ? '' : 'opacity-75' ?>">
                        <div class="feature-icon m-0 flex-shrink-0" style="width:58px;height:58px"><i class="fa-solid <?= e($icons[$s['service_name']] ?? 'fa-concierge-bell') ?>"></i></div>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h6 class="fw-bold mb-1"><?= e($s['service_name']) ?></h6>
                                <span class="fw-bold text-nowrap" style="color:var(--gold-dark)"><?= e(money($s['price'])) ?></span>
                            </div>
                            <p class="text-muted small mb-2"><?= e($s['description']) ?></p>
                            <?= status_badge($s['availability_status']) ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="card mt-5 p-4 text-center">
            <h5 class="brand-font" style="color:var(--navy)">How to request a service</h5>
            <p class="text-muted mb-3">Log in, open one of your bookings and choose a service &mdash; it is added to your bill instantly.</p>
            <div><a href="<?= e(url('customer/bookings.php')) ?>" class="btn btn-navy me-2">My bookings</a><a href="<?= e(url('auth/register.php')) ?>" class="btn btn-outline-navy">Create account</a></div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
