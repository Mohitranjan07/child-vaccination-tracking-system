<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$parentId = (int) $_SESSION['user_id'];

if (isset($_GET['read'], $_GET['id'])) {
    $rid = (int) $_GET['id'];
    $stmt = $pdo->prepare('UPDATE reminders SET is_read = 1 WHERE id = ? AND parent_id = ?');
    $stmt->execute([$rid, $parentId]);
    setFlash('success', 'Reminder marked as read.');
    redirect(url_for('parent/reminders.php'));
}

$childIdsStmt = $pdo->prepare('SELECT id FROM children WHERE parent_id = ?');
$childIdsStmt->execute([$parentId]);
$childIds = array_map(static fn ($r) => (int) $r['id'], $childIdsStmt->fetchAll());
foreach ($childIds as $cid) {
    syncVaccinationRecordStatuses($pdo, $cid);
    refreshRemindersForChild($pdo, $cid);
}

$list = $pdo->prepare('SELECT r.*, v.name AS vaccine_name, c.full_name AS child_name FROM reminders r INNER JOIN vaccines v ON v.id = r.vaccine_id INNER JOIN children c ON c.id = r.child_id WHERE r.parent_id = ? ORDER BY r.is_read ASC, r.due_date ASC');
$list->execute([$parentId]);
$rows = $list->fetchAll();

$pageTitle = 'Reminders';
$activeNav = 'parent_reminders';

require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>

<h1 class="h3 mb-3">Reminders</h1>
<p class="text-muted">Upcoming doses within the next seven days and missed doses generate reminders. Duplicates are prevented per child, vaccine, and reminder type.</p>

<div class="list-group shadow-sm">
    <?php if (!$rows): ?>
        <div class="list-group-item text-muted">You have no reminders.</div>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <div class="list-group-item d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-semibold"><?php echo sanitizeInput($r['child_name']); ?> · <?php echo sanitizeInput($r['vaccine_name']); ?></div>
                <div class="small text-muted"><?php echo sanitizeInput($r['message']); ?></div>
                <div class="small"><span class="badge text-bg-<?php echo $r['type'] === 'missed' ? 'danger' : 'primary'; ?>"><?php echo ucfirst(sanitizeInput($r['type'])); ?></span></div>
            </div>
            <div class="text-end">
                <?php if (!(int) $r['is_read']): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo url_for('parent/reminders.php?read=1&id=' . (int) $r['id']); ?>">Mark read</a>
                <?php else: ?>
                    <span class="badge text-bg-secondary">Read</span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
