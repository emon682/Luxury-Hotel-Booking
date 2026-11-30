<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin', 'staff');
$pdo = db();
$isStaff = $user['role'] === 'staff';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid = (int)($_POST['payment_id'] ?? 0);
    $st = $pdo->prepare('SELECT p.*, b.staff_id, b.total_amount, b.booking_status FROM payments p JOIN bookings b ON b.booking_id = p.booking_id WHERE p.payment_id = ?');
    $st->execute([$pid]);
    $p = $st->fetch();

    if (!$p || !staff_can_access_booking($p)) {
        flash('danger', 'Payment not found or not accessible.');
    } elseif ($action === 'status') {
        $new = post('payment_status');
        if (!in_array($new, PAYMENT_STATUSES, true)) {
            flash('danger', 'Invalid payment status.');
        } else {
            $ok = true;
            if ($new === 'Paid' && $p['payment_status'] !== 'Paid') {
                $balance = (float)$p['total_amount'] - booking_paid($pdo, (int)$p['booking_id']);
                if ((float)$p['amount'] > $balance + 0.009) {
                    flash('danger', 'Marking this as Paid would exceed the booking total (balance due ' . money(max(0, $balance)) . ').');
                    $ok = false;
                }
            }
            if ($ok) {
                $pdo->prepare('UPDATE payments SET payment_status = ? WHERE payment_id = ?')->execute([$new, $pid]);
                flash('success', 'Payment status updated to ' . $new . '.');
            }
        }
    } elseif ($action === 'delete') {
        if (!is_admin()) {
            flash('danger', 'Only administrators can delete payment records.');
        } else {
            $pdo->prepare('DELETE FROM payments WHERE payment_id = ?')->execute([$pid]);
            flash('success', 'Payment record deleted.');
        }
    }
    redirect('admin/payments.php');
}

$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$method = $_GET['method'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$sql = 'SELECT p.*, c.full_name, b.total_amount, b.staff_id FROM payments p
        JOIN bookings b ON b.booking_id = p.booking_id
        JOIN customers c ON c.customer_id = b.customer_id WHERE 1=1';
$params = [];
if ($isStaff) { $sql .= ' AND (b.staff_id = ? OR b.staff_id IS NULL)'; $params[] = $user['profile_id']; }
if ($q !== '') {
    $sql .= ' AND (c.full_name LIKE ? OR p.transaction_reference LIKE ? OR p.booking_id = ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = ctype_digit($q) ? (int)$q : 0;
}
if (in_array($status, PAYMENT_STATUSES, true)) { $sql .= ' AND p.payment_status = ?'; $params[] = $status; }
if (in_array($method, PAYMENT_METHODS, true)) { $sql .= ' AND p.payment_method = ?'; $params[] = $method; }
if (valid_date($from)) { $sql .= ' AND DATE(p.payment_date) >= ?'; $params[] = $from; }
if (valid_date($to)) { $sql .= ' AND DATE(p.payment_date) <= ?'; $params[] = $to; }
$sql .= ' ORDER BY p.payment_date DESC, p.payment_id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$payments = $st->fetchAll();
$sumPaid = 0;
foreach ($payments as $p) if ($p['payment_status'] === 'Paid') $sumPaid += (float)$p['amount'];

$pageTitle = 'Payments';
$active = 'payments';
include __DIR__ . '/../includes/header.php';
?>
<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="search" class="form-control" name="q" placeholder="Guest, reference or booking #" value="<?= e($q) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Status</label>
                <select class="form-select" name="status"><option value="">All</option>
                    <?php foreach (PAYMENT_STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label">Method</label>
                <select class="form-select" name="method"><option value="">All</option>
                    <?php foreach (PAYMENT_METHODS as $m): ?><option <?= $method === $m ? 'selected' : '' ?>><?= e($m) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2"><label class="form-label">From</label><input type="date" class="form-control" name="from" value="<?= e($from) ?>"></div>
            <div class="col-6 col-md-2"><label class="form-label">To</label><input type="date" class="form-control" name="to" value="<?= e($to) ?>"></div>
            <div class="col-md-1 d-grid"><button class="btn btn-navy" type="submit"><i class="fa-solid fa-filter"></i></button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="filter-bar d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <span class="text-muted small"><?= count($payments) ?> payment(s) &middot; collected (Paid): <strong><?= e(money($sumPaid)) ?></strong></span>
        <a href="<?= e(url('admin/payment_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-plus me-2"></i>Record Payment</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Date</th><th>Guest</th><th>Booking</th><th>Method</th><th>Reference</th><th>Status</th><th class="text-end">Amount</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td>#<?= (int)$p['payment_id'] ?></td>
                    <td class="text-nowrap"><?= e(fdate($p['payment_date'], 'd M Y, H:i')) ?></td>
                    <td><?= e($p['full_name']) ?></td>
                    <td><a href="<?= e(url('admin/booking_view.php?id=' . $p['booking_id'])) ?>">#<?= (int)$p['booking_id'] ?></a></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td class="small"><?= e($p['transaction_reference']) ?></td>
                    <td>
                        <form method="post" style="min-width:120px">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id'] ?>">
                            <select name="payment_status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Payment status">
                                <?php foreach (PAYMENT_STATUSES as $s): ?><option <?= $p['payment_status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                            </select>
                        </form>
                    </td>
                    <td class="text-end fw-semibold"><?= e(money($p['amount'])) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-navy" target="_blank" title="Receipt" href="<?= e(url('admin/receipt.php?id=' . $p['payment_id'])) ?>"><i class="fa-solid fa-receipt"></i></a>
                        <?php if (is_admin()): ?>
                        <form method="post" class="d-inline" data-confirm="Delete this payment record?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="payment_id" value="<?= (int)$p['payment_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$payments): ?>
                <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-receipt"></i><div>No payments found.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
