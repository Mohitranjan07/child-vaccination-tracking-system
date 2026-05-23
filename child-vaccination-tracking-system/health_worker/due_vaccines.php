<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
syncVaccinationRecordStatuses($pdo);

$today = (new DateTimeImmutable('today'))->format('Y-m-d');
$end = (new DateTimeImmutable('today'))->modify('+7 days')->format('Y-m-d');

$sql = "SELECT vr.*, v.name AS vaccine_name, c.full_name AS child_name, c.id AS child_id
        FROM vaccination_records vr
        INNER JOIN vaccines v ON v.id = vr.vaccine_id
        INNER JOIN children c ON c.id = vr.child_id
        WHERE c.assigned_health_worker = ?
          AND vr.completed_date IS NULL
          AND vr.due_date <= ?
        ORDER BY vr.due_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$workerId, $end]);
$rows = $stmt->fetchAll();

$pageTitle = 'Due Vaccines';
$activeNav = 'hw_due';

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-3">Due vaccines</h1>
<p class="text-muted">Shows pending, upcoming, or missed doses through the next seven days that are not yet completed for your assigned children.</p>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
            <tr><th>Child</th><th>Vaccine</th><th>Due</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['child_name']); ?></td>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td><span class="badge <?php echo statusBadgeClasses($r['status']); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo url_for('health_worker/update_vaccination.php?id=' . (int) $r['id']); ?>">Update</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-muted">No due items in this window.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
