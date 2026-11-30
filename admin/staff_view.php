<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT s.*, u.username FROM staff s JOIN users u ON u.user_id = s.user_id WHERE s.staff_id = ?');
$st->execute([$id]);
$s = $st->fetch();
if (!$s) {
    flash('danger', 'Staff member not found.');
    redirect('admin/staff.php');
}

$st = $pdo->prepare('SELECT b.*, c.full_name, r.room_number FROM bookings b
    JOIN customers c ON c.customer_id = b.customer_id JOIN rooms r ON r.room_id = b.room_id
    WHERE b.staff_id = ? ORDER BY b.check_in_date DESC');
$st->execute([$id]);
$bookings = $st->fetchAll();

$pageTitle = 'Staff Profile';
$active = 'staff';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <div class="text-center mb-3">
                <span class="avatar mx-auto mb-2" style="width:72px;height:72px;font-size:1.8rem"><?= e(strtoupper(substr($s['full_name'], 0, 1))) ?></span>
                <h5 class="mb-0"><?= e($s['full_name']) ?></h5>
                <small class="text-muted"><?= e($s['position']) ?></small>
            </div>
            <dl class="info-grid mb-0">
                <dt>Email</dt><dd><?= e($s['email']) ?></dd>
                <dt>Phone</dt><dd><?= e($s['phone']) ?></dd>
                <dt>Hire date</dt><dd><?= e(fdate($s['hire_date'])) ?></dd>
                <dt>Username</dt><dd><?= e($s['username']) ?></dd>
            </dl>
            <div class="d-grid gap-2">
                <a class="btn btn-outline-primary" href="<?= e(url('admin/staff_form.php?id=' . $s['staff_id'])) ?>"><i class="fa-solid fa-pen me-2"></i>Edit</a>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/staff.php')) ?>">Back to list</a>
            </div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Assigned bookings (<?= count($bookings) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>#</th><th>Guest</th><th>Room</th><th>Stay</th><th>Status</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/booking_view.php?id=' . $b['booking_id'])) ?>">#<?= (int)$b['booking_id'] ?></a></td>
                            <td><?= e($b['full_name']) ?></td>
                            <td><?= e($b['room_number']) ?></td>
                            <td class="text-nowrap"><?= e(fdate($b['check_in_date'], 'd M')) ?> &rarr; <?= e(fdate($b['check_out_date'], 'd M Y')) ?></td>
                            <td><?= booking_badge($b['booking_status']) ?></td>
                            <td class="text-end"><?= e(money($b['total_amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$bookings): ?>
                        <tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-calendar"></i><div>No bookings assigned.</div></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
