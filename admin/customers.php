<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
$pdo = db();

// Delete (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_role('admin');
    $id = (int)($_POST['customer_id'] ?? 0);
    $st = $pdo->prepare('SELECT user_id FROM customers WHERE customer_id = ?');
    $st->execute([$id]);
    $userId = $st->fetchColumn();
    if ($userId) {
        try {
            // Deleting the user cascades to the customer profile; bookings are protected by a RESTRICT FK.
            $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$userId]);
            flash('success', 'Customer deleted successfully.');
        } catch (PDOException $ex) {
            flash('danger', 'This customer has bookings and cannot be deleted. Cancel or remove their bookings first.');
        }
    } else {
        flash('danger', 'Customer not found.');
    }
    redirect('admin/customers.php');
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT c.*, u.username,
            (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = c.customer_id) AS booking_count
        FROM customers c JOIN users u ON u.user_id = c.user_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.identification_number LIKE ? OR u.username LIKE ?';
    $params = array_fill(0, 5, "%$q%");
}
$sql .= ' ORDER BY c.full_name ASC';
$st = $pdo->prepare($sql);
$st->execute($params);
$customers = $st->fetchAll();

$pageTitle = 'Customers';
$active = 'customers';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="filter-bar d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <form class="d-flex gap-2 flex-grow-1" method="get" style="max-width:480px">
            <input type="search" class="form-control" name="q" placeholder="Search name, email, phone, ID, username..." value="<?= e($q) ?>">
            <button class="btn btn-navy" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            <?php if ($q !== ''): ?><a href="customers.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
        </form>
        <a href="<?= e(url('admin/customer_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-user-plus me-2"></i>Add Customer</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Name</th><th>Contact</th><th>ID / Passport</th><th>Username</th><th class="text-center">Bookings</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr>
                    <td>#<?= (int)$c['customer_id'] ?></td>
                    <td class="fw-semibold"><?= e($c['full_name']) ?><div class="small text-muted fw-normal"><?= e($c['address']) ?></div></td>
                    <td><?= e($c['email']) ?><div class="small text-muted"><?= e($c['phone']) ?></div></td>
                    <td><?= e($c['identification_number']) ?></td>
                    <td><?= e($c['username']) ?></td>
                    <td class="text-center"><span class="badge bg-light text-dark border"><?= (int)$c['booking_count'] ?></span></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-navy" title="View history" href="<?= e(url('admin/customer_view.php?id=' . $c['customer_id'])) ?>"><i class="fa-solid fa-eye"></i></a>
                        <a class="btn btn-sm btn-outline-primary" title="Edit" href="<?= e(url('admin/customer_form.php?id=' . $c['customer_id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                        <?php if (is_admin()): ?>
                        <form method="post" class="d-inline" data-confirm="Delete this customer and their login account? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="customer_id" value="<?= (int)$c['customer_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit"><i class="fa-solid fa-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$customers): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-users-slash"></i><div>No customers found.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
