<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'teacher';

$currentUser = [
  'name' => 'Teacher User',
  'role' => 'Teacher',
];
$pageTitle = 'Teacher - Add Marks';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Add Marks</h1>
        <p class="text-muted mb-0">Select exam, subject, class, and section to enter student marks.</p>
      </div>
    </div>

    <div id="marksAlert" class="alert d-none" role="alert"></div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form id="marksFilterForm" class="row g-3">
          <div class="col-md-3">
            <label class="form-label" for="examId">Exam</label>
            <select id="examId" class="form-select" required>
              <option value="">Select exam</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="subjectId">Subject</label>
            <select id="subjectId" class="form-select" required>
              <option value="">Select subject</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="classId">Class</label>
            <select id="classId" class="form-select" required>
              <option value="">Select class</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="sectionId">Section</label>
            <select id="sectionId" class="form-select" required>
              <option value="">Select section</option>
            </select>
          </div>

          <div class="col-12 d-flex gap-2">
            <button type="button" id="loadStudentsBtn" class="btn btn-outline-primary">Load Students</button>
            <button type="button" id="setAllZeroBtn" class="btn btn-outline-secondary">Set All 0</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form id="marksForm">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Admission</th>
                  <th>Roll</th>
                  <th>Student Name</th>
                  <th style="max-width:140px;">Marks (0-100)</th>
                </tr>
              </thead>
              <tbody id="marksStudentsBody">
                <tr>
                  <td colspan="5" class="text-muted">Select filters and click "Load Students".</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary" id="saveMarksBtn" disabled>Save Marks</button>
          </div>
        </form>
      </div>
    </div>
  </div>

<script src="../assets/js/teacher-add-marks.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
