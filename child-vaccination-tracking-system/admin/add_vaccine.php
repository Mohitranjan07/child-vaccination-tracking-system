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

$pageTitle = 'Add Vaccine';
$activeNav = 'manage_vaccines';

function addVaccineEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function addVaccineUrl(string $path): string
{
    if (function_exists('url_for')) {
        return url_for($path);
    }

    return '/child-vaccination-tracking-system/' . ltrim($path, '/');
}

function getDueDateFromDOB(string $dob, int $ageValue, string $ageUnit): string
{
    $date = new DateTimeImmutable($dob);

    if ($ageValue <= 0) {
        return $date->format('Y-m-d');
    }

    switch ($ageUnit) {
        case 'days':
            $date = $date->modify("+{$ageValue} days");
            break;

        case 'weeks':
            $date = $date->modify("+{$ageValue} weeks");
            break;

        case 'months':
            $date = $date->modify("+{$ageValue} months");
            break;

        case 'years':
            $date = $date->modify("+{$ageValue} years");
            break;

        default:
            $date = $date->modify("+{$ageValue} days");
            break;
    }

    return $date->format('Y-m-d');
}

function getInitialVaccineStatus(string $dueDate): string
{
    $today = new DateTimeImmutable('today');
    $due = new DateTimeImmutable($dueDate);
    $nextSevenDays = $today->modify('+7 days');

    if ($due < $today) {
        return 'missed';
    }

    if ($due <= $nextSevenDays) {
        return 'upcoming';
    }

    return 'pending';
}

$errors = [];

$name = '';
$description = '';
$recommendedAgeValue = 0;
$recommendedAgeUnit = 'weeks';
$doseNumber = '';
$protectsAgainst = '';
$isMandatory = 1;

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

    $allowedUnits = ['days', 'weeks', 'months', 'years'];

    if (!in_array($recommendedAgeUnit, $allowedUnits, true)) {
        $errors[] = 'Invalid recommended age unit.';
    }

    if (!$errors) {
        $insert = $pdo->prepare("
            INSERT INTO vaccines 
                (name, description, recommended_age_value, recommended_age_unit, dose_number, protects_against, is_mandatory, created_at)
            VALUES 
                (?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        $insert->execute([
            $name,
            $description,
            $recommendedAgeValue,
            $recommendedAgeUnit,
            $doseNumber,
            $protectsAgainst,
            $isMandatory
        ]);

        $newVaccineId = (int) $pdo->lastInsertId();

        /*
         * Generate vaccination records for existing children
         * when a new vaccine is added.
         */
        $childrenStmt = $pdo->query("SELECT id, date_of_birth FROM children");
        $children = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);

        $checkRecord = $pdo->prepare("
            SELECT COUNT(*) 
            FROM vaccination_records 
            WHERE child_id = ? AND vaccine_id = ?
        ");

        $insertRecord = $pdo->prepare("
            INSERT INTO vaccination_records 
                (child_id, vaccine_id, due_date, status, completed_date, administered_by, remarks, created_at)
            VALUES 
                (?, ?, ?, ?, NULL, NULL, NULL, NOW())
        ");

        foreach ($children as $child) {
            $childId = (int) $child['id'];
            $dob = (string) $child['date_of_birth'];

            $checkRecord->execute([$childId, $newVaccineId]);
            $exists = (int) $checkRecord->fetchColumn();

            if ($exists === 0) {
                $dueDate = getDueDateFromDOB($dob, $recommendedAgeValue, $recommendedAgeUnit);
                $status = getInitialVaccineStatus($dueDate);

                $insertRecord->execute([
                    $childId,
                    $newVaccineId,
                    $dueDate,
                    $status
                ]);
            }
        }

        header('Location: ' . addVaccineUrl('admin/manage_vaccines.php?success=Vaccine added successfully'));
        exit;
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Add Vaccine</h1>

    <a href="<?php echo addVaccineUrl('admin/manage_vaccines.php'); ?>" class="btn btn-secondary">
        Back
    </a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo addVaccineEscape($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-semibold">
        Vaccine Details
    </div>

    <div class="card-body">
        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Vaccine Name</label>
                <input 
                    type="text" 
                    name="name" 
                    class="form-control" 
                    value="<?php echo addVaccineEscape($name); ?>"
                    placeholder="Example: BCG"
                    required
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Description</label>
                <textarea 
                    name="description" 
                    class="form-control" 
                    rows="3"
                    placeholder="Enter vaccine description"
                ><?php echo addVaccineEscape($description); ?></textarea>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Recommended Age Value</label>
                    <input 
                        type="number" 
                        name="recommended_age_value" 
                        class="form-control" 
                        value="<?php echo addVaccineEscape($recommendedAgeValue); ?>"
                        min="0"
                        required
                    >
                    <small class="text-muted">Use 0 for birth dose.</small>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Recommended Age Unit</label>
                    <select name="recommended_age_unit" class="form-select" required>
                        <option value="">Select Unit</option>
                        <option value="days" <?php echo $recommendedAgeUnit === 'days' ? 'selected' : ''; ?>>Days</option>
                        <option value="weeks" <?php echo $recommendedAgeUnit === 'weeks' ? 'selected' : ''; ?>>Weeks</option>
                        <option value="months" <?php echo $recommendedAgeUnit === 'months' ? 'selected' : ''; ?>>Months</option>
                        <option value="years" <?php echo $recommendedAgeUnit === 'years' ? 'selected' : ''; ?>>Years</option>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Dose Number</label>
                <input 
                    type="text" 
                    name="dose_number" 
                    class="form-control" 
                    value="<?php echo addVaccineEscape($doseNumber); ?>"
                    placeholder="Example: Dose 1 / Booster / 0"
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Protects Against</label>
                <input 
                    type="text" 
                    name="protects_against" 
                    class="form-control" 
                    value="<?php echo addVaccineEscape($protectsAgainst); ?>"
                    placeholder="Example: Tuberculosis"
                >
            </div>

            <div class="form-check mb-3">
                <input 
                    class="form-check-input" 
                    type="checkbox" 
                    name="is_mandatory" 
                    id="is_mandatory"
                    <?php echo $isMandatory === 1 ? 'checked' : ''; ?>
                >

                <label class="form-check-label" for="is_mandatory">
                    Mandatory Vaccine
                </label>
            </div>

            <button type="submit" class="btn btn-primary">
                Add Vaccine
            </button>

        </form>
    </div>
</div>

<?php
require dirname(__DIR__) . '/includes/footer.php';
?>