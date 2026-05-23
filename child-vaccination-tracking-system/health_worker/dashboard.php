<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
syncVaccinationRecordStatuses($pdo);

$pageTitle = 'Health Worker Dashboard';
$activeNav = 'hw_dashboard';

$cntStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM children WHERE assigned_health_worker = ?');
$cntStmt->execute([$workerId]);
$assignedCount = (int) $cntStmt->fetch()['c'];

$today = (new DateTimeImmutable('today'))->format('Y-m-d');

$dueTodayStmt = $pdo->prepare(
    "SELECT COUNT(*) AS c FROM vaccination_records vr
     INNER JOIN children c ON c.id = vr.child_id
     WHERE c.assigned_health_worker = ?
       AND vr.completed_date IS NULL
       AND vr.due_date = ?"
);
$dueTodayStmt->execute([$workerId, $today]);
$dueToday = (int) $dueTodayStmt->fetch()['c'];

$missedStmt = $pdo->prepare(
    "SELECT COUNT(*) AS c FROM vaccination_records vr
     INNER JOIN children c ON c.id = vr.child_id
     WHERE c.assigned_health_worker = ?
       AND vr.status = 'missed'"
);
$missedStmt->execute([$workerId]);
$missedCount = (int) $missedStmt->fetch()['c'];

$recentDone = $pdo->prepare(
    "SELECT vr.completed_date, v.name AS vaccine_name, c.full_name AS child_name
     FROM vaccination_records vr
     INNER JOIN vaccines v ON v.id = vr.vaccine_id
     INNER JOIN children c ON c.id = vr.child_id
     WHERE c.assigned_health_worker = ?
       AND vr.status = 'completed'
     ORDER BY vr.completed_date DESC, vr.id DESC
     LIMIT 6"
);
$recentDone->execute([$workerId]);
$recentRows = $recentDone->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-4">Health worker dashboard</h1>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Assigned children</div>
                <div class="display-6 fw-semibold text-primary"><?php echo $assignedCount; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Doses due today</div>
                <div class="display-6 fw-semibold text-primary"><?php echo $dueToday; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Missed doses</div>
                <div class="display-6 fw-semibold text-danger"><?php echo $missedCount; ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Recently completed</div>
            <ul class="list-group list-group-flush">
                <?php if (!$recentRows): ?>
                    <li class="list-group-item text-muted">No completed doses yet.</li>
                <?php endif; ?>
                <?php foreach ($recentRows as $r): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <div>
                            <div class="fw-semibold"><?php echo sanitizeInput($r['child_name']); ?></div>
                            <div class="small text-muted"><?php echo sanitizeInput($r['vaccine_name']); ?></div>
                        </div>
                        <div class="small text-muted"><?php echo sanitizeInput($r['completed_date'] ?? ''); ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-body d-grid gap-2">
                <a class="btn btn-primary" href="<?php echo url_for('health_worker/assigned_children.php'); ?>">Assigned children</a>
                <a class="btn btn-outline-primary" href="<?php echo url_for('health_worker/due_vaccines.php'); ?>">Due vaccines</a>
                <a class="btn btn-outline-danger" href="<?php echo url_for('health_worker/missed_vaccines.php'); ?>">Missed vaccines</a>
            </div>
        </div>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
