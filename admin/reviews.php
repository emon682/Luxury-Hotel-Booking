<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin');
$pdo = db();

if (!ensure_reviews_table($pdo)) {
    flash('danger', 'The reviews table could not be created. Check that your MySQL user may create tables (XAMPP root can).');
    redirect('admin/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $rid = (int)($_POST['review_id'] ?? 0);
    if ($action === 'toggle') {
        $pdo->prepare('UPDATE reviews SET is_visible = 1 - is_visible WHERE review_id = ?')->execute([$rid]);
        flash('success', 'Review visibility updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE review_id = ?')->execute([$rid]);
        flash('warning', 'Review deleted.');
    }
    redirect('admin/reviews.php');
}

$rating = ctype_digit((string)($_GET['rating'] ?? '')) ? (int)$_GET['rating'] : 0;
$vis = $_GET['visibility'] ?? '';

$sql = 'SELECT rv.*, c.full_name, r.room_number, r.room_type
        FROM reviews rv
        JOIN customers c ON c.customer_id = rv.customer_id
        JOIN rooms r ON r.room_id = rv.room_id
        WHERE 1=1';
$params = [];
if ($rating >= 1 && $rating <= 5) { $sql .= ' AND rv.rating = ?'; $params[] = $rating; } else { $rating = 0; }
if ($vis === 'visible') { $sql .= ' AND rv.is_visible = 1'; }
elseif ($vis === 'hidden') { $sql .= ' AND rv.is_visible = 0'; }
else { $vis = ''; }
$sql .= ' ORDER BY rv.created_at DESC, rv.review_id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$reviews = $st->fetchAll();

$all = $pdo->query('SELECT COUNT(*) AS total, COALESCE(AVG(rating),0) AS avg_rating, COALESCE(SUM(is_visible = 0),0) AS hidden FROM reviews')->fetch();

$pageTitle = 'Guest Reviews';
$active = 'reviews';
include __DIR__ . '/../includes/header.php';
?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon gold"><i class="fa-solid fa-star"></i></div><div><div class="stat-value"><?= e(number_format((float)$all['avg_rating'], 1)) ?> / 5</div><div class="stat-label">Average rating</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon blue"><i class="fa-solid fa-comments"></i></div><div><div class="stat-value"><?= (int)$all['total'] ?></div><div class="stat-label">Total reviews</div></div></div></div>
    <div class="col-md-4"><div class="card stat-card"><div class="stat-icon red"><i class="fa-solid fa-eye-slash"></i></div><div><div class="stat-value"><?= (int)$all['hidden'] ?></div><div class="stat-label">Hidden reviews</div></div></div></div>
</div>

<div class="card">
    <div class="filter-bar">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label">Rating</label>
                <select class="form-select" name="rating">
                    <option value="0">All ratings</option>
                    <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>" <?= $rating === $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label">Visibility</label>
                <select class="form-select" name="visibility">
                    <option value="">All</option>
                    <option value="visible" <?= $vis === 'visible' ? 'selected' : '' ?>>Visible on website</option>
                    <option value="hidden" <?= $vis === 'hidden' ? 'selected' : '' ?>>Hidden</option>
                </select>
            </div>
            <div class="col-md-2 d-grid"><button class="btn btn-navy" type="submit"><i class="fa-solid fa-filter me-2"></i>Filter</button></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Guest</th><th>Room</th><th>Rating</th><th>Comment</th><th>Date</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $rv): ?>
                <tr>
                    <td class="fw-semibold"><?= e($rv['full_name']) ?><div class="small text-muted fw-normal">Booking #<?= (int)$rv['booking_id'] ?></div></td>
                    <td><?= e($rv['room_type']) ?> &middot; <?= e($rv['room_number']) ?></td>
                    <td class="text-nowrap"><?= stars_html((float)$rv['rating']) ?></td>
                    <td style="max-width:320px"><?= $rv['comment'] !== null && $rv['comment'] !== '' ? e($rv['comment']) : '<span class="text-muted">&mdash;</span>' ?></td>
                    <td class="text-nowrap"><?= e(fdate($rv['created_at'])) ?></td>
                    <td><?= (int)$rv['is_visible'] ? '<span class="badge bg-success">Visible</span>' : '<span class="badge bg-secondary">Hidden</span>' ?></td>
                    <td class="text-end text-nowrap">
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="review_id" value="<?= (int)$rv['review_id'] ?>">
                            <button class="btn btn-sm btn-outline-navy" type="submit" data-no-loading><?= (int)$rv['is_visible'] ? 'Hide' : 'Show' ?></button>
                        </form>
                        <form method="post" class="d-inline" data-confirm="Delete this review permanently?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="review_id" value="<?= (int)$rv['review_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" data-no-loading><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reviews): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa-regular fa-star"></i>No reviews yet. Guests can review a stay after they check out.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
