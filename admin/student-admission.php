<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Student Admission';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Student Admission</h1>
        <p class="text-muted mb-0">Capture personal, academic, and guardian information.</p>
      </div>
      <a href="all-students.php" class="btn btn-outline-primary">View All Students</a>
    </div>

    <div id="admissionAlert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <form id="admissionForm" class="row g-3" novalidate>
          <div class="col-12">
            <h2 class="h6 mb-0">Personal Information</h2>
            <hr>
          </div>

          <div class="col-md-3">
            <label class="form-label" for="admissionNo">Admission No *</label>
            <input type="text" id="admissionNo" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="rollNo">Roll No</label>
            <input type="number" id="rollNo" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="firstName">First Name *</label>
            <input type="text" id="firstName" class="form-control" required>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="lastName">Last Name</label>
            <input type="text" id="lastName" class="form-control">
          </div>

          <div class="col-md-3">
            <label class="form-label" for="dob">Date of Birth</label>
            <input type="date" id="dob" class="form-control">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="gender">Gender</label>
            <select id="gender" class="form-select">
              <option value="">Select</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="other">Other</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="bloodGroup">Blood Group</label>
            <input type="text" id="bloodGroup" class="form-control" placeholder="A+">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="studentPhone">Phone</label>
            <input type="text" id="studentPhone" class="form-control">
          </div>

          <div class="col-12">
            <label class="form-label" for="studentAddress">Address</label>
            <textarea id="studentAddress" class="form-control" rows="2"></textarea>
          </div>

          <div class="col-12 mt-2">
            <h2 class="h6 mb-0">Academic Details</h2>
            <hr>
          </div>

          <div class="col-md-6">
            <label class="form-label" for="classId">Class *</label>
            <select id="classId" class="form-select" required>
              <option value="">Select class</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="sectionId">Section *</label>
            <select id="sectionId" class="form-select" required>
              <option value="">Select section</option>
            </select>
          </div>

          <div class="col-12 mt-2">
            <h2 class="h6 mb-0">Guardian Details</h2>
            <hr>
          </div>

          <div class="col-md-4">
            <label class="form-label" for="guardianName">Guardian Name *</label>
            <input type="text" id="guardianName" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="guardianPhone">Guardian Phone *</label>
            <input type="text" id="guardianPhone" class="form-control" required>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="guardianEmail">Guardian Email</label>
            <input type="email" id="guardianEmail" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="guardianOccupation">Guardian Occupation</label>
            <input type="text" id="guardianOccupation" class="form-control">
          </div>

          <div class="col-12 d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">Submit Admission</button>
            <button type="reset" class="btn btn-outline-secondary">Reset</button>
          </div>
        </form>
      </div>
    </div>
  </div>

<script src="../assets/js/admin-student-admission.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
