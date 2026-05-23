<?php

declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once dirname(__DIR__) . '/config/database.php';

$functionsFile = dirname(__DIR__) . '/includes/functions.php';
if (file_exists($functionsFile)) {
    require_once $functionsFile;
}

require_once dirname(__DIR__) . '/includes/auth.php';

requireRole('admin');

if (!isset($pdo) || !$pdo instanceof PDO) {
    die('Database connection error: $pdo is not available. Check config/database.php');
}

if (function_exists('syncVaccinationRecordStatuses')) {
    syncVaccinationRecordStatuses($pdo);
}

$pageTitle = 'Admin Dashboard';
$activeNav = 'admin_dashboard';

function dashboardEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function dashboardUrl(string $path): string
{
    if (function_exists('url_for')) {
        return url_for($path);
    }

    return '../' . ltrim($path, '/');
}

function dashboardCount(PDO $pdo, string $sql): int
{
    $stmt = $pdo->query($sql);
    return (int) $stmt->fetchColumn();
}

$stats = [
    'children' => dashboardCount($pdo, 'SELECT COUNT(*) FROM children'),
    'parents' => dashboardCount($pdo, "SELECT COUNT(*) FROM users WHERE role = 'parent'"),
    'workers' => dashboardCount($pdo, "SELECT COUNT(*) FROM users WHERE role = 'health_worker'"),
    'vaccines' => dashboardCount($pdo, 'SELECT COUNT(*) FROM vaccines'),
    'completed' => dashboardCount($pdo, "SELECT COUNT(*) FROM vaccination_records WHERE status = 'completed'"),
    'pending' => dashboardCount($pdo, "SELECT COUNT(*) FROM vaccination_records WHERE status = 'pending'"),
    'missed' => dashboardCount($pdo, "SELECT COUNT(*) FROM vaccination_records WHERE status = 'missed'"),
    'upcoming' => dashboardCount($pdo, "SELECT COUNT(*) FROM vaccination_records WHERE status = 'upcoming'"),
];

$recentChildrenStmt = $pdo->query(
    'SELECT 
        c.id,
        c.full_name,
        c.date_of_birth,
        c.created_at,
        u.name AS parent_name
     FROM children c
     LEFT JOIN users u ON u.id = c.parent_id
     ORDER BY c.created_at DESC
     LIMIT 8'
);
$recentChildren = $recentChildrenStmt->fetchAll(PDO::FETCH_ASSOC);

$upcomingStmt = $pdo->query(
    "SELECT 
        vr.id,
        vr.due_date,
        v.name AS vaccine_name,
        c.full_name AS child_name,
        c.id AS child_id
     FROM vaccination_records vr
     INNER JOIN vaccines v ON v.id = vr.vaccine_id
     INNER JOIN children c ON c.id = vr.child_id
     WHERE vr.status = 'upcoming'
     ORDER BY vr.due_date ASC
     LIMIT 10"
);
$upcomingList = $upcomingStmt->fetchAll(PDO::FETCH_ASSOC);

$missedStmt = $pdo->query(
    "SELECT 
        vr.id,
        vr.due_date,
        v.name AS vaccine_name,
        c.full_name AS child_name,
        c.id AS child_id
     FROM vaccination_records vr
     INNER JOIN vaccines v ON v.id = vr.vaccine_id
     INNER JOIN children c ON c.id = vr.child_id
     WHERE vr.status = 'missed'
     ORDER BY vr.due_date ASC
     LIMIT 10"
);
$missedList = $missedStmt->fetchAll(PDO::FETCH_ASSOC);

require dirname(__DIR__) . '/includes/header.php';
?>

<!-- <h1 class="h3 mb-4">Admin Dashboard</h1> -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Admin Dashboard</h1>

    <div>
        <a href="/child-vaccination-tracking-system/admin/manage_vaccines.php" class="btn btn-outline-primary me-2">
            Manage Vaccines
        </a>

        <!-- <a href="/child-vaccination-tracking-system/admin/add_vaccine.php" class="btn btn-primary">
            + Add Vaccine
        </a> -->
    </div>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['label' => 'Total Children', 'value' => $stats['children'], 'class' => 'primary'],
        ['label' => 'Total Parents', 'value' => $stats['parents'], 'class' => 'secondary'],
        ['label' => 'Health Workers', 'value' => $stats['workers'], 'class' => 'info'],
        ['label' => 'Total Vaccines', 'value' => $stats['vaccines'], 'class' => 'dark'],
        ['label' => 'Completed Doses', 'value' => $stats['completed'], 'class' => 'success'],
        ['label' => 'Pending Doses', 'value' => $stats['pending'], 'class' => 'warning'],
        ['label' => 'Missed Doses', 'value' => $stats['missed'], 'class' => 'danger'],
        ['label' => 'Upcoming Doses', 'value' => $stats['upcoming'], 'class' => 'primary'],
    ];

    foreach ($cards as $card):
    ?>
        <div class="col-md-6 col-xl-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">
                        <?php echo dashboardEscape($card['label']); ?>
                    </div>
                    <div class="display-6 fw-semibold text-<?php echo dashboardEscape($card['class']); ?>">
                        <?php echo (int) $card['value']; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">

    <div class="col-lg-12">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">
                Recent Children
            </div>

            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Date of Birth</th>
                            <th>Parent</th>
                            <th>Added</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!$recentChildren): ?>
                            <tr>
                                <td colspan="5" class="text-muted text-center">
                                    No children found.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($recentChildren as $row): ?>
                            <tr>
                                <td><?php echo dashboardEscape($row['full_name'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['date_of_birth'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['parent_name'] ?? 'N/A'); ?></td>
                                <td><?php echo dashboardEscape($row['created_at'] ?? ''); ?></td>
                                <td>
                                    <a 
                                        class="btn btn-sm btn-outline-primary"
                                        href="<?php echo dashboardUrl('admin/manage_children.php?highlight=' . (int) $row['id']); ?>"
                                    >
                                        View
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Upcoming Vaccines</span>
                <a class="small" href="<?php echo dashboardUrl('admin/reports.php'); ?>">
                    Full Report
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Vaccine</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!$upcomingList): ?>
                            <tr>
                                <td colspan="3" class="text-muted text-center">
                                    No upcoming doses.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($upcomingList as $row): ?>
                            <tr>
                                <td><?php echo dashboardEscape($row['child_name'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['vaccine_name'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['due_date'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
                <span>Missed Vaccines</span>
                <a class="small" href="<?php echo dashboardUrl('admin/reports.php'); ?>">
                    Full Report
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Vaccine</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (!$missedList): ?>
                            <tr>
                                <td colspan="3" class="text-muted text-center">
                                    No missed doses.
                                </td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($missedList as $row): ?>
                            <tr>
                                <td><?php echo dashboardEscape($row['child_name'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['vaccine_name'] ?? ''); ?></td>
                                <td><?php echo dashboardEscape($row['due_date'] ?? ''); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>

</div>

<?php
require dirname(__DIR__) . '/includes/footer.php';
?>