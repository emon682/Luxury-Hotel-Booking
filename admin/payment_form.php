<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff');
$pdo = db();
$isStaff = $user['role'] === 'staff';

// Bookings that can receive payments (not cancelled), with balance
$sql = "SELECT b.booking_id, b.staff_id, b.total_amount, b.booking_status, b.check_in_date, c.full_name, r.room_number,
            COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = 'Paid'),0) AS paid
        FROM bookings b JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
        WHERE b.booking_status <> 'Cancelled'";
$params = [];
if ($isStaff) { $sql .= ' AND (b.staff_id = ? OR b.staff_id IS NULL)'; $params[] = $user['profile_id']; }
$sql .= ' ORDER BY b.booking_id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$bookings = $st->fetchAll();
$byId = [];
foreach ($bookings as $b) $byId[(int)$b['booking_id']] = $b;

$f = [
    'booking_id' => (string)($_GET['booking_id'] ?? ''), 'amount' => '', 'payment_method' => 'Cash',
    'payment_status' => 'Paid', 'transaction_reference' => '',
];
if ($f['booking_id'] !== '' && isset($byId[(int)$f['booking_id']])) {
    $bal = (float)$byId[(int)$f['booking_id']]['total_amount'] - (float)$byId[(int)$f['booking_id']]['paid'];
    if ($bal > 0) $f['amount'] = number_format($bal, 2, '.', '');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    $bid = (int)$f['booking_id'];

    if (!isset($byId[$bid])) {
        $errors[] = 'Please select a valid booking.';
    }
    if (!is_numeric($f['amount']) || (float)$f['amount'] <= 0 || (float)$f['amount'] > 99999999) {
        $errors[] = 'Amount must be a number greater than 0.';
    }
    if (!in_array($f['payment_method'], PAYMENT_METHODS, true)) $errors[] = 'Select a valid payment method.';
    if (!in_array($f['payment_status'], PAYMENT_STATUSES, true)) $errors[] = 'Select a valid payment status.';
    if (strlen($f['transaction_reference']) > 100) $errors[] = 'Reference is too long (max 100).';

    if (!$errors) {
        $amount = round((float)$f['amount'], 2);
        $ref = $f['transaction_reference'] !== '' ? $f['transaction_reference']
             : 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        try {
            $pdo->beginTransaction();
            // Lock the booking row so two simultaneous payments cannot overpay
            $lock = $pdo->prepare('SELECT total_amount FROM bookings WHERE booking_id = ? FOR UPDATE');
            $lock->execute([$bid]);
            $total = (float)$lock->fetchColumn();
            $paid = booking_paid($pdo, $bid);
            $balance = round($total - $paid, 2);
            if ($f['payment_status'] === 'Paid' && $amount > $balance + 0.009) {
                $pdo->rollBack();
                $errors[] = 'Amount exceeds the outstanding balance of ' . money(max(0, $balance)) . '.';
            } else {
                $pdo->prepare('INSERT INTO payments (booking_id, amount, payment_method, payment_status, transaction_reference) VALUES (?,?,?,?,?)')
                    ->execute([$bid, $amount, $f['payment_method'], $f['payment_status'], $ref]);
                $newId = (int)$pdo->lastInsertId();
                $pdo->commit();
                flash('success', 'Payment of ' . money($amount) . ' recorded (' . $ref . ').');
                redirect('admin/receipt.php?id=' . $newId);
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Could not save the payment. The transaction reference may already exist.';
        }
    }
}

$pageTitle = 'Record Payment';
$active = 'payments';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:760px">
    <div class="card-header">New payment</div>
    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label required" for="booking_id">Booking</label>
                    <select class="form-select" id="booking_id" name="booking_id" required>
                        <option value="">Select booking...</option>
                        <?php foreach ($bookings as $b):
                            $bal = max(0, (float)$b['total_amount'] - (float)$b['paid']); ?>
                            <option value="<?= (int)$b['booking_id'] ?>" <?= (int)$f['booking_id'] === (int)$b['booking_id'] ? 'selected' : '' ?>>
                                #<?= (int)$b['booking_id'] ?> &middot; <?= e($b['full_name']) ?> &middot; Room <?= e($b['room_number']) ?> &middot; total <?= e(money($b['total_amount'])) ?> &middot; due <?= e(money($bal)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="amount">Amount (<?= e(CURRENCY) ?>)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="<?= e($f['amount']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="payment_method">Payment method</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <?php foreach (PAYMENT_METHODS as $m): ?><option <?= $f['payment_method'] === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="payment_status">Payment status</label>
                    <select class="form-select" id="payment_status" name="payment_status">
                        <?php foreach (PAYMENT_STATUSES as $s): ?><option <?= $f['payment_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transaction_reference">Transaction reference</label>
                    <input class="form-control" id="transaction_reference" name="transaction_reference" maxlength="100" placeholder="Auto-generated if empty" value="<?= e($f['transaction_reference']) ?>">
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save payment</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/payments.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
