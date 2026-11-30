<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['staff_id'] ?? 0);
$editing = $id > 0;
$row = null;
if ($editing) {
    $st = $pdo->prepare('SELECT s.*, u.username FROM staff s JOIN users u ON u.user_id = s.user_id WHERE s.staff_id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('danger', 'Staff member not found.');
        redirect('admin/staff.php');
    }
}

$errors = [];
$f = [
    'full_name' => $row['full_name'] ?? '', 'username' => $row['username'] ?? '', 'email' => $row['email'] ?? '',
    'phone' => $row['phone'] ?? '', 'position' => $row['position'] ?? '', 'hire_date' => $row['hire_date'] ?? date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    $password = (string)($_POST['password'] ?? '');

    if (strlen($f['full_name']) < 3 || strlen($f['full_name']) > 100) $errors[] = 'Full name must be 3-100 characters.';
    if (!$editing && !preg_match('/^[A-Za-z0-9_.]{3,50}$/', $f['username'])) $errors[] = 'Username: 3-50 characters, letters, numbers, dot or underscore only.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) $errors[] = 'Enter a valid email address.';
    if (!valid_phone($f['phone'])) $errors[] = 'Enter a valid phone number.';
    if ($f['position'] === '' || strlen($f['position']) > 50) $errors[] = 'Position is required (max 50 characters).';
    if (!valid_date($f['hire_date']) || $f['hire_date'] > date('Y-m-d')) $errors[] = 'Hire date must be a valid date that is not in the future.';
    if (!$editing || $password !== '') {
        if ($msg = password_errors($password)) $errors[] = $msg;
    }

    if (!$errors) {
        $uid = $editing ? (int)$row['user_id'] : 0;
        $chk = $pdo->prepare('SELECT COUNT(*) FROM users WHERE (email = ? OR username = ?) AND user_id <> ?');
        $chk->execute([$f['email'], $f['username'], $uid]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'That username or email is already used by another account.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($editing) {
                $pdo->prepare('UPDATE staff SET full_name=?, phone=?, email=?, position=?, hire_date=? WHERE staff_id=?')
                    ->execute([$f['full_name'], $f['phone'], $f['email'], $f['position'], $f['hire_date'], $id]);
                $pdo->prepare('UPDATE users SET email = ? WHERE user_id = ?')->execute([$f['email'], $row['user_id']]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $row['user_id']]);
                }
                $msg = 'Staff member updated successfully.';
            } else {
                $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'staff')")
                    ->execute([$f['username'], password_hash($password, PASSWORD_DEFAULT), $f['email']]);
                $newUser = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO staff (user_id, full_name, phone, email, position, hire_date) VALUES (?,?,?,?,?,?)')
                    ->execute([$newUser, $f['full_name'], $f['phone'], $f['email'], $f['position'], $f['hire_date']]);
                $msg = 'Staff member added with a login account.';
            }
            $pdo->commit();
            flash('success', $msg);
            redirect('admin/staff.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Database error: the record could not be saved (duplicate email or username?).';
        }
    }
}

$pageTitle = $editing ? 'Edit Staff Member' : 'Add Staff Member';
$active = 'staff';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:820px">
    <div class="card-header"><?= $editing ? 'Edit staff #' . $id : 'New staff member &amp; login account' ?></div>
    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="staff_id" value="<?= (int)$id ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" name="full_name" maxlength="100" value="<?= e($f['full_name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="position">Position</label>
                    <input class="form-control" id="position" name="position" maxlength="50" list="positions" value="<?= e($f['position']) ?>" required>
                    <datalist id="positions">
                        <option>Front Desk Manager</option><option>Reservations Officer</option><option>Guest Relations</option>
                        <option>Housekeeping Supervisor</option><option>Concierge</option>
                    </datalist>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($f['email']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($f['phone']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label required" for="hire_date">Hire date</label>
                    <input type="date" class="form-control" id="hire_date" name="hire_date" max="<?= date('Y-m-d') ?>" value="<?= e($f['hire_date']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label <?= $editing ? '' : 'required' ?>" for="username">Login username</label>
                    <input class="form-control" id="username" name="username" maxlength="50" value="<?= e($f['username']) ?>" <?= $editing ? 'readonly' : 'required' ?>>
                </div>
                <div class="col-md-4">
                    <label class="form-label <?= $editing ? '' : 'required' ?>" for="password"><?= $editing ? 'New password' : 'Password' ?></label>
                    <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                    <?php if ($editing): ?><div class="form-text">Blank = keep current.</div><?php endif; ?>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save staff</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/staff.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
