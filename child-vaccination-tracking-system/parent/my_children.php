<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$pageTitle = 'My Children';
$activeNav = 'parent_children';

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT * FROM children WHERE parent_id = ?';
$params = [(int) $_SESSION['user_id']];
if ($q !== '') {
    $sql .= ' AND (full_name LIKE ? OR parent_name LIKE ? OR contact_number LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$children = $stmt->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">My children</h1>
    <a class="btn btn-primary" href="<?php echo url_for('parent/add_child.php'); ?>">Add child</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6 col-lg-4">
        <input class="form-control" type="search" name="q" placeholder="Search by child, parent name, or phone" value="<?php echo sanitizeInput($q); ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
    </div>
</form>

<div class="row g-3">
    <?php foreach ($children as $c): ?>
        <?php $prog = childVaccinationProgress($pdo, (int) $c['id']); ?>
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column">
                    <h2 class="h5"><?php echo sanitizeInput($c['full_name']); ?></h2>
                    <p class="text-muted small mb-2">DOB: <?php echo sanitizeInput($c['date_of_birth']); ?> · <?php echo sanitizeInput($c['gender']); ?></p>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Progress</span>
                            <span><?php echo (int) $prog['percent']; ?>%</span>
                        </div>
                        <div class="progress" style="height:8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo (int) $prog['percent']; ?>%;"></div>
                        </div>
                    </div>
                    <div class="mt-auto d-flex gap-2">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo url_for('parent/child_details.php?id=' . (int) $c['id']); ?>">Details</a>
                        <a class="btn btn-sm btn-outline-secondary" href="<?php echo url_for('parent/edit_child.php?id=' . (int) $c['id']); ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger" href="<?php echo url_for('parent/delete_child.php?id=' . (int) $c['id']); ?>">Delete</a>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$children): ?>
        <p class="text-muted">No children yet. <a href="<?php echo url_for('parent/add_child.php'); ?>">Add your first child</a>.</p>
    <?php endif; ?>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
