<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('customer');
$pdo = db();
$cid = (int)$user['profile_id'];

$st = $pdo->prepare('SELECT c.*, u.username, u.password FROM customers c JOIN users u ON u.user_id = c.user_id WHERE c.customer_id = ?');
$st->execute([$cid]);
$c = $st->fetch();
if (!$c) { redirect('auth/logout.php'); }

$errors = [];
$pwErrors = [];
$f = ['full_name' => $c['full_name'], 'email' => $c['email'], 'phone' => $c['phone'], 'address' => $c['address']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        foreach ($f as $k => $_) $f[$k] = post($k);
        if (strlen($f['full_name']) < 3 || strlen($f['full_name']) > 100) $errors[] = 'Full name must be 3-100 characters.';
        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) $errors[] = 'Enter a valid email address.';
        if (!valid_phone($f['phone'])) $errors[] = 'Enter a valid phone number.';
        if (strlen($f['address']) < 5 || strlen($f['address']) > 255) $errors[] = 'Address must be 5-255 characters.';
        if (!$errors) {
            $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND user_id <> ?');
            $chk->execute([$f['email'], $c['user_id']]);
            if ((int)$chk->fetchColumn() > 0) $errors[] = 'That email is already used by another account.';
        }
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE customers SET full_name=?, phone=?, email=?, address=? WHERE customer_id=?')
                    ->execute([$f['full_name'], $f['phone'], $f['email'], $f['address'], $cid]);
                $pdo->prepare('UPDATE users SET email = ? WHERE user_id = ?')->execute([$f['email'], $c['user_id']]);
                $pdo->commit();
                $_SESSION['user']['name'] = $f['full_name'];
                $_SESSION['user']['email'] = $f['email'];
                flash('success', 'Profile updated successfully.');
                redirect('customer/profile.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Could not update your profile (duplicate email?).';
            }
        }
    } elseif ($action === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $conf = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($cur, $c['password'])) $pwErrors[] = 'Current password is incorrect.';
        if ($msg = password_errors($new)) $pwErrors[] = $msg;
        if ($new !== $conf) $pwErrors[] = 'New passwords do not match.';
        if (!$pwErrors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $c['user_id']]);
            flash('success', 'Password changed successfully.');
            redirect('customer/profile.php');
        }
    }
}

$pageTitle = 'My Profile';
$active = 'profile';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">Personal information</div>
            <div class="card-body p-4">
                <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label required" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" maxlength="100" value="<?= e($f['full_name']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label required" for="email">Email</label><input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($f['email']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label required" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($f['phone']) ?>" required></div>
                        <div class="col-12"><label class="form-label required" for="address">Address</label><input class="form-control" id="address" name="address" maxlength="255" value="<?= e($f['address']) ?>" required></div>
                        <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" value="<?= e($c['username']) ?>" disabled></div>
                        <div class="col-md-6"><label class="form-label">ID / Passport</label><input class="form-control" value="<?= e($c['identification_number']) ?>" disabled><div class="form-text">Contact the front desk to change ID details.</div></div>
                    </div>
                    <button class="btn btn-navy mt-4" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save changes</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Change password</div>
            <div class="card-body p-4">
                <?php if ($pwErrors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($pwErrors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="mb-3"><label class="form-label required" for="current_password">Current password</label><input type="password" class="form-control" id="current_password" name="current_password" required></div>
                    <div class="mb-3"><label class="form-label required" for="new_password">New password</label><input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required><div class="form-text">Min 8 characters, letters and numbers.</div></div>
                    <div class="mb-3"><label class="form-label required" for="confirm_password">Confirm new password</label><input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required></div>
                    <button class="btn btn-outline-navy" type="submit"><i class="fa-solid fa-key me-2"></i>Update password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
