<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, full_name FROM children WHERE id = ? AND parent_id = ? LIMIT 1');
$stmt->execute([$id, (int) $_SESSION['user_id']]);
$child = $stmt->fetch();
if (!$child) {
    redirect(url_for('parent/my_children.php'));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (($_POST['confirm'] ?? '') !== 'yes') {
        setFlash('error', 'Deletion not confirmed.');
        redirect(url_for('parent/my_children.php'));
    }
    $del = $pdo->prepare('DELETE FROM children WHERE id = ? AND parent_id = ?');
    $del->execute([$id, (int) $_SESSION['user_id']]);
    setFlash('success', 'Child removed.');
    redirect(url_for('parent/my_children.php'));
}

$pageTitle = 'Delete Child';
$activeNav = 'parent_children';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('parent/my_children.php'); ?>">&larr; Back</a>
</div>
<h1 class="h3 mb-3">Delete child</h1>
<p>This will remove <strong><?php echo sanitizeInput($child['full_name']); ?></strong> and all related vaccination records and reminders.</p>
<form method="post">
    <input type="hidden" name="confirm" value="yes">
    <button class="btn btn-danger" type="submit">Delete permanently</button>
    <a class="btn btn-outline-secondary" href="<?php echo url_for('parent/my_children.php'); ?>">Cancel</a>
</form>
<?php
require dirname(__DIR__) . '/includes/footer.php';
