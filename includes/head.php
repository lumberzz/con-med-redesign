<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Shared <head> partial.
 *
 * Expected (optional) variables set by the page before including this file:
 *   $site            — site config array from data/mock-data.php
 *   $pageTitle       — page title without the site suffix
 *   $pageDescription — meta description
 *   $currentPage     — page key used for body modifier classes
 *   $bodyClass       — extra body classes
 */

$cmSite = $site ?? [
    'name' => 'CON-MED.RU',
    'tagline' => 'Медицинский портал для специалистов здравоохранения',
];

$pageTitle = $pageTitle ?? 'Главная';
$pageDescription = $pageDescription ?? ($cmSite['tagline'] ?? '');
$currentPage = $currentPage ?? '';
$bodyClass = $bodyClass ?? '';

$cmDocumentTitle = stripos($pageTitle, (string) $cmSite['name']) !== false
    ? $pageTitle
    : $pageTitle . ' — ' . $cmSite['name'];

$cmCssFile = __DIR__ . '/../assets/css/main.css';
$cmCssVersion = is_file($cmCssFile) ? (string) filemtime($cmCssFile) : '1';

$cmBodyClasses = trim(
    implode(' ', array_filter([
        'cm-page',
        $currentPage !== '' ? 'cm-page--' . preg_replace('/[^a-z0-9-]/', '', $currentPage) : '',
        $bodyClass,
    ]))
);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e30d40">
    <meta name="format-detection" content="telephone=no">

    <title><?= cm_e($cmDocumentTitle) ?></title>
    <meta name="description" content="<?= cm_e($pageDescription) ?>">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= cm_e((string) $cmSite['name']) ?>">
    <meta property="og:title" content="<?= cm_e($cmDocumentTitle) ?>">
    <meta property="og:description" content="<?= cm_e($pageDescription) ?>">
    <meta property="og:url" content="<?= cm_e((string) ($cmSite['url'] ?? '')) ?>">

    <link rel="icon" href="assets/icons/favicon.svg" type="image/svg+xml">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=PT+Serif:ital,wght@0,400;0,700;1,400&family=Source+Sans+3:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap"
    >

    <!-- Bootstrap 5.3.3 — official grid and utility bundles only.
         Reboot and component styles (.btn, .card, .navbar, .modal, …) are not loaded. -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-grid.min.css"
        integrity="sha384-fmZzkB5FaSyz2fHsFdE3/hJZL5DoXoksqtGmj/ceh67vi7uY+MXjBITJATdQsrMM"
        crossorigin="anonymous"
    >
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap-utilities.min.css"
        integrity="sha384-Q51rgXP88lzrflg5bs/XnX/2BpyaSqnUXdNLptG3K+bDUcIxjjls1yD3RZIKZE+o"
        crossorigin="anonymous"
    >

    <link rel="stylesheet" href="assets/css/main.css?v=<?= cm_e($cmCssVersion) ?>">
</head>
<body class="<?= cm_e($cmBodyClasses) ?>">
<a class="cm-skip-link" href="#cm-main">Перейти к основному содержанию</a>
