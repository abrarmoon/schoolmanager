<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'student';

if (isset($_GET['student_id'])) {
  $_SESSION['student_id'] = (int) $_GET['student_id'];
}

$studentId = (int) ($_SESSION['student_id'] ?? 1);

$currentUser = [
  'name' => 'Student User',
  'role' => 'Student',
];
$pageTitle = 'Student Dashboard';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Student Dashboard</h1>
        <p class="text-muted mb-0">Pending fees and payment overview.</p>
      </div>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-success" id="onlinePaymentBtn">Online Payment (Coming Soon)</button>
      </div>
    </div>

    <input type="hidden" id="studentId" value="<?= (int) $studentId ?>">

    <div id="feesAlert" class="alert d-none" role="alert"></div>

    <div class="row g-3 mb-3">
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Pending Invoices</p>
            <h2 class="h4 mb-0" id="pendingCount">0</h2>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-xl-4">
        <div class="card border-0 shadow-sm h-100">
          <div class="card-body">
            <p class="text-muted mb-1">Total Due</p>
            <h2 class="h4 mb-0">BDT <span id="totalDue">0.00</span></h2>
          </div>
        </div>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <h2 class="h6 mb-3">Pending Fees</h2>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>Invoice No</th>
                <th>Title</th>
                <th>Month</th>
                <th>Due Date</th>
                <th>Class/Section</th>
                <th class="text-end">Due Amount</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="pendingFeesBody">
              <tr>
                <td colspan="7" class="text-muted">Loading pending fees...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

<script src="../assets/js/student-dashboard.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
