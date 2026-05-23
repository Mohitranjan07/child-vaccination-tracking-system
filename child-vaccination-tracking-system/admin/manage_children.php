<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

syncVaccinationRecordStatuses($pdo);

$pageTitle = 'Manage Children';
$activeNav = 'admin_children';

$q = trim($_GET['q'] ?? '');
$highlight = (int) ($_GET['highlight'] ?? 0);

$sql = 'SELECT c.*, u.name AS parent_user_name,
        w.name AS worker_name
        FROM children c
        INNER JOIN users u ON u.id = c.parent_id
        LEFT JOIN users w ON w.id = c.assigned_health_worker';
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.full_name LIKE ? OR c.parent_name LIKE ? OR c.contact_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$children = $stmt->fetchAll();

$workers = $pdo->query("SELECT id, name FROM users WHERE role = 'health_worker' ORDER BY name ASC")->fetchAll();

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['assign_worker'])) {
    $childId = (int) ($_POST['child_id'] ?? 0);
    $workerId = (int) ($_POST['worker_id'] ?? 0);
    if ($childId <= 0) {
        $errors[] = 'Invalid child.';
    } else {
        $workerFk = $workerId > 0 ? $workerId : null;
        if ($workerFk) {
            $wchk = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'health_worker' LIMIT 1");
            $wchk->execute([$workerFk]);
            if (!$wchk->fetch()) {
                $errors[] = 'Invalid health worker.';
            }
        }
        if (!$errors) {
            $upd = $pdo->prepare('UPDATE children SET assigned_health_worker = ? WHERE id = ?');
            $upd->execute([$workerFk, $childId]);
            setFlash('success', 'Assignment updated.');
            redirect(url_for('admin/manage_children.php'));
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
<?php endforeach; ?>

<h1 class="h3 mb-3">All children</h1>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6 col-lg-4">
        <input class="form-control" type="search" name="q" placeholder="Search child, parent, phone, email" value="<?php echo sanitizeInput($q); ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Child</th>
                <th>DOB</th>
                <th>Parent</th>
                <th>Contact</th>
                <th>Progress</th>
                <th>Assigned worker</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($children as $c): ?>
                <?php $prog = childVaccinationProgress($pdo, (int) $c['id']); ?>
                <tr class="<?php echo $highlight === (int) $c['id'] ? 'table-primary' : ''; ?>">
                    <td><?php echo sanitizeInput($c['full_name']); ?></td>
                    <td><?php echo sanitizeInput($c['date_of_birth']); ?></td>
                    <td><?php echo sanitizeInput($c['parent_name']); ?><div class="small text-muted"><?php echo sanitizeInput($c['parent_user_name']); ?></div></td>
                    <td><?php echo sanitizeInput($c['contact_number']); ?></td>
                    <td style="min-width:140px">
                        <div class="small text-muted mb-1"><?php echo (int) $prog['completed']; ?> / <?php echo (int) $prog['total']; ?> doses</div>
                        <div class="progress" style="height:6px;">
                            <div class="progress-bar" role="progressbar" style="width: <?php echo (int) $prog['percent']; ?>%;"></div>
                        </div>
                    </td>
                    <td>
                        <form method="post" class="d-flex gap-1 align-items-center">
                            <input type="hidden" name="child_id" value="<?php echo (int) $c['id']; ?>">
                            <select class="form-select form-select-sm" name="worker_id">
                                <option value="0">Unassigned</option>
                                <?php foreach ($workers as $w): ?>
                                    <option value="<?php echo (int) $w['id']; ?>" <?php echo ((int) $c['assigned_health_worker'] === (int) $w['id']) ? 'selected' : ''; ?>><?php echo sanitizeInput($w['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-outline-primary" type="submit" name="assign_worker" value="1">Save</button>
                        </form>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="<?php echo url_for('parent/child_details.php?view=admin&child_id=' . (int) $c['id']); ?>">Details</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$children): ?>
                <tr><td colspan="7" class="text-muted">No children found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
