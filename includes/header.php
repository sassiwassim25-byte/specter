<?php
/**
 * Spectre — Page header (DOCTYPE, head, opening body)
 *
 * Optional variables before include:
 *   $page_title      — document title suffix
 *   $current_page    — nav active key (home, dashboard, store, …)
 *   $extra_css       — array of additional CSS paths relative to project root
 *   $body_class      — extra body class names
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$page_title   = $page_title ?? '';
$current_page = $current_page ?? '';
$extra_css    = $extra_css ?? [];
$body_class   = $body_class ?? '';

$app_name = defined('APP_NAME') ? APP_NAME : 'Spectre';
$full_title = $page_title !== ''
    ? e($page_title) . ' — ' . e($app_name)
    : e($app_name) . ' — Personalized Calisthenics Training';

$base = get_base_path();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Spectre — personalized calisthenics training based on your body type.">
  <title><?= $full_title ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/variables.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/global.css">
  <?php foreach ($extra_css as $css_file): ?>
    <link rel="stylesheet" href="<?= e($base . '/' . ltrim($css_file, '/')) ?>">
  <?php endforeach; ?>
</head>
<body class="<?= e(trim($body_class)) ?>">

<?php require_once __DIR__ . '/navbar.php'; ?>

<main class="main-content">
