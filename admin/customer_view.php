<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT c.*, u.username, u.created_at FROM customers c JOIN users u ON u.user_id = c.user_id WHERE c.customer_id = ?');
$st->execute([$id]);
$c = $st->fetch();
if (!$c) {
    flash('danger', 'Customer not found.');
    redirect('admin/customers.php');
}

$st = $pdo->prepare('SELECT b.*, r.room_number, r.room_type,
        COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.booking_id = b.booking_id AND p.payment_status = \'Paid\'), 0) AS paid
    FROM bookings b JOIN rooms r ON r.room_id = b.room_id
    WHERE b.customer_id = ? ORDER BY b.check_in_date DESC');
$st->execute([$id]);
$bookings = $st->fetchAll();
$totalSpent = array_sum(array_column($bookings, 'paid'));

$pageTitle = 'Customer Profile';
$active = 'customers';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body p-4">
                <div class="text-center mb-3">
                    <span class="avatar mx-auto mb-2" style="width:72px;height:72px;font-size:1.8rem"><?= e(strtoupper(substr($c['full_name'], 0, 1))) ?></span>
                    <h5 class="mb-0"><?= e($c['full_name']) ?></h5>
                    <small class="text-muted">Customer #<?= (int)$c['customer_id'] ?> &middot; joined <?= e(fdate($c['created_at'])) ?></small>
                </div>
                <dl class="info-grid mb-0">
                    <dt>Email</dt><dd><?= e($c['email']) ?></dd>
                    <dt>Phone</dt><dd><?= e($c['phone']) ?></dd>
                    <dt>Address</dt><dd><?= e($c['address']) ?></dd>
                    <dt>ID / Passport</dt><dd><?= e($c['identification_number']) ?></dd>
                    <dt>Username</dt><dd><?= e($c['username']) ?></dd>
                    <dt>Total paid</dt><dd class="fw-bold"><?= e(money($totalSpent)) ?></dd>
                </dl>
                <div class="d-grid gap-2 mt-3">
                    <a class="btn btn-gold" href="<?= e(url('admin/booking_form.php?customer_id=' . $c['customer_id'])) ?>"><i class="fa-solid fa-calendar-plus me-2"></i>New booking</a>
                    <a class="btn btn-outline-primary" href="<?= e(url('admin/customer_form.php?id=' . $c['customer_id'])) ?>"><i class="fa-solid fa-pen me-2"></i>Edit</a>
                    <a class="btn btn-outline-secondary" href="<?= e(url('admin/customers.php')) ?>">Back to list</a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Booking history (<?= count($bookings) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>#</th><th>Room</th><th>Stay</th><th>Status</th><th class="text-end">Total</th><th class="text-end">Paid</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                            <td><?= e($b['room_number']) ?> <span class="text-muted small"><?= e($b['room_type']) ?></span></td>
                            <td class="text-nowrap"><?= e(fdate($b['check_in_date'])) ?> &rarr; <?= e(fdate($b['check_out_date'])) ?></td>
                            <td><?= booking_badge($b['booking_status']) ?></td>
                            <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                            <td class="text-end"><?= e(money($b['paid'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$bookings): ?>
                        <tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-calendar"></i><div>No bookings yet.</div></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
