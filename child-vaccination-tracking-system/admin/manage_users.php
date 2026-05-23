<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

$pageTitle = 'Manage Users';
$activeNav = 'admin_users';

$q = trim($_GET['q'] ?? '');
$sql = "SELECT id, name, email, role, phone, created_at FROM users WHERE role IN ('parent','health_worker')";
$params = [];
if ($q !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Manage users</h1>
    <a class="btn btn-primary" href="<?php echo url_for('admin/add_user.php'); ?>">Add user</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-6 col-lg-4">
        <input class="form-control" type="search" name="q" placeholder="Search name, email, or phone" value="<?php echo sanitizeInput($q); ?>">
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
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Phone</th>
                <th>Created</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo sanitizeInput($u['name']); ?></td>
                    <td><?php echo sanitizeInput($u['email']); ?></td>
                    <td><span class="badge bg-secondary"><?php echo sanitizeInput(str_replace('_', ' ', $u['role'])); ?></span></td>
                    <td><?php echo sanitizeInput($u['phone'] ?? ''); ?></td>
                    <td><?php echo sanitizeInput($u['created_at']); ?></td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo url_for('admin/edit_user.php?id=' . (int) $u['id']); ?>">Edit</a>
                        <a class="btn btn-sm btn-outline-danger" href="<?php echo url_for('admin/delete_user.php?id=' . (int) $u['id']); ?>">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td colspan="6" class="text-muted">No users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
