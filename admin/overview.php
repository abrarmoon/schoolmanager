<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

require_once __DIR__ . '/../config/db.php';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Overview';
$basePath = '../';
$assetBase = '../assets';

/**
 * Helper: check if table exists in current database.
 */
function tableExists(PDO $pdo, string $table): bool
{
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table');
  $stmt->execute(['table' => $table]);
  return (int) $stmt->fetchColumn() > 0;
}

$totalStudents = 0;
$totalEmployees = 0;
$attendancePercent = 0.0;
$monthlyCollection = 0.0;
$errorMessage = null;

try {
  $pdo = db();

  // SQL: total students
  // SELECT COUNT(*) AS total_students FROM students;
  if (tableExists($pdo, 'students')) {
    $stmt = $pdo->query('SELECT COUNT(*) AS total_students FROM students');
    $totalStudents = (int) ($stmt->fetchColumn() ?: 0);
  }

  // SQL: total employees
  // SELECT COUNT(*) AS total_employees FROM employees;
  if (tableExists($pdo, 'employees')) {
    $stmt = $pdo->query('SELECT COUNT(*) AS total_employees FROM employees');
    $totalEmployees = (int) ($stmt->fetchColumn() ?: 0);
  }

  // SQL: today's attendance percentage
  // SELECT
  //   SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS present_like,
  //   COUNT(*) AS total_rows
  // FROM attendance
  // WHERE attendance_date = CURDATE();
  if (tableExists($pdo, 'attendance')) {
    $stmt = $pdo->query(
      "SELECT
         SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) AS present_like,
         COUNT(*) AS total_rows
       FROM attendance
       WHERE attendance_date = CURDATE()"
    );
    $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['present_like' => 0, 'total_rows' => 0];
    $presentLike = (float) ($row['present_like'] ?? 0);
    $totalRows = (float) ($row['total_rows'] ?? 0);
    $attendancePercent = $totalRows > 0 ? round(($presentLike / $totalRows) * 100, 2) : 0.0;
  }

  // SQL: monthly fee collection
  // SELECT COALESCE(SUM(amount), 0) AS monthly_collection
  // FROM payments
  // WHERE YEAR(paid_at) = YEAR(CURDATE())
  //   AND MONTH(paid_at) = MONTH(CURDATE());
  if (tableExists($pdo, 'payments')) {
    $stmt = $pdo->query(
      "SELECT COALESCE(SUM(amount), 0) AS monthly_collection
       FROM payments
       WHERE YEAR(paid_at) = YEAR(CURDATE())
         AND MONTH(paid_at) = MONTH(CURDATE())"
    );
    $monthlyCollection = (float) ($stmt->fetchColumn() ?: 0);
  }
} catch (Throwable $e) {
  $errorMessage = $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Admin Overview</h1>
        <p class="text-muted mb-0">Real-time key metrics from your database.</p>
      </div>
      <span class="badge text-bg-light border">Today: <?= htmlspecialchars(date('Y-m-d')) ?></span>
    </div>

    <?php if ($errorMessage !== null): ?>
      <div class="alert alert-warning">
        Some metrics could not be loaded. Details: <?= htmlspecialchars($errorMessage) ?>
      </div>
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Total Students</p>
            <h2 class="h4 mb-0"><?= number_format($totalStudents) ?></h2>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Total Employees</p>
            <h2 class="h4 mb-0"><?= number_format($totalEmployees) ?></h2>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Today's Attendance</p>
            <h2 class="h4 mb-0"><?= number_format($attendancePercent, 2) ?>%</h2>
          </div>
        </div>
      </div>

      <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Monthly Fee Collection</p>
            <h2 class="h4 mb-0">BDT <?= number_format($monthlyCollection, 2) ?></h2>
          </div>
        </div>
      </div>
    </div>
  </div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
