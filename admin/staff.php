<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int)($_POST['staff_id'] ?? 0);
    $st = $pdo->prepare('SELECT user_id FROM staff WHERE staff_id = ?');
    $st->execute([$id]);
    $userId = $st->fetchColumn();
    if ($userId) {
        // staff row is removed through ON DELETE CASCADE; their bookings become unassigned (SET NULL)
        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
        flash('success', 'Staff member deleted. Their bookings are now unassigned.');
    } else {
        flash('danger', 'Staff member not found.');
    }
    redirect('admin/staff.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT s.*, u.username,
            (SELECT COUNT(*) FROM bookings b WHERE b.staff_id = s.staff_id AND b.booking_status IN (\'Pending\',\'Confirmed\',\'Checked-in\')) AS active_bookings
        FROM staff s JOIN users u ON u.user_id = s.user_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE s.full_name LIKE ? OR s.email LIKE ? OR s.position LIKE ? OR u.username LIKE ?';
    $params = array_fill(0, 4, "%$q%");
}
$sql .= ' ORDER BY s.full_name';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Staff';
$active = 'staff';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="filter-bar d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex gap-2 flex-grow-1" method="get" style="max-width:420px">
            <input type="search" class="form-control" name="q" placeholder="Search staff..." value="<?= e($q) ?>">
            <button class="btn btn-navy" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            <?php if ($q !== ''): ?><a href="staff.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
        </form>
        <a href="<?= e(url('admin/staff_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-user-plus me-2"></i>Add Staff</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Name</th><th>Position</th><th>Contact</th><th>Username</th><th>Hired</th><th class="text-center">Active bookings</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <td>#<?= (int)$s['staff_id'] ?></td>
                    <td class="fw-semibold"><?= e($s['full_name']) ?></td>
                    <td><?= e($s['position']) ?></td>
                    <td><?= e($s['email']) ?><div class="small text-muted"><?= e($s['phone']) ?></div></td>
                    <td><?= e($s['username']) ?></td>
                    <td><?= e(fdate($s['hire_date'])) ?></td>
                    <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$s['active_bookings'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-navy" title="Assigned bookings" href="<?= e(url('admin/staff_view.php?id=' . $s['staff_id'])) ?>"><i class="fa-solid fa-eye"></i></a>
                        <a class="btn btn-sm btn-outline-primary" title="Edit" href="<?= e(url('admin/staff_form.php?id=' . $s['staff_id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                        <form method="post" class="d-inline" data-confirm="Delete this staff member and their login account?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="staff_id" value="<?= (int)$s['staff_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="8"><div class="empty-state"><i class="fa-solid fa-user-slash"></i><div>No staff members found.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
