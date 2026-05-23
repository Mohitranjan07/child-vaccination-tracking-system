<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('health_worker');

$workerId = (int) $_SESSION['user_id'];
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT * FROM children WHERE assigned_health_worker = ?';
$params = [$workerId];
if ($q !== '') {
    $sql .= ' AND (full_name LIKE ? OR parent_name LIKE ? OR contact_number LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY full_name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Assigned Children';
$activeNav = 'hw_assigned';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Assigned children</h1>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6 col-lg-4">
        <input class="form-control" type="search" name="q" placeholder="Search by child, parent name, or phone" value="<?php echo sanitizeInput($q); ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>Child</th><th>DOB</th><th>Parent</th><th>Contact</th><th>Progress</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $c): ?>
                <?php $prog = childVaccinationProgress($pdo, (int) $c['id']); ?>
                <tr>
                    <td><?php echo sanitizeInput($c['full_name']); ?></td>
                    <td><?php echo sanitizeInput($c['date_of_birth']); ?></td>
                    <td><?php echo sanitizeInput($c['parent_name']); ?></td>
                    <td><?php echo sanitizeInput($c['contact_number']); ?></td>
                    <td style="min-width:120px">
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar bg-success" style="width: <?php echo (int) $prog['percent']; ?>%;"></div>
                        </div>
                        <div class="small text-muted"><?php echo (int) $prog['percent']; ?>%</div>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo url_for('health_worker/child_schedule.php?child_id=' . (int) $c['id']); ?>">Schedule</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-muted">No assigned children. Ask an administrator to assign you from the admin panel.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
