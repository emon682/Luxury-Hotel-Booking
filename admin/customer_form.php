<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['customer_id'] ?? 0);
$editing = $id > 0;
$cust = null;

if ($editing) {
    $st = $pdo->prepare('SELECT c.*, u.username FROM customers c JOIN users u ON u.user_id = c.user_id WHERE c.customer_id = ?');
    $st->execute([$id]);
    $cust = $st->fetch();
    if (!$cust) {
        flash('danger', 'Customer not found.');
        redirect('admin/customers.php');
    }
}

$errors = [];
$f = [
    'full_name' => $cust['full_name'] ?? '', 'username' => $cust['username'] ?? '', 'email' => $cust['email'] ?? '',
    'phone' => $cust['phone'] ?? '', 'address' => $cust['address'] ?? '',
    'identification_number' => $cust['identification_number'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    $password = (string)($_POST['password'] ?? '');

    if (strlen($f['full_name']) < 3 || strlen($f['full_name']) > 100) $errors[] = 'Full name must be 3-100 characters.';
    if (!$editing && !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $f['username'])) $errors[] = 'Username: 3-50 characters, letters, numbers, dot or underscore only.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) $errors[] = 'Enter a valid email address.';
    if (!valid_phone($f['phone'])) $errors[] = 'Enter a valid phone number.';
    if (strlen($f['address']) < 5 || strlen($f['address']) > 255) $errors[] = 'Address must be 5-255 characters.';
    if (strlen($f['identification_number']) < 4 || strlen($f['identification_number']) > 50) $errors[] = 'ID / passport number must be 4-50 characters.';
    if (!$editing || $password !== '') {
        if ($msg = password_errors($password)) $errors[] = $msg;
    }

    if (!$errors) {
        $uid = $editing ? (int)$cust['user_id'] : 0;
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE (email = ? OR username = ?) AND user_id <> ?');
        $chk->execute([$f['email'], $f['username'], $uid]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'That username or email is already used by another account.';
        $chk = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE identification_number = ? AND customer_id <> ?');
        $chk->execute([$f['identification_number'], $id]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'That ID / passport number belongs to another customer.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($editing) {
                $pdo->prepare('UPDATE customers SET full_name=?, phone=?, email=?, address=?, identification_number=? WHERE customer_id=?')
                    ->execute([$f['full_name'], $f['phone'], $f['email'], $f['address'], $f['identification_number'], $id]);
                $pdo->prepare('UPDATE users SET email = ? WHERE user_id = ?')->execute([$f['email'], $cust['user_id']]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $cust['user_id']]);
                }
                $msg = 'Customer updated successfully.';
            } else {
                $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'customer')")
                    ->execute([$f['username'], password_hash($password, PASSWORD_DEFAULT), $f['email']]);
                $newUser = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO customers (user_id, full_name, phone, email, address, identification_number) VALUES (?,?,?,?,?,?)')
                    ->execute([$newUser, $f['full_name'], $f['phone'], $f['email'], $f['address'], $f['identification_number']]);
                $msg = 'Customer added successfully.';
            }
            $pdo->commit();
            flash('success', $msg);
            redirect('admin/customers.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: the record could not be saved (duplicate email, username or ID?).';
        }
    }
}

$pageTitle = $editing ? 'Edit Customer' : 'Add Customer';
$active = 'customers';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:820px">
    <div class="card-header"><?= $editing ? 'Edit customer #' . $id : 'New customer account' ?></div>
    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="customer_id" value="<?= (int)$id ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" name="full_name" maxlength="100" value="<?= e($f['full_name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($f['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($f['phone']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="identification_number">ID / Passport number</label>
                    <input class="form-control" id="identification_number" name="identification_number" maxlength="50" value="<?= e($f['identification_number']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label required" for="address">Address</label>
                    <input class="form-control" id="address" name="address" maxlength="255" value="<?= e($f['address']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label <?= $editing ? '' : 'required' ?>" for="username">Username</label>
                    <input class="form-control" id="username" name="username" maxlength="50" value="<?= e($f['username']) ?>" <?= $editing ? 'readonly' : 'required' ?>>
                    <?php if ($editing): ?><div class="form-text">Username cannot be changed.</div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label <?= $editing ? '' : 'required' ?>" for="password"><?= $editing ? 'New password' : 'Password' ?></label>
                    <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                    <div class="form-text"><?= $editing ? 'Leave blank to keep the current password.' : 'Min 8 characters, letters and numbers.' ?></div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save customer</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/customers.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
