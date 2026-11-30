<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['service_id'] ?? 0);
$editing = $id > 0;
$svc = null;
if ($editing) {
    $st = $pdo->prepare('SELECT * FROM services WHERE service_id = ?');
    $st->execute([$id]);
    $svc = $st->fetch();
    if (!$svc) {
        flash('danger', 'Service not found.');
        redirect('admin/services.php');
    }
}

$errors = [];
$f = [
    'service_name' => $svc['service_name'] ?? '', 'description' => $svc['description'] ?? '',
    'price' => $svc['price'] ?? '', 'availability_status' => $svc['availability_status'] ?? 'Available',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = post($k);
    if ($f['service_name'] === '' || strlen($f['service_name']) > 100) $errors[] = 'Service name is required (max 100 characters).';
    if ($f['description'] === '') $errors[] = 'Description is required.';
    if (!is_numeric($f['price']) || (float)$f['price'] < 0 || (float)$f['price'] > 99999999) $errors[] = 'Price must be a number, 0 or more.';
    if (!in_array($f['availability_status'], ['Available', 'Unavailable'], true)) $errors[] = 'Invalid availability.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM services WHERE service_name = ? AND service_id <> ?');
        $chk->execute([$f['service_name'], $id]);
        if ((int)$chk->fetchColumn() > 0) $errors[] = 'A service with this name already exists.';
    }
    if (!$errors) {
        $price = round((float)$f['price'], 2);
        if ($editing) {
            $pdo->prepare('UPDATE services SET service_name=?, description=?, price=?, availability_status=? WHERE service_id=?')
                ->execute([$f['service_name'], $f['description'], $price, $f['availability_status'], $id]);
            flash('success', 'Service updated successfully.');
        } else {
            $pdo->prepare('INSERT INTO services (service_name, description, price, availability_status) VALUES (?,?,?,?)')
                ->execute([$f['service_name'], $f['description'], $price, $f['availability_status']]);
            flash('success', 'Service added successfully.');
        }
        redirect('admin/services.php');
    }
}

$pageTitle = $editing ? 'Edit Service' : 'Add Service';
$active = 'services';
include __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:720px">
    <div class="card-header"><?= $editing ? 'Edit service #' . $id : 'New service' ?></div>
    <div class="card-body p-4">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="service_id" value="<?= (int)$id ?>">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label required" for="service_name">Service name</label>
                    <input class="form-control" id="service_name" name="service_name" maxlength="100" value="<?= e($f['service_name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="price">Price (<?= e(CURRENCY) ?>)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="price" name="price" value="<?= e($f['price']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label required" for="availability_status">Availability</label>
                    <select class="form-select" id="availability_status" name="availability_status">
                        <option <?= $f['availability_status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                        <option <?= $f['availability_status'] === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label required" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required><?= e($f['description']) ?></textarea>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-navy" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Save service</button>
                <a class="btn btn-outline-secondary" href="<?= e(url('admin/services.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
