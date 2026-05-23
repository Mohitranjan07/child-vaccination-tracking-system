<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$parentId = (int) $_SESSION['user_id'];
$childFilter = (int) ($_GET['child_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');

if ($childFilter > 0) {
    $chk = $pdo->prepare('SELECT id FROM children WHERE id = ? AND parent_id = ? LIMIT 1');
    $chk->execute([$childFilter, $parentId]);
    if (!$chk->fetch()) {
        $childFilter = 0;
    }
}

$sql = 'SELECT vr.*, v.name AS vaccine_name, c.full_name AS child_name
        FROM vaccination_records vr
        INNER JOIN vaccines v ON v.id = vr.vaccine_id
        INNER JOIN children c ON c.id = vr.child_id
        WHERE c.parent_id = ?';
$params = [$parentId];
if ($childFilter > 0) {
    $sql .= ' AND c.id = ?';
    $params[] = $childFilter;
}
if ($statusFilter !== '' && in_array($statusFilter, ['pending', 'completed', 'missed', 'upcoming'], true)) {
    $sql .= ' AND vr.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY COALESCE(vr.completed_date, vr.due_date) DESC, vr.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$children = $pdo->prepare('SELECT id, full_name FROM children WHERE parent_id = ? ORDER BY full_name ASC');
$children->execute([$parentId]);
$childRows = $children->fetchAll();

$pageTitle = 'Vaccination History';
$activeNav = 'parent_history';

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-3">Vaccination history</h1>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-4">
        <label class="form-label small text-muted">Child</label>
        <select class="form-select" name="child_id" onchange="this.form.submit()">
            <option value="0">All children</option>
            <?php foreach ($childRows as $c): ?>
                <option value="<?php echo (int) $c['id']; ?>" <?php echo $childFilter === (int) $c['id'] ? 'selected' : ''; ?>><?php echo sanitizeInput($c['full_name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label small text-muted">Status</label>
        <select class="form-select" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (['pending', 'upcoming', 'missed', 'completed'] as $s): ?>
                <option value="<?php echo $s; ?>" <?php echo $statusFilter === $s ? 'selected' : ''; ?>><?php echo ucfirst($s); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <button class="btn btn-outline-secondary" type="submit">Apply</button>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Child</th>
                <th>Vaccine</th>
                <th>Due</th>
                <th>Completed</th>
                <th>Remarks</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo sanitizeInput($r['child_name']); ?></td>
                    <td><?php echo sanitizeInput($r['vaccine_name']); ?></td>
                    <td><?php echo sanitizeInput($r['due_date']); ?></td>
                    <td><?php echo sanitizeInput($r['completed_date'] ?? '—'); ?></td>
                    <td><?php echo sanitizeInput($r['remarks'] ?? '—'); ?></td>
                    <td><span class="badge <?php echo statusBadgeClasses($r['status']); ?>"><?php echo ucfirst($r['status']); ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-muted">No history rows match your filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
