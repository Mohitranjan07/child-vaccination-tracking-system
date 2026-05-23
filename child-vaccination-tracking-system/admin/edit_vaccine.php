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

$pageTitle = 'Edit Vaccine';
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

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . adminUrl('admin/manage_vaccines.php?error=Invalid vaccine ID'));
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM vaccines WHERE id = ?");
$stmt->execute([$id]);
$vaccine = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vaccine) {
    header('Location: ' . adminUrl('admin/manage_vaccines.php?error=Vaccine not found'));
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $recommendedAgeValue = (int) ($_POST['recommended_age_value'] ?? 0);
    $recommendedAgeUnit = trim($_POST['recommended_age_unit'] ?? '');
    $doseNumber = trim($_POST['dose_number'] ?? '');
    $protectsAgainst = trim($_POST['protects_against'] ?? '');
    $isMandatory = isset($_POST['is_mandatory']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'Vaccine name is required.';
    }

    if ($recommendedAgeValue < 0) {
        $errors[] = 'Recommended age cannot be negative.';
    }

    if ($recommendedAgeUnit === '') {
        $errors[] = 'Recommended age unit is required.';
    }

    if (!$errors) {
        $update = $pdo->prepare("
            UPDATE vaccines 
            SET 
                name = ?,
                description = ?,
                recommended_age_value = ?,
                recommended_age_unit = ?,
                dose_number = ?,
                protects_against = ?,
                is_mandatory = ?
            WHERE id = ?
        ");

        $update->execute([
            $name,
            $description,
            $recommendedAgeValue,
            $recommendedAgeUnit,
            $doseNumber,
            $protectsAgainst,
            $isMandatory,
            $id
        ]);

        header('Location: ' . adminUrl('admin/manage_vaccines.php?success=Vaccine updated successfully'));
        exit;
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Edit Vaccine</h1>

    <a href="<?php echo adminUrl('admin/manage_vaccines.php'); ?>" class="btn btn-secondary">
        Back
    </a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Vaccine Name</label>
                <input 
                    type="text" 
                    name="name" 
                    class="form-control" 
                    value="<?php echo e($_POST['name'] ?? $vaccine['name']); ?>"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea 
                    name="description" 
                    class="form-control" 
                    rows="3"
                ><?php echo e($_POST['description'] ?? $vaccine['description']); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Recommended Age Value</label>
                    <input 
                        type="number" 
                        name="recommended_age_value" 
                        class="form-control" 
                        value="<?php echo e($_POST['recommended_age_value'] ?? $vaccine['recommended_age_value']); ?>"
                        min="0"
                        required
                    >
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Recommended Age Unit</label>
                    <?php $selectedUnit = $_POST['recommended_age_unit'] ?? $vaccine['recommended_age_unit']; ?>

                    <select name="recommended_age_unit" class="form-select" required>
                        <option value="">Select Unit</option>
                        <option value="days" <?php echo $selectedUnit === 'days' ? 'selected' : ''; ?>>Days</option>
                        <option value="weeks" <?php echo $selectedUnit === 'weeks' ? 'selected' : ''; ?>>Weeks</option>
                        <option value="months" <?php echo $selectedUnit === 'months' ? 'selected' : ''; ?>>Months</option>
                        <option value="years" <?php echo $selectedUnit === 'years' ? 'selected' : ''; ?>>Years</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Dose Number</label>
                <input 
                    type="text" 
                    name="dose_number" 
                    class="form-control" 
                    value="<?php echo e($_POST['dose_number'] ?? $vaccine['dose_number']); ?>"
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Protects Against</label>
                <input 
                    type="text" 
                    name="protects_against" 
                    class="form-control" 
                    value="<?php echo e($_POST['protects_against'] ?? $vaccine['protects_against']); ?>"
                >
            </div>

            <div class="form-check mb-3">
                <?php
                $mandatoryValue = isset($_POST['is_mandatory']) 
                    ? 1 
                    : (int) $vaccine['is_mandatory'];
                ?>

                <input 
                    class="form-check-input" 
                    type="checkbox" 
                    name="is_mandatory" 
                    id="is_mandatory"
                    <?php echo $mandatoryValue === 1 ? 'checked' : ''; ?>
                >

                <label class="form-check-label" for="is_mandatory">
                    Mandatory Vaccine
                </label>
            </div>

            <button type="submit" class="btn btn-primary">
                Update Vaccine
            </button>

        </form>
    </div>
</div>

<?php
require dirname(__DIR__) . '/includes/footer.php';
?>