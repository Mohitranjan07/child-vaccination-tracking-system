<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT vr.*, v.name AS vaccine_name, c.full_name AS child_name, c.id AS child_id
     FROM vaccination_records vr
     INNER JOIN vaccines v ON v.id = vr.vaccine_id
     INNER JOIN children c ON c.id = vr.child_id
     WHERE vr.id = ? AND c.assigned_health_worker = ?
     LIMIT 1'
);
$stmt->execute([$id, $workerId]);
$record = $stmt->fetch();
if (!$record) {
    redirect(url_for('health_worker/assigned_children.php'));
}

$pageTitle = 'Update Vaccination';
$activeNav = 'hw_assigned';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $completedDate = trim($_POST['completed_date'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');

    if ($completedDate === '') {
        $errors[] = 'Completed date is required when marking a vaccine as completed.';
    }

    if (!$errors) {
        $upd = $pdo->prepare('UPDATE vaccination_records SET completed_date = ?, remarks = ?, administered_by = ? WHERE id = ?');
        $upd->execute([$completedDate, $remarks !== '' ? $remarks : null, $workerId, $id]);
        syncVaccinationRecordStatuses($pdo, (int) $record['child_id']);
        markRemindersReadForVaccine($pdo, (int) $record['child_id'], (int) $record['vaccine_id']);
        refreshRemindersForChild($pdo, (int) $record['child_id']);
        setFlash('success', 'Vaccination record updated.');
        redirect(url_for('health_worker/child_schedule.php?child_id=' . (int) $record['child_id']));
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('health_worker/child_schedule.php?child_id=' . (int) $record['child_id']); ?>">&larr; Back to schedule</a>
</div>

<h1 class="h3 mb-3">Mark vaccination completed</h1>
<p class="text-muted"><?php echo sanitizeInput($record['child_name']); ?> · <?php echo sanitizeInput($record['vaccine_name']); ?> · Due <?php echo sanitizeInput($record['due_date']); ?></p>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label" for="completed_date">Completed date</label>
                <input class="form-control" type="date" id="completed_date" name="completed_date" required value="<?php echo sanitizeInput($_POST['completed_date'] ?? (new DateTimeImmutable('today'))->format('Y-m-d')); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="remarks">Remarks</label>
                <textarea class="form-control" id="remarks" name="remarks" rows="3"><?php echo sanitizeInput($_POST['remarks'] ?? ''); ?></textarea>
            </div>
            <button class="btn btn-primary" type="submit">Save completion</button>
        </form>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
