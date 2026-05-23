<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$parentId = (int) $_SESSION['user_id'];
syncVaccinationRecordStatuses($pdo);

$childStmt = $pdo->prepare('SELECT id FROM children WHERE parent_id = ?');
$childStmt->execute([$parentId]);
$childIds = array_map(static fn ($r) => (int) $r['id'], $childStmt->fetchAll());
foreach ($childIds as $cid) {
    refreshRemindersForChild($pdo, $cid);
}

$pageTitle = 'Parent Dashboard';
$activeNav = 'parent_dashboard';

$childCount = count($childIds);

$counts = [
    'upcoming' => 0,
    'missed' => 0,
    'completed' => 0,
];
if ($childIds) {
    $in = implode(',', array_fill(0, count($childIds), '?'));
    $stmt = $pdo->prepare("SELECT status, COUNT(*) AS c FROM vaccination_records WHERE child_id IN ($in) GROUP BY status");
    $stmt->execute($childIds);
    while ($row = $stmt->fetch()) {
        $counts[$row['status']] = (int) $row['c'];
    }
}

$reminders = $pdo->prepare('SELECT r.*, v.name AS vaccine_name, c.full_name AS child_name FROM reminders r INNER JOIN vaccines v ON v.id = r.vaccine_id INNER JOIN children c ON c.id = r.child_id WHERE r.parent_id = ? ORDER BY r.is_read ASC, r.due_date ASC LIMIT 6');
$reminders->execute([$parentId]);
$reminderRows = $reminders->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-4">Parent dashboard</h1>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">My children</div>
                <div class="display-6 fw-semibold text-primary"><?php echo (int) $childCount; ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Upcoming doses</div>
                <div class="display-6 fw-semibold text-primary"><?php echo (int) ($counts['upcoming'] ?? 0); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Missed doses</div>
                <div class="display-6 fw-semibold text-danger"><?php echo (int) ($counts['missed'] ?? 0); ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <div class="text-muted small">Completed doses</div>
                <div class="display-6 fw-semibold text-success"><?php echo (int) ($counts['completed'] ?? 0); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent reminders</span>
                <a class="small" href="<?php echo url_for('parent/reminders.php'); ?>">View all</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php if (!$reminderRows): ?>
                    <li class="list-group-item text-muted">No reminders yet.</li>
                <?php endif; ?>
                <?php foreach ($reminderRows as $rm): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-semibold"><?php echo sanitizeInput($rm['child_name']); ?></div>
                            <div class="small text-muted"><?php echo sanitizeInput($rm['message']); ?></div>
                        </div>
                        <?php if (!(int) $rm['is_read']): ?>
                            <span class="badge text-bg-primary">New</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Quick actions</h2>
                <a class="btn btn-primary w-100 mb-2" href="<?php echo url_for('parent/add_child.php'); ?>">Add a child</a>
                <a class="btn btn-outline-primary w-100 mb-2" href="<?php echo url_for('parent/my_children.php'); ?>">View my children</a>
                <a class="btn btn-outline-secondary w-100" href="<?php echo url_for('parent/vaccination_schedule.php'); ?>">Vaccination schedules</a>
            </div>
        </div>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
