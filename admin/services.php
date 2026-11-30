<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'staff');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['service_id'] ?? 0);
    if ($action === 'delete') {
        require_role('admin');
        try {
            $pdo->prepare('DELETE FROM services WHERE service_id = ?')->execute([$id]);
            flash('success', 'Service deleted successfully.');
        } catch (PDOException $ex) {
            flash('danger', 'This service is used in bookings and cannot be deleted. Mark it Unavailable instead.');
        }
    } elseif ($action === 'toggle') {
        // Both admin and staff may switch availability
        $pdo->prepare("UPDATE services SET availability_status = IF(availability_status = 'Available', 'Unavailable', 'Available') WHERE service_id = ?")
            ->execute([$id]);
        flash('success', 'Service availability updated.');
    }
    redirect('admin/services.php');
}

$services = $pdo->query('SELECT s.*, (SELECT COALESCE(SUM(bs.quantity),0) FROM booking_services bs WHERE bs.service_id = s.service_id) AS used_qty
    FROM services s ORDER BY s.service_name')->fetchAll();

$pageTitle = 'Hotel Services';
$active = 'services';
include __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="filter-bar d-flex justify-content-between align-items-center">
        <span class="text-muted small"><?= count($services) ?> service(s)</span>
        <?php if (is_admin()): ?>
            <a href="<?= e(url('admin/service_form.php')) ?>" class="btn btn-gold"><i class="fa-solid fa-plus me-2"></i>Add Service</a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Service</th><th>Description</th><th>Price</th><th>Availability</th><th class="text-center">Units sold</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($services as $s): ?>
                <tr>
                    <td>#<?= (int)$s['service_id'] ?></td>
                    <td class="fw-semibold"><?= e($s['service_name']) ?></td>
                    <td style="max-width:360px" class="text-muted"><?= e($s['description']) ?></td>
                    <td class="fw-semibold"><?= e(money($s['price'])) ?></td>
                    <td><?= status_badge($s['availability_status']) ?></td>
                    <td class="text-center"><?= (int)$s['used_qty'] ?></td>
                    <td class="text-end text-nowrap">
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="service_id" value="<?= (int)$s['service_id'] ?>">
                            <button class="btn btn-sm btn-outline-navy" type="submit" title="Toggle availability">
                                <i class="fa-solid <?= $s['availability_status'] === 'Available' ? 'fa-toggle-on' : 'fa-toggle-off' ?>"></i>
                            </button>
                        </form>
                        <?php if (is_admin()): ?>
                            <a class="btn btn-sm btn-outline-primary" title="Edit" href="<?= e(url('admin/service_form.php?id=' . $s['service_id'])) ?>"><i class="fa-solid fa-pen"></i></a>
                            <form method="post" class="d-inline" data-confirm="Delete service '<?= e($s['service_name']) ?>'?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="service_id" value="<?= (int)$s['service_id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Delete" type="submit"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$services): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa-solid fa-bell-concierge"></i><div>No services yet.</div></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
