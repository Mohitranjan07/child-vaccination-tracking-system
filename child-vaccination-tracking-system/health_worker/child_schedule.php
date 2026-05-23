<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
$childId = (int) ($_GET['child_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM children WHERE id = ? AND assigned_health_worker = ? LIMIT 1');
$stmt->execute([$childId, $workerId]);
$child = $stmt->fetch();
if (!$child) {
    redirect(url_for('health_worker/assigned_children.php'));
}

syncVaccinationRecordStatuses($pdo, $childId);

$recStmt = $pdo->prepare(
    'SELECT vr.*, v.name AS vaccine_name
     FROM vaccination_records vr
     INNER JOIN vaccines v ON v.id = vr.vaccine_id
     WHERE vr.child_id = ?
     ORDER BY vr.due_date ASC, v.name ASC'
);
$recStmt->execute([$childId]);
$records = $recStmt->fetchAll();

$pageTitle = 'Child Schedule';
$activeNav = 'hw_assigned';

require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('health_worker/assigned_children.php'); ?>">&larr; Back</a>
</div>

<h1 class="h3 mb-1"><?php echo sanitizeInput($child['full_name']); ?></h1>
<p class="text-muted mb-4">Vaccination schedule · Parent: <?php echo sanitizeInput($child['parent_name']); ?> · <?php echo sanitizeInput($child['contact_number']); ?></p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>Vaccine</th><th>Due</th><th>Status</th><th>Completed</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($records as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td><span class="badge <?php echo statusBadgeClasses($r['status']); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                    <td><?php echo sanitizeInput($r['completed_date'] ?? '—'); ?></td>
                    <td class="text-end">
                        <?php if ($r['status'] !== 'completed'): ?>
                            <a class="btn btn-sm btn-primary" href="<?php echo url_for('health_worker/update_vaccination.php?id=' . (int) $r['id']); ?>">Update</a>
                        <?php else: ?>
                            <span class="text-muted small">Done</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
