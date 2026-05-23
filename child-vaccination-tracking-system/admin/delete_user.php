<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? AND role IN ('parent','health_worker') LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    redirect(url_for('admin/manage_users.php'));
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    if ($confirm !== 'yes') {
        setFlash('error', 'Deletion not confirmed.');
        redirect(url_for('admin/manage_users.php'));
    }
    $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $del->execute([$id]);
    setFlash('success', 'User deleted.');
    redirect(url_for('admin/manage_users.php'));
}

$pageTitle = 'Delete User';
$activeNav = 'admin_users';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('admin/manage_users.php'); ?>">&larr; Back to users</a>
</div>
<h1 class="h3 mb-3">Delete user</h1>
<div class="alert alert-warning">This will remove the user and any dependent records governed by foreign keys (for example, children owned by a parent account).</div>
<p>You are about to delete <strong><?php echo sanitizeInput($user['name']); ?></strong> (<?php echo sanitizeInput($user['email']); ?>).</p>
<form method="post">
    <input type="hidden" name="confirm" value="yes">
    <button class="btn btn-danger" type="submit">Delete permanently</button>
    <a class="btn btn-outline-secondary" href="<?php echo url_for('admin/manage_users.php'); ?>">Cancel</a>
</form>
<?php
require dirname(__DIR__) . '/includes/footer.php';
