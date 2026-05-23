<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$isAdminView = (($_GET['view'] ?? '') === 'admin') && checkRole('admin');
if ($isAdminView) {
    requireRole('admin');
} else {
    requireRole('parent');
}

$childId = (int) ($_GET['child_id'] ?? $_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT c.*, u.name AS parent_account_name FROM children c INNER JOIN users u ON u.id = c.parent_id WHERE c.id = ? LIMIT 1');
$stmt->execute([$childId]);
$child = $stmt->fetch();
if (!$child) {
    redirect($isAdminView ? url_for('admin/manage_children.php') : url_for('parent/my_children.php'));
}
if (!$isAdminView && (int) $child['parent_id'] !== (int) $_SESSION['user_id']) {
    redirect(url_for('parent/my_children.php'));
}

syncVaccinationRecordStatuses($pdo, $childId);
refreshRemindersForChild($pdo, $childId);

$pageTitle = 'Child Details';
$activeNav = $isAdminView ? 'admin_children' : 'parent_children';

$prog = childVaccinationProgress($pdo, $childId);

$workerName = '';
if (!empty($child['assigned_health_worker'])) {
    $w = getUserById($pdo, (int) $child['assigned_health_worker']);
    $workerName = $w['name'] ?? '';
}

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <?php if ($isAdminView): ?>
        <a class="btn btn-link ps-0" href="<?php echo url_for('admin/manage_children.php'); ?>">&larr; Back to all children</a>
    <?php else: ?>
        <a class="btn btn-link ps-0" href="<?php echo url_for('parent/my_children.php'); ?>">&larr; Back to my children</a>
    <?php endif; ?>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h3 mb-1"><?php echo sanitizeInput($child['full_name']); ?></h1>
        <p class="text-muted mb-0">Parent on record: <?php echo sanitizeInput($child['parent_name']); ?> · Account: <?php echo sanitizeInput($child['parent_account_name']); ?></p>
    </div>
    <div class="text-end">
        <div class="small text-muted">Vaccination progress</div>
        <div class="fs-3 fw-semibold text-success"><?php echo (int) $prog['percent']; ?>%</div>
        <div class="small text-muted"><?php echo (int) $prog['completed']; ?> of <?php echo (int) $prog['total']; ?> doses</div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Profile</div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8"><?php echo sanitizeInput($child['date_of_birth']); ?></dd>
                    <dt class="col-sm-4">Gender</dt><dd class="col-sm-8"><?php echo sanitizeInput($child['gender']); ?></dd>
                    <dt class="col-sm-4">Blood group</dt><dd class="col-sm-8"><?php echo sanitizeInput($child['blood_group'] ?? '—'); ?></dd>
                    <dt class="col-sm-4">Contact</dt><dd class="col-sm-8"><?php echo sanitizeInput($child['contact_number']); ?></dd>
                    <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?php echo nl2br(sanitizeInput($child['address'] ?? '')); ?></dd>
                    <dt class="col-sm-4">Assigned worker</dt><dd class="col-sm-8"><?php echo $workerName !== '' ? sanitizeInput($workerName) : '—'; ?></dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Shortcuts</div>
            <div class="card-body d-grid gap-2">
                <?php if (!$isAdminView): ?>
                    <a class="btn btn-outline-primary" href="<?php echo url_for('parent/vaccination_schedule.php?child_id=' . $childId); ?>">Vaccination schedule</a>
                    <a class="btn btn-outline-secondary" href="<?php echo url_for('parent/history.php?child_id=' . $childId); ?>">Vaccination history</a>
                    <a class="btn btn-outline-secondary" href="<?php echo url_for('parent/edit_child.php?id=' . $childId); ?>">Edit child</a>
                <?php else: ?>
                    <p class="text-muted small mb-0">Parents manage day-to-day schedule views. Use admin reports for cross-child analytics.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
