<?php

declare(strict_types=1);

/**
 * One-time installer: creates default users, sample child, and vaccination schedule.
 * Visit: http://localhost/child-vaccination-tracking-system/install.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Install | Child Vaccination Tracking System';
$hideNav = true;

$errors = [];
$done = false;

try {
    $check = $pdo->query("SELECT id FROM users WHERE email = 'admin@example.com' LIMIT 1");
    if ($check && $check->fetch()) {
        $done = true;
    }
} catch (Throwable $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}

if (!$done && empty($errors) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)');

        $stmt->execute([
            'System Admin',
            'admin@example.com',
            password_hash('admin123', PASSWORD_DEFAULT),
            'admin',
            '9990001111',
            'Admin Office',
        ]);

        $stmt->execute([
            'Sample Parent',
            'parent@example.com',
            password_hash('parent123', PASSWORD_DEFAULT),
            'parent',
            '9990002222',
            '123 Parent Street',
        ]);

        $stmt->execute([
            'Sample Health Worker',
            'worker@example.com',
            password_hash('worker123', PASSWORD_DEFAULT),
            'health_worker',
            '9990003333',
            'City Health Center',
        ]);

        $pStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $pStmt->execute(['parent@example.com']);
        $parentRow = $pStmt->fetch();
        $wStmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $wStmt->execute(['worker@example.com']);
        $workerRow = $wStmt->fetch();
        $parentId = (int) ($parentRow['id'] ?? 0);
        $workerId = (int) ($workerRow['id'] ?? 0);

        $cStmt = $pdo->prepare('INSERT INTO children (full_name, date_of_birth, gender, blood_group, parent_id, parent_name, contact_number, address, assigned_health_worker) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $cStmt->execute([
            'Aarav Sharma',
            '2020-03-10',
            'male',
            'O+',
            $parentId,
            'Sample Parent',
            '9990002222',
            '123 Parent Street',
            $workerId > 0 ? $workerId : null,
        ]);
        $childId = (int) $pdo->lastInsertId();

        generateVaccinationSchedule($pdo, $childId);

        $pdo->commit();
        $done = true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors[] = 'Install failed: ' . $e->getMessage();
    }
}

require __DIR__ . '/includes/header.php';
?>
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Installer</h1>
                    <?php foreach ($errors as $err): ?>
                        <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
                    <?php endforeach; ?>

                    <?php if ($done && empty($errors)): ?>
                        <p class="text-success">Installation completed (or already completed). Default accounts are ready.</p>
                        <ul class="small">
                            <li>Admin: admin@example.com / admin123</li>
                            <li>Parent: parent@example.com / parent123</li>
                            <li>Health worker: worker@example.com / worker123</li>
                        </ul>
                        <a class="btn btn-primary" href="<?php echo url_for('login.php'); ?>">Go to login</a>
                    <?php elseif (!$done): ?>
                        <?php if (!empty($errors)): ?>
                            <p class="text-muted">Fix the issues below, refresh the database if needed, then try again.</p>
                        <?php else: ?>
                            <p class="text-muted">This will create the default users and a sample child linked to the parent and health worker accounts.</p>
                        <?php endif; ?>
                        <form method="post">
                            <button class="btn btn-primary" type="submit">Run install</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php
require __DIR__ . '/includes/footer.php';
