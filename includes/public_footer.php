<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <h5 class="brand-font"><i class="fa-solid fa-hotel me-2" style="color:var(--gold)"></i><?= e(HOTEL_NAME) ?></h5>
                <p class="text-white-50 mb-3">Refined comfort, warm hospitality and unforgettable stays in the heart of the city. Book directly for the best rates.</p>
                <a href="<?= e(url('rooms.php')) ?>" class="btn btn-gold btn-sm px-3">Check availability</a>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h6>Explore</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?= e(url('rooms.php')) ?>">Rooms &amp; Suites</a></li>
                    <li><a href="<?= e(url('services.php')) ?>">Hotel Services</a></li>
                    <li><a href="<?= e(url('about.php')) ?>">About Us</a></li>
                    <li><a href="<?= e(url('contact.php')) ?>">Contact</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Guests</h6>
                <ul class="list-unstyled mb-0">
                    <li><a href="<?= e(url('auth/login.php')) ?>">Login</a></li>
                    <li><a href="<?= e(url('auth/register.php')) ?>">Create account</a></li>
                    <li><a href="<?= e(url('customer/bookings.php')) ?>">My bookings</a></li>
                    <li><a href="<?= e(url('customer/book.php')) ?>">Book a room</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>Contact</h6>
                <ul class="list-unstyled mb-0 text-white-50">
                    <li><i class="fa-solid fa-location-dot me-2" style="color:var(--gold)"></i>12 Gulshan Avenue, Dhaka</li>
                    <li><i class="fa-solid fa-phone me-2" style="color:var(--gold)"></i>+880 1700-000000</li>
                    <li><i class="fa-solid fa-envelope me-2" style="color:var(--gold)"></i>reservations@grandcrest.com</li>
                    <li><i class="fa-regular fa-clock me-2" style="color:var(--gold)"></i>Front desk open 24/7</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary mt-4">
        <p class="text-center text-white-50 small mb-0">&copy; <?= date('Y') ?> <?= e(HOTEL_NAME) ?>. All rights reserved. Check-in from 14:00 &middot; Check-out until 12:00.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
