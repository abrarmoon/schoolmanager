<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'teacher';

$currentUser = [
  'name' => 'Teacher User',
  'role' => 'Teacher',
];
$pageTitle = 'Teacher - Mark Attendance';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1">Mark Attendance</h1>
        <p class="text-muted mb-0">Select class and section, then mark Present/Absent/Late for each student.</p>
      </div>
    </div>

    <div id="attendanceAlert" class="alert d-none" role="alert"></div>

    <div class="card border-0 shadow-sm mb-3">
      <div class="card-body">
        <form id="attendanceFilterForm" class="row g-3">
          <div class="col-md-4">
            <label class="form-label" for="attendanceClass">Class</label>
            <select class="form-select" id="attendanceClass" required>
              <option value="">Select class</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="attendanceSection">Section</label>
            <select class="form-select" id="attendanceSection" required>
              <option value="">Select section</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="attendanceDate">Date</label>
            <input type="date" class="form-control" id="attendanceDate" required>
          </div>
          <div class="col-12 d-flex gap-2">
            <button type="button" id="loadStudentsBtn" class="btn btn-outline-primary">Load Students</button>
            <button type="button" id="markAllPresentBtn" class="btn btn-outline-success">Mark All Present</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form id="attendanceForm">
          <div class="table-responsive">
            <table class="table table-hover align-middle">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Admission</th>
                  <th>Roll</th>
                  <th>Student Name</th>
                  <th class="text-center">Present</th>
                  <th class="text-center">Absent</th>
                  <th class="text-center">Late</th>
                </tr>
              </thead>
              <tbody id="attendanceStudentsBody">
                <tr>
                  <td colspan="7" class="text-muted">Select class and section, then click "Load Students".</td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-primary" id="saveAttendanceBtn" disabled>Save Attendance</button>
          </div>
        </form>
      </div>
    </div>
  </div>

<script src="../assets/js/teacher-attendance.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
