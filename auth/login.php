<?php
require_once __DIR__ . '/../includes/functions.php';
csrf_check();

if (is_logged_in()) {
    redirect(home_for_role(auth_user()['role']));
}

$error = '';
$identity = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = post('identity');
    $password = (string)($_POST['password'] ?? '');

    // Basic brute-force slowdown: max 5 failed attempts per 10 minutes per session
    $_SESSION['attempts'] = array_filter($_SESSION['attempts'] ?? [], fn($t) => $t > time() - 600);

    if ($identity === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } elseif (count($_SESSION['attempts']) >= 5) {
        $error = 'Too many failed attempts. Please wait a few minutes and try again.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $st->execute([$identity, $identity]);
        $user = $st->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
            }
            $_SESSION['attempts'] = [];
            login_user($user);
            flash('success', 'Welcome back, ' . auth_user()['name'] . '!');
            // Return to the page that required login, but only for same-site paths under BASE_URL
            $back = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            $base = rtrim(BASE_URL, '/') . '/';
            if ($back !== '' && strpos($back, $base) === 0 && strpos($back, '//') === false
                && strpos($back, '/auth/') === false && $user['role'] === 'customer' && strpos($back, $base . 'customer/') === 0) {
                header('Location: ' . $back);
                exit;
            }
            redirect(home_for_role($user['role']));
        }
        $_SESSION['attempts'][] = time();
        $error = 'Invalid credentials. Please try again.';
    }
}
$pageTitle = 'Login';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= e(HOTEL_NAME) ?></title>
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
        <p class="eyebrow">Welcome back</p>
        <h2 class="brand-font">Your stay, <br><em style="color:var(--gold-light)">beautifully</em> managed.</h2>
        <p class="text-white-50 mt-3 mb-4" style="max-width:430px">Sign in to manage reservations, payments and hotel services &mdash; or to book your next getaway.</p>
        <div class="perk"><i class="fa-solid fa-calendar-check"></i>Book and manage reservations online</div>
        <div class="perk"><i class="fa-solid fa-receipt"></i>View payments and print receipts</div>
        <div class="perk"><i class="fa-solid fa-bell-concierge"></i>Request spa, laundry and airport pickup</div>
    </div>
    <div class="auth-main">
        <div class="auth-box">
            <h3 class="brand-font mb-1" style="color:var(--navy)">Sign in</h3>
            <p class="text-muted mb-4">Use your username or email address.</p>

            <?php foreach (get_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
            <?php if ($error): ?><div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation me-1"></i><?= e($error) ?></div><?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label required" for="identity">Username or email</label>
                    <div class="input-icon">
                        <i class="fa-regular fa-user lead-icon"></i>
                        <input type="text" class="form-control form-control-lg" id="identity" name="identity" value="<?= e($identity) ?>" autocomplete="username" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label required" for="password">Password</label>
                    <div class="input-icon has-toggle">
                        <i class="fa-solid fa-lock lead-icon"></i>
                        <input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="Show or hide password"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </div>
                <button class="btn btn-gold btn-lg w-100" type="submit"><i class="fa-solid fa-right-to-bracket me-2"></i>Login</button>
            </form>
            <p class="text-center text-muted mt-4 mb-1">New guest? <a href="<?= e(url('auth/register.php')) ?>" class="fw-semibold">Create an account</a></p>
            <p class="text-center"><a class="small" href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-arrow-left me-1"></i>Back to website</a></p>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
