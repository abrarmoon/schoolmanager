<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'SchoolManager Dashboard';
$basePath = $basePath ?? '';
$assetBase = $assetBase ?? 'assets';
$currentUser = $currentUser ?? [
  'name' => 'Demo User',
  'role' => 'Student',
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase) ?>/css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top shadow-sm">
  <div class="container-fluid">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-link p-0 d-lg-none text-dark" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas" aria-label="Toggle navigation">
        <i class="fa-solid fa-bars fa-lg"></i>
      </button>
      <button id="desktopSidebarToggle" class="btn btn-link p-0 d-none d-lg-inline-flex text-dark" type="button" aria-label="Toggle sidebar">
        <i class="fa-solid fa-bars fa-lg"></i>
      </button>
      <a class="navbar-brand fw-bold mb-0" href="<?= htmlspecialchars($basePath) ?>index.php" style="font-size: 1.25rem;">SchoolManager</a>
    </div>

    <div class="dropdown ms-auto">
      <button class="btn btn-light dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="avatar-circle"><?= strtoupper(substr((string) $currentUser['name'], 0, 1)) ?></span>
        <span><?= htmlspecialchars((string) $currentUser['name']) ?></span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><h6 class="dropdown-header">Role: <?= htmlspecialchars((string) $currentUser['role']) ?></h6></li>
        <li><a class="dropdown-item" href="#">View Profile</a></li>
        <li><a class="dropdown-item" href="#">Account Settings</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="<?= htmlspecialchars($basePath) ?>index.php?logout=1">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container-fluid px-0 d-flex app-shell wrapper layout-shell">
