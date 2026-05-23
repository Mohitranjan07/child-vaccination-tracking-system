<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('url_for')) {
    function url_for(string $path): string
    {
        return '/child-vaccination-tracking-system/' . ltrim($path, '/');
    }
}

if (!function_exists('safe_text')) {
    function safe_text($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$pageTitle = $pageTitle ?? 'VaxTrack';
$activeNav = $activeNav ?? '';
$userName = $_SESSION['user_name'] ?? 'User';
$userRole = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo safe_text($pageTitle); ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo url_for('assets/css/style.css'); ?>">

    <style>
        body {
            background: #f8f9fa;
        }

        .sidebar {
            width: 250px;
            min-height: calc(100vh - 56px);
            background: #ffffff;
            border-right: 1px solid #dee2e6;
        }

        .sidebar a {
            display: block;
            padding: 12px 18px;
            color: #111827;
            text-decoration: none;
            border-bottom: 1px solid #e5e7eb;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #0d6efd;
            color: #ffffff;
        }

        .main-content {
            flex: 1;
            padding: 24px;
            min-height: calc(100vh - 56px);
            background: #f8f9fa;
        }

        .card-stat {
            border-radius: 12px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?php echo url_for('index.php'); ?>">VaxTrack</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="topNavbar">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo url_for('index.php'); ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo url_for('about.php'); ?>">About</a>
                </li>

                <?php if ($userRole === 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url_for('admin/dashboard.php'); ?>">Admin</a>
                    </li>
                <?php elseif ($userRole === 'parent'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url_for('parent/dashboard.php'); ?>">Parent</a>
                    </li>
                <?php elseif ($userRole === 'health_worker'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url_for('health_worker/dashboard.php'); ?>">Health Worker</a>
                    </li>
                <?php endif; ?>
            </ul>

            <span class="navbar-text me-4">
                <?php echo safe_text($userName); ?>
            </span>

            <a class="nav-link text-white" href="<?php echo url_for('logout.php'); ?>">Logout</a>
        </div>
    </div>
</nav>

<div class="d-flex">

    <?php if ($userRole === 'admin'): ?>
        <aside class="sidebar p-3">
            <a class="<?php echo $activeNav === 'admin_dashboard' ? 'active' : ''; ?>" href="<?php echo url_for('admin/dashboard.php'); ?>">Dashboard</a>
            <a class="<?php echo $activeNav === 'manage_users' ? 'active' : ''; ?>" href="<?php echo url_for('admin/manage_users.php'); ?>">Manage Users</a>
            <a class="<?php echo $activeNav === 'manage_children' ? 'active' : ''; ?>" href="<?php echo url_for('admin/manage_children.php'); ?>">All Children</a>
            <a class="<?php echo $activeNav === 'manage_vaccines' ? 'active' : ''; ?>" href="<?php echo url_for('admin/manage_vaccines.php'); ?>">Manage Vaccines</a>
            <a class="<?php echo $activeNav === 'reports' ? 'active' : ''; ?>" href="<?php echo url_for('admin/reports.php'); ?>">Reports</a>
        </aside>
    <?php elseif ($userRole === 'parent'): ?>
        <aside class="sidebar p-3">
            <a class="<?php echo $activeNav === 'parent_dashboard' ? 'active' : ''; ?>" href="<?php echo url_for('parent/dashboard.php'); ?>">Dashboard</a>
            <a class="<?php echo $activeNav === 'my_children' ? 'active' : ''; ?>" href="<?php echo url_for('parent/my_children.php'); ?>">My Children</a>
            <a class="<?php echo $activeNav === 'add_child' ? 'active' : ''; ?>" href="<?php echo url_for('parent/add_child.php'); ?>">Add Child</a>
            <a class="<?php echo $activeNav === 'vaccination_schedule' ? 'active' : ''; ?>" href="<?php echo url_for('parent/vaccination_schedule.php'); ?>">Vaccination Schedule</a>
            <a class="<?php echo $activeNav === 'reminders' ? 'active' : ''; ?>" href="<?php echo url_for('parent/reminders.php'); ?>">Reminders</a>
            <a class="<?php echo $activeNav === 'history' ? 'active' : ''; ?>" href="<?php echo url_for('parent/history.php'); ?>">History</a>
        </aside>
    <?php elseif ($userRole === 'health_worker'): ?>
        <aside class="sidebar p-3">
            <a class="<?php echo $activeNav === 'worker_dashboard' ? 'active' : ''; ?>" href="<?php echo url_for('health_worker/dashboard.php'); ?>">Dashboard</a>
            <a class="<?php echo $activeNav === 'assigned_children' ? 'active' : ''; ?>" href="<?php echo url_for('health_worker/assigned_children.php'); ?>">Assigned Children</a>
            <a class="<?php echo $activeNav === 'due_vaccines' ? 'active' : ''; ?>" href="<?php echo url_for('health_worker/due_vaccines.php'); ?>">Due Vaccines</a>
            <a class="<?php echo $activeNav === 'missed_vaccines' ? 'active' : ''; ?>" href="<?php echo url_for('health_worker/missed_vaccines.php'); ?>">Missed Vaccines</a>
        </aside>
    <?php endif; ?>

    <main class="main-content">