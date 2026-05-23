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

$pageTitle = 'Manage Vaccines';
$activeNav = 'manage_vaccines';

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminUrl(string $path): string
{
    if (function_exists('url_for')) {
        return url_for($path);
    }

    return '/child-vaccination-tracking-system/' . ltrim($path, '/');
}

$stmt = $pdo->query("SELECT * FROM vaccines ORDER BY id DESC");
$vaccines = $stmt->fetchAll(PDO::FETCH_ASSOC);

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Manage Vaccines</h1>

    <a href="<?php echo adminUrl('admin/add_vaccine.php'); ?>" class="btn btn-primary">
        + Add Vaccine
    </a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <?php echo e($_GET['success']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger">
        <?php echo e($_GET['error']); ?>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">
        Vaccine List
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Vaccine Name</th>
                    <th>Description</th>
                    <th>Age</th>
                    <th>Dose</th>
                    <th>Protects Against</th>
                    <th>Mandatory</th>
                    <th width="180">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$vaccines): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">
                            No vaccines found.
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($vaccines as $vaccine): ?>
                    <tr>
                        <td><?php echo (int) $vaccine['id']; ?></td>

                        <td><?php echo e($vaccine['name']); ?></td>

                        <td><?php echo e($vaccine['description']); ?></td>

                        <td>
                            <?php echo e($vaccine['recommended_age_value']); ?>
                            <?php echo e($vaccine['recommended_age_unit']); ?>
                        </td>

                        <td><?php echo e($vaccine['dose_number']); ?></td>

                        <td><?php echo e($vaccine['protects_against']); ?></td>

                        <td>
                            <?php if ((int) $vaccine['is_mandatory'] === 1): ?>
                                <span class="badge bg-success">Mandatory</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Optional</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a 
                                href="<?php echo adminUrl('admin/edit_vaccine.php?id=' . (int) $vaccine['id']); ?>" 
                                class="btn btn-sm btn-warning"
                            >
                                Edit
                            </a>

                            <a 
                                href="<?php echo adminUrl('admin/delete_vaccine.php?id=' . (int) $vaccine['id']); ?>" 
                                class="btn btn-sm btn-danger"
                                onclick="return confirm('Are you sure you want to delete this vaccine?');"
                            >
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>
</div>

<?php
require dirname(__DIR__) . '/includes/footer.php';
?>