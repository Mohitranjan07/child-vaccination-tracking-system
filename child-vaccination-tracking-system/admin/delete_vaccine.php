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

$check = $pdo->prepare("SELECT COUNT(*) FROM vaccination_records WHERE vaccine_id = ?");
$check->execute([$id]);
$usedCount = (int) $check->fetchColumn();

if ($usedCount > 0) {
    header('Location: ' . adminUrl('admin/manage_vaccines.php?error=Cannot delete vaccine because it is used in vaccination records'));
    exit;
}

$stmt = $pdo->prepare("DELETE FROM vaccines WHERE id = ?");
$stmt->execute([$id]);

header('Location: ' . adminUrl('admin/manage_vaccines.php?success=Vaccine deleted successfully'));
exit;