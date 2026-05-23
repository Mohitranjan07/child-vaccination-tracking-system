<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    $role = $_SESSION['user_role'];
    if ($role === 'admin') {
        redirect(url_for('admin/dashboard.php'));
    }
    if ($role === 'parent') {
        redirect(url_for('parent/dashboard.php'));
    }
    if ($role === 'health_worker') {
        redirect(url_for('health_worker/dashboard.php'));
    }
}

$pageTitle = 'Login | Child Vaccination Tracking System';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || !validateEmail($email)) {
        $errors[] = 'A valid email is required.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Invalid email or password.';
        } else {
            loginUser($user);
            if ($user['role'] === 'admin') {
                redirect(url_for('admin/dashboard.php'));
            }
            if ($user['role'] === 'parent') {
                redirect(url_for('parent/dashboard.php'));
            }
            redirect(url_for('health_worker/dashboard.php'));
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Login</h1>
                <?php if ($msg = flash('success')): ?>
                    <div class="alert alert-success py-2"><?php echo sanitizeInput($msg); ?></div>
                <?php endif; ?>
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?php echo sanitizeInput($err); ?></div>
                <?php endforeach; ?>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" name="email" id="email" required value="<?php echo sanitizeInput($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" type="password" name="password" id="password" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Sign in</button>
                </form>
                <p class="small text-muted mt-3 mb-0">New parent? <a href="<?php echo url_for('register.php'); ?>">Create an account</a>.</p>
            </div>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
