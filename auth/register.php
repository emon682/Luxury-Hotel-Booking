<?php
require_once __DIR__ . '/../includes/functions.php';
csrf_check();

if (is_logged_in()) {
    redirect(home_for_role(auth_user()['role']));
}

$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => '', 'phone' => '', 'address' => '', 'identification_number' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) $old[$k] = post($k);
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');
    $pdo = db();

    if (strlen($old['full_name']) < 3 || strlen($old['full_name']) > 100) $errors[] = 'Full name must be 3-100 characters.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $old['username'])) $errors[] = 'Username: 3-50 characters, letters, numbers, dot or underscore only.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) $errors[] = 'Please enter a valid email address.';
    if (!valid_phone($old['phone'])) $errors[] = 'Please enter a valid phone number.';
    if (strlen($old['address']) < 5 || strlen($old['address']) > 255) $errors[] = 'Address must be 5-255 characters.';
    if (strlen($old['identification_number']) < 4 || strlen($old['identification_number']) > 50) $errors[] = 'ID / passport number must be 4-50 characters.';
    if ($msg = password_errors($password)) $errors[] = $msg;
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $st->execute([$old['username'], $old['email']]);
        if ((int)$st->fetchColumn() > 0) $errors[] = 'That username or email is already registered.';
        $st = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE identification_number = ?');
        $st->execute([$old['identification_number']]);
        if ((int)$st->fetchColumn() > 0) $errors[] = 'That ID / passport number is already registered.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'customer')")
                ->execute([$old['username'], password_hash($password, PASSWORD_DEFAULT), $old['email']]);
            $userId = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO customers (user_id, full_name, phone, email, address, identification_number)
                           VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$userId, $old['full_name'], $old['phone'], $old['email'], $old['address'], $old['identification_number']]);
            $pdo->commit();

            $st = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
            $st->execute([$userId]);
            login_user($st->fetch());
            flash('success', 'Registration successful. Welcome to ' . HOTEL_NAME . '!');
            redirect('customer/dashboard.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not complete registration. The username, email or ID may already exist.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | <?= e(HOTEL_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ctext y='.9em' font-size='90'%3E%F0%9F%8F%A8%3C/text%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <a href="<?= e(url('index.php')) ?>" class="text-decoration-none text-white mb-5 d-inline-flex align-items-center brand-font fs-4">
            <span class="logo-mark me-2" style="width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,var(--gold-light),var(--gold));color:#1a1405;display:inline-flex;align-items:center;justify-content:center"><i class="fa-solid fa-hotel"></i></span><?= e(HOTEL_NAME) ?>
        </a>
        <p class="eyebrow">Join us</p>
        <h2 class="brand-font">Create your <em style="color:var(--gold-light)">guest</em> account.</h2>
        <p class="text-white-50 mt-3 mb-4" style="max-width:430px">Book rooms online, track your reservations, request services and view payment receipts in one place.</p>
        <div class="perk"><i class="fa-solid fa-magnifying-glass"></i>Check live room availability</div>
        <div class="perk"><i class="fa-solid fa-circle-check"></i>Instant booking confirmation details</div>
        <div class="perk"><i class="fa-solid fa-shield-halved"></i>Secure, encrypted password storage</div>
    </div>
    <div class="auth-main">
        <div class="auth-box" style="max-width:580px">
            <h3 class="brand-font mb-1" style="color:var(--navy)">Register</h3>
            <p class="text-muted mb-4">Create a customer account to start booking.</p>

            <?php if ($errors): ?>
                <div class="alert alert-danger"><ul class="mb-0 ps-3">
                    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
                </ul></div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label required" for="full_name">Full name</label>
                        <input class="form-control" id="full_name" name="full_name" maxlength="100" minlength="3" autocomplete="name" value="<?= e($old['full_name']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="username">Username</label>
                        <input class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9_.]{3,50}" autocomplete="username" value="<?= e($old['username']) ?>" required>
                        <div class="form-text">Letters, numbers, dot or underscore.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" maxlength="100" autocomplete="email" value="<?= e($old['email']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="phone">Phone</label>
                        <input class="form-control" id="phone" name="phone" maxlength="20" autocomplete="tel" value="<?= e($old['phone']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="identification_number">ID / Passport number</label>
                        <input class="form-control" id="identification_number" name="identification_number" maxlength="50" value="<?= e($old['identification_number']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="address">Address</label>
                        <input class="form-control" id="address" name="address" maxlength="255" autocomplete="street-address" value="<?= e($old['address']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="password">Password</label>
                        <div class="input-icon has-toggle">
                            <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" data-pw-meter="#pwMeter" required>
                            <button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="Show or hide password"><i class="fa-solid fa-eye"></i></button>
                        </div>
                        <div class="pw-meter" id="pwMeter"><span></span></div>
                        <div class="form-text">Min 8 characters, letters and numbers.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="confirm_password">Confirm password</label>
                        <div class="input-icon has-toggle">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                            <button type="button" class="pw-toggle" data-toggle-password="#confirm_password" aria-label="Show or hide password"><i class="fa-solid fa-eye"></i></button>
                        </div>
                    </div>
                </div>
                <button class="btn btn-gold btn-lg w-100 mt-4" type="submit"><i class="fa-solid fa-user-plus me-2"></i>Create account</button>
            </form>
            <p class="text-center text-muted mt-4 mb-1">Already registered? <a href="<?= e(url('auth/login.php')) ?>" class="fw-semibold">Login</a></p>
            <p class="text-center"><a class="small" href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to website</a></p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<script>
(function () {
    var p = document.getElementById('password'), c = document.getElementById('confirm_password');
    function check() { c.setCustomValidity(c.value && c.value !== p.value ? 'Passwords do not match' : ''); }
    p.addEventListener('input', check); c.addEventListener('input', check);
})();
</script>
</body>
</html>
