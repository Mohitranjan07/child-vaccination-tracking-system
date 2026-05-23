<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('admin');

$pageTitle = 'Add User';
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
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!$errors) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $errors[] = 'That email is already in use.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $phone, $address]);
            setFlash('success', 'User created successfully.');
            redirect(url_for('admin/manage_users.php'));
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-3">
    <a class="btn btn-link ps-0" href="<?php echo url_for('admin/manage_users.php'); ?>">&larr; Back to users</a>
</div>
<h1 class="h3 mb-3">Add user</h1>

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
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" required minlength="6">
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-primary" type="submit">Save user</button>
            </div>
        </form>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
