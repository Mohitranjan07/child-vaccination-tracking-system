<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
requireRole('parent');

$pageTitle = 'Add Child';
$activeNav = 'parent_add_child';
$errors = [];

$parentUser = getUserById($pdo, (int) $_SESSION['user_id']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $dob = trim($_POST['date_of_birth'] ?? '');
    $gender = $_POST['gender'] ?? 'other';
    $blood = trim($_POST['blood_group'] ?? '');
    $parentName = trim($_POST['parent_name'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $workerId = (int) ($_POST['assigned_health_worker'] ?? 0);

    if ($fullName === '') {
        $errors[] = 'Child full name is required.';
    }
    if ($dob === '') {
        $errors[] = 'Date of birth is required.';
    }
    if (!in_array($gender, ['male', 'female', 'other'], true)) {
        $errors[] = 'Invalid gender selection.';
    }
    if ($parentName === '') {
        $errors[] = 'Parent name is required.';
    }
    if ($contact === '' || !validatePhone($contact)) {
        $errors[] = 'Valid contact number is required.';
    }

    $workerFk = null;
    if ($workerId > 0) {
        $w = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'health_worker' LIMIT 1");
        $w->execute([$workerId]);
        if ($w->fetch()) {
            $workerFk = $workerId;
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO children (full_name, date_of_birth, gender, blood_group, parent_id, parent_name, contact_number, address, assigned_health_worker) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$fullName, $dob, $gender, $blood ?: null, (int) $_SESSION['user_id'], $parentName, $contact, $address, $workerFk]);
        $newId = (int) $pdo->lastInsertId();
        generateVaccinationSchedule($pdo, $newId);
        setFlash('success', 'Child added and vaccination schedule generated.');
        redirect(url_for('parent/child_details.php?id=' . $newId));
    }
}

$workers = $pdo->query("SELECT id, name FROM users WHERE role = 'health_worker' ORDER BY name ASC")->fetchAll();

require dirname(__DIR__) . '/includes/header.php';
?>
<h1 class="h3 mb-3">Add child</h1>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?php echo sanitizeInput($err); ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="full_name">Child full name</label>
                    <input class="form-control" id="full_name" name="full_name" required value="<?php echo sanitizeInput($_POST['full_name'] ?? ''); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="date_of_birth">Date of birth</label>
                    <input class="form-control" type="date" id="date_of_birth" name="date_of_birth" required value="<?php echo sanitizeInput($_POST['date_of_birth'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="gender">Gender</label>
                    <select class="form-select" id="gender" name="gender">
                        <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $label): ?>
                            <option value="<?php echo $val; ?>" <?php echo (($_POST['gender'] ?? 'other') === $val) ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="blood_group">Blood group</label>
                    <input class="form-control" id="blood_group" name="blood_group" value="<?php echo sanitizeInput($_POST['blood_group'] ?? ''); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="assigned_health_worker">Health worker (optional)</label>
                    <select class="form-select" id="assigned_health_worker" name="assigned_health_worker">
                        <option value="0">Not assigned</option>
                        <?php foreach ($workers as $w): ?>
                            <option value="<?php echo (int) $w['id']; ?>"><?php echo sanitizeInput($w['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="parent_name">Parent / guardian name</label>
                    <input class="form-control" id="parent_name" name="parent_name" required value="<?php echo sanitizeInput($_POST['parent_name'] ?? ($parentUser['name'] ?? '')); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="contact_number">Contact number</label>
                    <input class="form-control" id="contact_number" name="contact_number" required value="<?php echo sanitizeInput($_POST['contact_number'] ?? ($parentUser['phone'] ?? '')); ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo sanitizeInput($_POST['address'] ?? ($parentUser['address'] ?? '')); ?></textarea>
                </div>
            </div>
            <div class="mt-4">
                <button class="btn btn-primary" type="submit">Save child</button>
                <a class="btn btn-link" href="<?php echo url_for('parent/my_children.php'); ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php
require dirname(__DIR__) . '/includes/footer.php';
