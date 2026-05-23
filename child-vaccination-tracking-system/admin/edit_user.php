<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, name, email, role, phone, address FROM users WHERE id = ? AND role IN ('parent','health_worker') LIMIT 1");
$stmt->execute([$id]);
$user = $stmt->fetch();
if (!$user) {
    redirect(url_for('admin/manage_users.php'));
}

$pageTitle = 'Edit User';
$activeNav = 'admin_users';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $role = $_POST['role'] ?? 'parent';
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if ($email === '' || !validateEmail($email)) {
        $errors[] = 'Valid email is required.';
    }
    if ($phone === '' || !validatePhone($phone)) {
        $errors[] = 'Valid phone number is required.';
    }
    if (!in_array($role, ['parent', 'health_worker'], true)) {
        $errors[] = 'Invalid role selected.';
    }
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters when provided.';
    }

    if (!$errors) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $dup->execute([$email, $id]);
        if ($dup->fetch()) {
            $errors[] = 'That email is already in use.';
        } else {
            if ($password !== '') {
                $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, phone = ?, address = ?, password = ? WHERE id = ?');
                $upd->execute([$name, $email, $role, $phone, $address, password_hash($password, PASSWORD_DEFAULT), $id]);
            } else {
                $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, role = ?, phone = ?, address = ? WHERE id = ?');
                $upd->execute([$name, $email, $role, $phone, $address, $id]);
            }
            setFlash('success', 'User updated successfully.');
            redirect(url_for('admin/manage_users.php'));
        }
    }
} else {
    $_POST = $user;
}

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('admin/manage_users.php'); ?>">&larr; Back to users</a>
</div>
<h1 class="h3 mb-3">Edit user</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" required value="<?php echo sanitizeInput($_POST['name'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" name="email" type="email" required value="<?php echo sanitizeInput($_POST['email'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone</label>
                    <input class="form-control" id="phone" name="phone" required value="<?php echo sanitizeInput($_POST['phone'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="parent" <?php echo (($_POST['role'] ?? '') === 'parent') ? 'selected' : ''; ?>>Parent</option>
                        <option value="health_worker" <?php echo (($_POST['role'] ?? '') === 'health_worker') ? 'selected' : ''; ?>>Health worker</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo sanitizeInput($_POST['address'] ?? ''); ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">New password (optional)</label>
                    <input class="form-control" id="password" name="password" type="password" minlength="6">
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-primary" type="submit">Update user</button>
            </div>
        </form>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
