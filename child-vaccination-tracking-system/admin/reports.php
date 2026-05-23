<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

syncVaccinationRecordStatuses($pdo);

$pageTitle = 'Vaccination Reports';
$activeNav = 'admin_reports';

$childName = trim($_GET['child_name'] ?? '');
$parentName = trim($_GET['parent_name'] ?? '');
$contact = trim($_GET['contact'] ?? '');
$status = trim($_GET['status'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$dateField = $_GET['date_field'] ?? 'due';

$sql = 'SELECT vr.id, vr.due_date, vr.completed_date, vr.status, v.name AS vaccine_name,
        c.full_name AS child_name, c.parent_name, c.contact_number
        FROM vaccination_records vr
        INNER JOIN vaccines v ON v.id = vr.vaccine_id
        INNER JOIN children c ON c.id = vr.child_id
        WHERE 1=1';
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
if ($status !== '' && in_array($status, ['pending', 'completed', 'missed', 'upcoming'], true)) {
    $sql .= ' AND vr.status = ?';
    $params[] = $status;
}
if ($dateFrom !== '') {
    $col = $dateField === 'completed' ? 'vr.completed_date' : 'vr.due_date';
    $sql .= ' AND ' . $col . ' >= ?';
    $params[] = $dateFrom;
}
if ($dateTo !== '') {
    $col = $dateField === 'completed' ? 'vr.completed_date' : 'vr.due_date';
    $sql .= ' AND ' . $col . ' <= ?';
    $params[] = $dateTo;
}

$sql .= ' ORDER BY vr.due_date DESC, c.full_name ASC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-3">Reports</h1>
<p class="text-muted">Use filters for child-wise, parent-wise, contact-wise, status-wise, and date-wise views. Narrow the date field to due dates or completed dates.</p>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <a class="btn btn-outline-primary w-100" href="<?php echo url_for('admin/upcoming_report.php'); ?>">Upcoming report</a>
    </div>
    <div class="col-md-3">
        <a class="btn btn-outline-danger w-100" href="<?php echo url_for('admin/missed_report.php'); ?>">Missed report</a>
    </div>
    <div class="col-md-3">
        <a class="btn btn-outline-success w-100" href="<?php echo url_for('admin/completed_report.php'); ?>">Completed report</a>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form class="row g-3" method="get">
            <div class="col-md-4">
                <label class="form-label">Child name</label>
                <input class="form-control" name="child_name" value="<?php echo sanitizeInput($childName); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Parent / guardian name</label>
                <input class="form-control" name="parent_name" value="<?php echo sanitizeInput($parentName); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Contact number</label>
                <input class="form-control" name="contact" value="<?php echo sanitizeInput($contact); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" name="status">
                    <option value="">Any</option>
                    <?php foreach (['pending', 'upcoming', 'missed', 'completed'] as $s): ?>
                        <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date field</label>
                <select class="form-select" name="date_field">
                    <option value="due" <?php echo $dateField === 'due' ? 'selected' : ''; ?>>Due date</option>
                    <option value="completed" <?php echo $dateField === 'completed' ? 'selected' : ''; ?>>Completed date</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input class="form-control" type="date" name="date_from" value="<?php echo sanitizeInput($dateFrom); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input class="form-control" type="date" name="date_to" value="<?php echo sanitizeInput($dateTo); ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-primary" type="submit">Apply filters</button>
                <a class="btn btn-outline-secondary" href="<?php echo url_for('admin/reports.php'); ?>">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Child</th>
                <th>Parent</th>
                <th>Contact</th>
                <th>Vaccine</th>
                <th>Due</th>
                <th>Completed</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['child_name']); ?></td>
                    <td><?php echo sanitizeInput($r['parent_name']); ?></td>
                    <td><?php echo sanitizeInput($r['contact_number']); ?></td>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td><?php echo sanitizeInput($r['completed_date'] ?? ''); ?></td>
                    <td><span class="badge <?php echo statusBadgeClasses($r['status']); ?> badge-status"><?php echo ucfirst(sanitizeInput($r['status'])); ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-muted">No records match the selected filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">Showing up to 500 rows.</div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
