<?php

declare(strict_types=1);

$reminderCount = 0;
if (isset($pdo) && checkRole('parent')) {
    $reminderCount = getUnreadReminderCount($pdo, (int) $_SESSION['user_id']);
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="<?php echo url_for('index.php'); ?>">VaxTrack</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="<?php echo url_for('index.php'); ?>">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="<?php echo url_for('about.php'); ?>">About</a></li>
                <?php if (isLoggedIn()): ?>
                    <?php if (checkRole('admin')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo url_for('admin/dashboard.php'); ?>">Admin</a></li>
                    <?php elseif (checkRole('parent')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo url_for('parent/dashboard.php'); ?>">Parent</a></li>
                    <?php elseif (checkRole('health_worker')): ?>
                        <li class="nav-item"><a class="nav-link" href="<?php echo url_for('health_worker/dashboard.php'); ?>">Health Worker</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (isLoggedIn()): ?>
                    <?php if (checkRole('parent') && $reminderCount > 0): ?>
                        <li class="nav-item me-2">
                            <a class="btn btn-light btn-sm position-relative mt-1" href="<?php echo url_for('parent/reminders.php'); ?>">
                                Reminders
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo (int) $reminderCount; ?></span>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item"><span class="navbar-text me-3 text-white-50 small"><?php echo sanitizeInput($_SESSION['user_name'] ?? ''); ?></span></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo url_for('logout.php'); ?>">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo url_for('login.php'); ?>">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?php echo url_for('register.php'); ?>">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
