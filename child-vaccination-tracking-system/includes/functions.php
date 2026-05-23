<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Core helpers for the Child Vaccination Tracking System.
 */

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * @param string|array<string> $roles
 */
function checkRole(string|array $roles): bool
{
    if (!isLoggedIn()) {
        return false;
    }
    $allowed = is_array($roles) ? $roles : [$roles];
    return in_array($_SESSION['user_role'] ?? '', $allowed, true);
}

function getUserById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, name, email, role, phone, address, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sanitizeInput(?string $value): string
{
    if ($value === null) {
        return '';
    }
    return trim(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
}

function dueDateFromBirth(string $dateOfBirth, int $ageValue, string $ageUnit): string
{
    $dob = new DateTimeImmutable($dateOfBirth);
    if ($ageValue === 0) {
        return $dob->format('Y-m-d');
    }
    $ageUnit = strtolower($ageUnit);
    if ($ageUnit === 'day' || $ageUnit === 'days') {
        return $dob->modify('+' . $ageValue . ' days')->format('Y-m-d');
    }
    if ($ageUnit === 'week' || $ageUnit === 'weeks') {
        return $dob->modify('+' . ($ageValue * 7) . ' days')->format('Y-m-d');
    }
    if ($ageUnit === 'month' || $ageUnit === 'months') {
        return $dob->modify('+' . $ageValue . ' months')->format('Y-m-d');
    }
    if ($ageUnit === 'year' || $ageUnit === 'years') {
        return $dob->modify('+' . $ageValue . ' years')->format('Y-m-d');
    }
    return $dob->format('Y-m-d');
}

function calculateVaccinationStatus(?string $dueDate, ?string $completedDate): string
{
    if (!empty($completedDate)) {
        return 'completed';
    }
    if ($dueDate === null || $dueDate === '') {
        return 'pending';
    }
    $today = new DateTimeImmutable('today');
    $due = new DateTimeImmutable($dueDate);
    $windowEnd = $today->modify('+7 days');
    if ($due < $today) {
        return 'missed';
    }
    if ($due <= $windowEnd) {
        return 'upcoming';
    }
    return 'pending';
}

function syncVaccinationRecordStatuses(PDO $pdo, ?int $childId = null): void
{
    $sql = 'SELECT id, due_date, completed_date FROM vaccination_records';
    $params = [];
    if ($childId !== null) {
        $sql .= ' WHERE child_id = ?';
        $params[] = $childId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $update = $pdo->prepare('UPDATE vaccination_records SET status = ? WHERE id = ?');
    while ($row = $stmt->fetch()) {
        $status = calculateVaccinationStatus($row['due_date'], $row['completed_date']);
        $update->execute([$status, $row['id']]);
    }
}

function generateVaccinationSchedule(PDO $pdo, int $childId): void
{
    $cStmt = $pdo->prepare('SELECT date_of_birth FROM children WHERE id = ? LIMIT 1');
    $cStmt->execute([$childId]);
    $child = $cStmt->fetch();
    if (!$child) {
        return;
    }
    $dob = $child['date_of_birth'];

    $vStmt = $pdo->query('SELECT id, recommended_age_value, recommended_age_unit FROM vaccines ORDER BY id ASC');
    $insert = $pdo->prepare('INSERT INTO vaccination_records (child_id, vaccine_id, due_date, status, completed_date, administered_by, remarks) VALUES (?, ?, ?, ?, NULL, NULL, NULL)');

    while ($v = $vStmt->fetch()) {
        $check = $pdo->prepare('SELECT id FROM vaccination_records WHERE child_id = ? AND vaccine_id = ? LIMIT 1');
        $check->execute([$childId, (int) $v['id']]);
        if ($check->fetch()) {
            continue;
        }
        $due = dueDateFromBirth($dob, (int) $v['recommended_age_value'], (string) $v['recommended_age_unit']);
        $status = calculateVaccinationStatus($due, null);
        $insert->execute([$childId, (int) $v['id'], $due, $status]);
    }

    syncVaccinationRecordStatuses($pdo, $childId);
    refreshRemindersForChild($pdo, $childId);
}

function reminderExists(PDO $pdo, int $childId, int $vaccineId, string $type): bool
{
    $stmt = $pdo->prepare('SELECT id FROM reminders WHERE child_id = ? AND vaccine_id = ? AND type = ? LIMIT 1');
    $stmt->execute([$childId, $vaccineId, $type]);
    return (bool) $stmt->fetch();
}

function createReminder(PDO $pdo, int $childId, int $parentId, int $vaccineId, string $message, string $dueDate, string $type): void
{
    $allowed = ['upcoming', 'missed'];
    if (!in_array($type, $allowed, true)) {
        return;
    }
    if (reminderExists($pdo, $childId, $vaccineId, $type)) {
        return;
    }
    $stmt = $pdo->prepare('INSERT INTO reminders (child_id, parent_id, vaccine_id, message, due_date, type, is_read) VALUES (?, ?, ?, ?, ?, ?, 0)');
    $stmt->execute([$childId, $parentId, $vaccineId, $message, $dueDate, $type]);
}

function markRemindersReadForVaccine(PDO $pdo, int $childId, int $vaccineId): void
{
    $stmt = $pdo->prepare('UPDATE reminders SET is_read = 1 WHERE child_id = ? AND vaccine_id = ?');
    $stmt->execute([$childId, $vaccineId]);
}

function refreshRemindersForChild(PDO $pdo, int $childId): void
{
    $stmt = $pdo->prepare(
        'SELECT vr.id AS record_id, vr.child_id, vr.vaccine_id, vr.due_date, vr.status, vr.completed_date,
                c.parent_id, v.name AS vaccine_name
         FROM vaccination_records vr
         INNER JOIN children c ON c.id = vr.child_id
         INNER JOIN vaccines v ON v.id = vr.vaccine_id
         WHERE vr.child_id = ?'
    );
    $stmt->execute([$childId]);
    while ($row = $stmt->fetch()) {
        $status = calculateVaccinationStatus($row['due_date'], $row['completed_date']);
        if ($status === 'upcoming') {
            $msg = 'Upcoming vaccine: ' . $row['vaccine_name'] . ' due on ' . $row['due_date'];
            createReminder($pdo, (int) $row['child_id'], (int) $row['parent_id'], (int) $row['vaccine_id'], $msg, $row['due_date'], 'upcoming');
        } elseif ($status === 'missed') {
            $msg = 'Missed vaccine: ' . $row['vaccine_name'] . ' was due on ' . $row['due_date'];
            createReminder($pdo, (int) $row['child_id'], (int) $row['parent_id'], (int) $row['vaccine_id'], $msg, $row['due_date'], 'missed');
        }
    }
}

function getUnreadReminderCount(PDO $pdo, int $parentId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM reminders WHERE parent_id = ? AND is_read = 0');
    $stmt->execute([$parentId]);
    $row = $stmt->fetch();
    return (int) ($row['c'] ?? 0);
}

function childVaccinationProgress(PDO $pdo, int $childId): array
{
    $totalStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM vaccination_records WHERE child_id = ?');
    $totalStmt->execute([$childId]);
    $total = (int) ($totalStmt->fetch()['c'] ?? 0);

    $doneStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM vaccination_records WHERE child_id = ? AND status = 'completed'");
    $doneStmt->execute([$childId]);
    $done = (int) ($doneStmt->fetch()['c'] ?? 0);

    $pct = $total > 0 ? round(($done / $total) * 100) : 0;
    return ['total' => $total, 'completed' => $done, 'percent' => $pct];
}

function validateEmail(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone(string $phone): bool
{
    $digits = preg_replace('/\D+/', '', $phone);
    return $digits !== '' && strlen($digits) >= 7 && strlen($digits) <= 15;
}

function flash(string $key): ?string
{
    if (!isset($_SESSION['flash_' . $key])) {
        return null;
    }
    $msg = $_SESSION['flash_' . $key];
    unset($_SESSION['flash_' . $key]);
    return is_string($msg) ? $msg : null;
}

function setFlash(string $key, string $message): void
{
    $_SESSION['flash_' . $key] = $message;
}

function statusBadgeClasses(string $status): string
{
    return match ($status) {
        'completed' => 'text-bg-success',
        'pending' => 'bg-warning text-dark',
        'missed' => 'text-bg-danger',
        'upcoming' => 'text-bg-primary',
        default => 'text-bg-secondary',
    };
}
