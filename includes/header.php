<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'Lost and Found Portal';
$projectRoot = str_replace('\\', '/', dirname(__DIR__));
$currentPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? __FILE__));
$relativeRoot = '';

if (str_starts_with($currentPath, $projectRoot)) {
    $subPath = trim(substr($currentPath, strlen($projectRoot)), '/');
    $depth = $subPath === '' ? 0 : substr_count($subPath, '/') + 1;
    $relativeRoot = str_repeat('../', $depth);
}

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle); ?> | Federal Polytechnic Offa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e($relativeRoot); ?>assets/css/style.css">
</head>
<body>
<main class="site-main">
