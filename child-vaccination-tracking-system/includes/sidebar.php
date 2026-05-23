<?php

declare(strict_types=1);

$activeNav = $activeNav ?? '';
$role = $_SESSION['user_role'] ?? '';

function nav_active(string $key, string $activeNav): string
{
    return $key === $activeNav ? 'active fw-semibold' : '';
}
?>
<div class="list-group list-group-flush">
    <?php if ($role === 'admin'): ?>
        <a class="list-group-item list-group-item-action <?php echo nav_active('admin_dashboard', $activeNav); ?>" href="<?php echo url_for('admin/dashboard.php'); ?>">Dashboard</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('admin_users', $activeNav); ?>" href="<?php echo url_for('admin/manage_users.php'); ?>">Manage Users</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('admin_children', $activeNav); ?>" href="<?php echo url_for('admin/manage_children.php'); ?>">All Children</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('admin_vaccines', $activeNav); ?>" href="<?php echo url_for('admin/manage_vaccines.php'); ?>">Manage Vaccines</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('admin_reports', $activeNav); ?>" href="<?php echo url_for('admin/reports.php'); ?>">Reports</a>
    <?php elseif ($role === 'parent'): ?>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_dashboard', $activeNav); ?>" href="<?php echo url_for('parent/dashboard.php'); ?>">Dashboard</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_children', $activeNav); ?>" href="<?php echo url_for('parent/my_children.php'); ?>">My Children</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_add_child', $activeNav); ?>" href="<?php echo url_for('parent/add_child.php'); ?>">Add Child</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_reminders', $activeNav); ?>" href="<?php echo url_for('parent/reminders.php'); ?>">Reminders</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_history', $activeNav); ?>" href="<?php echo url_for('parent/history.php'); ?>">Vaccination history</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('parent_profile', $activeNav); ?>" href="<?php echo url_for('parent/profile.php'); ?>">Profile</a>
    <?php elseif ($role === 'health_worker'): ?>
        <a class="list-group-item list-group-item-action <?php echo nav_active('hw_dashboard', $activeNav); ?>" href="<?php echo url_for('health_worker/dashboard.php'); ?>">Dashboard</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('hw_assigned', $activeNav); ?>" href="<?php echo url_for('health_worker/assigned_children.php'); ?>">Assigned Children</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('hw_due', $activeNav); ?>" href="<?php echo url_for('health_worker/due_vaccines.php'); ?>">Due Vaccines</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('hw_missed', $activeNav); ?>" href="<?php echo url_for('health_worker/missed_vaccines.php'); ?>">Missed Vaccines</a>
        <a class="list-group-item list-group-item-action <?php echo nav_active('hw_profile', $activeNav); ?>" href="<?php echo url_for('health_worker/profile.php'); ?>">Profile</a>
    <?php endif; ?>
</div>
