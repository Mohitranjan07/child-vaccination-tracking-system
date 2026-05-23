<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
syncVaccinationRecordStatuses($pdo);

$sql = "SELECT vr.*, v.name AS vaccine_name, c.full_name AS child_name
        FROM vaccination_records vr
        INNER JOIN vaccines v ON v.id = vr.vaccine_id
        INNER JOIN children c ON c.id = vr.child_id
        WHERE c.assigned_health_worker = ?
          AND vr.status = 'missed'
        ORDER BY vr.due_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$workerId]);
$rows = $stmt->fetchAll();

$pageTitle = 'Missed Vaccines';
$activeNav = 'hw_missed';

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-3">Missed vaccines</h1>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
            <tr><th>Child</th><th>Vaccine</th><th>Was due</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['child_name']); ?></td>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-primary" href="<?php echo url_for('health_worker/update_vaccination.php?id=' . (int) $r['id']); ?>">Record catch-up dose</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="4" class="text-muted">No missed doses for assigned children.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
