<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

syncVaccinationRecordStatuses($pdo);

$pageTitle = 'Completed Vaccination Report';
$activeNav = 'admin_reports';

$childName = trim($_GET['child_name'] ?? '');
$parentName = trim($_GET['parent_name'] ?? '');
$contact = trim($_GET['contact'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');

$sql = "SELECT vr.id, vr.due_date, vr.completed_date, vr.status, v.name AS vaccine_name,
        c.full_name AS child_name, c.parent_name, c.contact_number
        FROM vaccination_records vr
        INNER JOIN vaccines v ON v.id = vr.vaccine_id
        INNER JOIN children c ON c.id = vr.child_id
        WHERE vr.status = 'completed'";
$params = [];

if ($childName !== '') {
    $sql .= ' AND c.full_name LIKE ?';
    $params[] = '%' . $childName . '%';
}
if ($parentName !== '') {
    $sql .= ' AND c.parent_name LIKE ?';
    $params[] = '%' . $parentName . '%';
}
if ($contact !== '') {
    $sql .= ' AND c.contact_number LIKE ?';
    $params[] = '%' . $contact . '%';
}
if ($dateFrom !== '') {
    $sql .= ' AND vr.completed_date >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $sql .= ' AND vr.completed_date <= ?';
    $params[] = $dateTo;
}
$sql .= ' ORDER BY vr.completed_date DESC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Completed vaccination report</h1>
    <a class="btn btn-outline-secondary btn-sm" href="<?php echo url_for('admin/reports.php'); ?>">Back to reports</a>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form class="row g-3" method="get">
            <div class="col-md-4">
                <label class="form-label">Child name</label>
                <input class="form-control" name="child_name" value="<?php echo sanitizeInput($childName); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Parent name</label>
                <input class="form-control" name="parent_name" value="<?php echo sanitizeInput($parentName); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Contact</label>
                <input class="form-control" name="contact" value="<?php echo sanitizeInput($contact); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Completed from</label>
                <input class="form-control" type="date" name="date_from" value="<?php echo sanitizeInput($dateFrom); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Completed to</label>
                <input class="form-control" type="date" name="date_to" value="<?php echo sanitizeInput($dateTo); ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Filter</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light"><tr><th>Child</th><th>Parent</th><th>Contact</th><th>Vaccine</th><th>Due</th><th>Completed</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['child_name']); ?></td>
                    <td><?php echo sanitizeInput($r['parent_name']); ?></td>
                    <td><?php echo sanitizeInput($r['contact_number']); ?></td>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td><?php echo sanitizeInput($r['completed_date'] ?? ''); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-muted">No completed records.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
