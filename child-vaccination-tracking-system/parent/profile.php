<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$user = getUserById($pdo, (int) $_SESSION['user_id']);
if (!$user) {
    redirect(url_for('logout.php'));
}

$pageTitle = 'My Profile';
$activeNav = 'parent_profile';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if ($phone === '' || !validatePhone($phone)) {
        $errors[] = 'Valid phone number is required.';
    }
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters when changing it.';
    }

    if (!$errors) {
        if ($password !== '') {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, password = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $address, password_hash($password, PASSWORD_DEFAULT), (int) $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?');
            $stmt->execute([$name, $phone, $address, (int) $_SESSION['user_id']]);
        }
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profile updated.');
        redirect(url_for('parent/profile.php'));
    }
} else {
    $_POST = $user;
}

require dirname(__DIR__) . '/includes/header.php';
?>
<?php if ($msg = flash('success')): ?>
    <div class="alert alert-success"><?php echo sanitizeInput($msg); ?></div>
<?php endif; ?>

<h1 class="h3 mb-3">Profile</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" novalidate>
            <div class="mb-3">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control" id="name" name="name" required value="<?php echo sanitizeInput($_POST['name'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" value="<?php echo sanitizeInput($user['email']); ?>" disabled>
                <div class="form-text">Email cannot be changed here. Ask an administrator if you need help.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control" id="phone" name="phone" required value="<?php echo sanitizeInput($_POST['phone'] ?? ''); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="address">Address</label>
                <textarea class="form-control" id="address" name="address" rows="2"><?php echo sanitizeInput($_POST['address'] ?? ''); ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">New password (optional)</label>
                <input class="form-control" id="password" name="password" type="password" minlength="6">
            </div>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
