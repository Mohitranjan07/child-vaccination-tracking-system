<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(url_for('index.php'));
}

$pageTitle = 'Register | Child Vaccination Tracking System';
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if ($email === '' || !validateEmail($email)) {
        $errors[] = 'A valid email is required.';
    }
    if ($phone === '' || !validatePhone($phone)) {
        $errors[] = 'Please enter a valid phone number (7-15 digits).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if (!$errors) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $dup->execute([$email]);
        if ($dup->fetch()) {
            $errors[] = 'That email is already registered.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'parent',
                $phone,
                $address,
            ]);
            setFlash('success', 'Registration successful. You can log in now.');
            redirect(url_for('login.php'));
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Parent registration</h1>
                <p class="text-muted small">New accounts are created with the parent role. Administrators add health worker accounts from the admin panel.</p>
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?php echo sanitizeInput($err); ?></div>
                <?php endforeach; ?>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="name">Full name</label>
                        <input class="form-control" type="text" name="name" id="name" required value="<?php echo sanitizeInput($_POST['name'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" name="email" id="email" required value="<?php echo sanitizeInput($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone</label>
                        <input class="form-control" type="text" name="phone" id="phone" required value="<?php echo sanitizeInput($_POST['phone'] ?? ''); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="address">Address</label>
                        <textarea class="form-control" name="address" id="address" rows="2"><?php echo sanitizeInput($_POST['address'] ?? ''); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="password">Password</label>
                            <input class="form-control" type="password" name="password" id="password" required minlength="6">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="confirm_password">Confirm password</label>
                            <input class="form-control" type="password" name="confirm_password" id="confirm_password" required minlength="6">
                        </div>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Create account</button>
                </form>
                <p class="small text-muted mt-3 mb-0">Already registered? <a href="<?php echo url_for('login.php'); ?>">Login</a>.</p>
            </div>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
