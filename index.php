<?php
declare(strict_types=1);

session_start();

if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: index.php');
  exit;
}

if (isset($_GET['role'])) {
  $_SESSION['role'] = strtolower((string) $_GET['role']);
}

$sessionRole = strtolower((string) ($_SESSION['role'] ?? 'admin'));
$normalizedRole = in_array($sessionRole, ['admin', 'teacher', 'student'], true) ? $sessionRole : 'student';

$currentUser = [
  'name' => 'Demo User',
  'role' => ucfirst($normalizedRole),
];

$pageTitle = 'Dashboard - ' . ucfirst($normalizedRole);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Welcome, <?= htmlspecialchars($currentUser['name']) ?></h1>
        <p class="text-muted mb-0">Role-based dashboard layout using Bootstrap 5.</p>
      </div>
      <div class="btn-group" role="group" aria-label="Role switcher">
        <a href="?role=admin" class="btn btn-outline-primary">Admin View</a>
        <a href="?role=teacher" class="btn btn-outline-primary">Teacher View</a>
        <a href="?role=student" class="btn btn-outline-primary">Student View</a>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Total Students</p>
            <h2 class="h4 mb-0">1,248</h2>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Attendance Today</p>
            <h2 class="h4 mb-0">92%</h2>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Pending Fees</p>
            <h2 class="h4 mb-0">BDT 2.4M</h2>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-3">
        <div class="card shadow-sm border-0 h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Upcoming Exams</p>
            <h2 class="h4 mb-0">06</h2>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php require_once __DIR__ . '/includes/footer.php';
