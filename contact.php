<?php
require_once __DIR__ . '/includes/functions.php';
csrf_check();

$errors = [];
$f = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    if (strlen($f['name']) < 2 || strlen($f['name']) > 100) $errors[] = 'Please enter your name.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($f['subject']) < 3 || strlen($f['subject']) > 150) $errors[] = 'Please enter a subject (3-150 characters).';
    if (strlen($f['message']) < 10 || strlen($f['message']) > 2000) $errors[] = 'Message must be 10-2000 characters.';

    if (!$errors) {
        // The ER diagram has no messages table, so enquiries are appended to a protected log file.
        $dir = __DIR__ . '/database';
        $line = json_encode([
            'time' => date('c'), 'name' => $f['name'], 'email' => $f['email'],
            'subject' => $f['subject'], 'message' => $f['message'],
        ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        @file_put_contents($dir . '/contact_messages.log', $line, FILE_APPEND | LOCK_EX);
        flash('success', 'Thank you, ' . $f['name'] . '! Your message has been received and we will reply soon.');
        redirect('contact.php');
    }
}

$pageTitle = 'Contact Us';
$nav = 'contact';
include __DIR__ . '/includes/public_header.php';
?>
<section class="page-hero">
    <div class="container"><p class="eyebrow mb-1">Get in touch</p><h1 class="brand-font">Contact Us</h1></div>
</section>
<section class="section pt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card p-4 mb-3">
                    <h5 class="brand-font" style="color:var(--navy)">Reservations &amp; enquiries</h5>
                    <div class="gold-line"></div>
                    <p class="mb-3"><i class="fa-solid fa-location-dot me-3" style="color:var(--gold)"></i>12 Gulshan Avenue, Dhaka 1212</p>
                    <p class="mb-3"><i class="fa-solid fa-phone me-3" style="color:var(--gold)"></i>+880 1700-000000</p>
                    <p class="mb-3"><i class="fa-solid fa-envelope me-3" style="color:var(--gold)"></i>reservations@grandcrest.com</p>
                    <p class="mb-0"><i class="fa-solid fa-clock me-3" style="color:var(--gold)"></i>Front desk open 24 hours</p>
                </div>
                <div class="card p-4"><strong>Check-in</strong> from 14:00 &middot; <strong>Check-out</strong> until 12:00</div>
            </div>
            <div class="col-lg-7">
                <div class="card p-4">
                    <h5 class="brand-font mb-3" style="color:var(--navy)">Send us a message</h5>
                    <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label required" for="name">Your name</label><input class="form-control" id="name" name="name" maxlength="100" value="<?= e($f['name']) ?>" required></div>
                            <div class="col-md-6"><label class="form-label required" for="email">Email</label><input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($f['email']) ?>" required></div>
                            <div class="col-12"><label class="form-label required" for="subject">Subject</label><input class="form-control" id="subject" name="subject" maxlength="150" value="<?= e($f['subject']) ?>" required></div>
                            <div class="col-12"><label class="form-label required" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="5" minlength="10" maxlength="2000" required><?= e($f['message']) ?></textarea></div>
                        </div>
                        <button class="btn btn-navy mt-3" type="submit"><i class="fa-solid fa-paper-plane me-2"></i>Send message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/public_footer.php'; ?>
