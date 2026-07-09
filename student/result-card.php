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
$pageTitle = 'Student - Result Card';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Result Card</h1>
        <p class="text-muted mb-0">View exam-wise marks and grades.</p>
      </div>
    </div>

    <input type="hidden" id="studentId" value="<?= (int) $studentId ?>">

    <div id="resultAlert" class="alert d-none" role="alert"></div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <div class="row g-3 align-items-end">
          <div class="col-md-4">
            <label class="form-label" for="examId">Select Exam</label>
            <select id="examId" class="form-select">
              <option value="">Select exam</option>
            </select>
          </div>
          <div class="col-md-3">
            <button type="button" id="loadResultBtn" class="btn btn-outline-primary">Load Result Card</button>
          </div>
        </div>
      </div>
    </div>

    <div id="resultCardWrap" class="d-none">
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <p class="text-muted mb-1">Student</p>
              <p class="mb-0 fw-semibold" id="studentName">-</p>
            </div>
            <div class="col-md-4">
              <p class="text-muted mb-1">Class/Section</p>
              <p class="mb-0" id="studentClassSection">-</p>
            </div>
            <div class="col-md-4">
              <p class="text-muted mb-1">Exam</p>
              <p class="mb-0" id="examName">-</p>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr>
                  <th>Subject</th>
                  <th>Code</th>
                  <th class="text-end">Marks</th>
                  <th class="text-center">Grade</th>
                </tr>
              </thead>
              <tbody id="resultMarksBody">
                <tr>
                  <td colspan="4" class="text-muted">No result data found.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <p class="text-muted mb-1">Total Marks</p>
              <h3 class="h5 mb-0" id="summaryTotal">0</h3>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <p class="text-muted mb-1">Average Marks</p>
              <h3 class="h5 mb-0" id="summaryAverage">0</h3>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
              <p class="text-muted mb-1">Overall Grade</p>
              <h3 class="h5 mb-0" id="summaryGrade">-</h3>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<script src="../assets/js/student-result-card.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
