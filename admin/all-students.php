<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - All Students';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
  #studentEditModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
  }

  .students-table-scroll {
    max-height: 600px;
    overflow-y: auto;
  }

  .students-table thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #fff;
  }

  .detail-label {
    display: block;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    color: #6b7280;
    font-weight: 700;
    margin-bottom: 0.15rem;
  }

  .detail-value {
    font-weight: 600;
    color: #111827;
    word-break: break-word;
  }

  #studentViewModal .row > [class*="col-"] {
    padding-bottom: 0.35rem;
  }
</style>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4" style="flex-grow: 1; min-width: 0;">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">All Students</h1>
        <p class="text-muted mb-0">Search and filter students by name, admission, class, or section.</p>
      </div>
      <a href="student-admission.php" class="btn btn-primary">New Admission</a>
    </div>

    <div id="studentsAlert" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0 mb-3">
      <div class="card-body">
        <form id="studentsFilterForm" class="row g-3">
          <div class="col-md-5">
            <label class="form-label" for="search">Search</label>
            <input type="text" id="search" class="form-control" placeholder="Name / Admission No / Phone / Guardian">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="filterClass">Class</label>
            <select id="filterClass" class="form-select">
              <option value="">All classes</option>
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="filterSection">Section</label>
            <select id="filterSection" class="form-select">
              <option value="">All sections</option>
            </select>
          </div>
          <div class="col-md-1 d-flex align-items-end">
            <button type="button" id="resetFilters" class="btn btn-outline-secondary w-100">Reset</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive students-table-scroll mb-3">
          <table class="table table-hover align-middle students-table">
            <thead>
              <tr>
                <th>SL</th>
                <th>Admission</th>
                <th>Name</th>
                <th>Class/Section</th>
                <th>Student Phone</th>
                <th>Guardian</th>
                <th>Guardian Phone</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="studentsTableBody">
              <tr>
                <td colspan="8" class="text-muted">Loading students...</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div id="studentsPaginationSummary" class="text-muted small">Loading...</div>
          <div class="d-flex align-items-center gap-2">
            <label for="pageSizeSelect" class="small text-muted mb-0">Rows</label>
            <select id="pageSizeSelect" class="form-select form-select-sm" style="width: auto;">
              <option value="10">10</option>
              <option value="20" selected>20</option>
            </select>
            <nav aria-label="Students pagination">
              <ul id="studentsPagination" class="pagination pagination-sm mb-0"></ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="studentEditModal" tabindex="-1" aria-labelledby="studentEditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="studentEditModalLabel">Edit Student</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="studentEditForm">
          <div class="modal-body">
            <input type="hidden" id="editStudentId">

            <div class="row g-3">
              <div class="col-12">
                <h2 class="h6 mb-0">Personal Information</h2>
                <hr class="mt-2 mb-0">
              </div>

              <div class="col-md-6">
                <label class="form-label" for="editAdmissionNo">Admission No</label>
                <input type="text" id="editAdmissionNo" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editRollNo">Roll No</label>
                <input type="number" id="editRollNo" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editFirstName">First Name *</label>
                <input type="text" id="editFirstName" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editLastName">Last Name</label>
                <input type="text" id="editLastName" class="form-control">
              </div>

              <div class="col-md-6">
                <label class="form-label" for="editDob">Date of Birth</label>
                <input type="date" id="editDob" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editGender">Gender</label>
                <select id="editGender" class="form-select">
                  <option value="">Select</option>
                  <option value="male">Male</option>
                  <option value="female">Female</option>
                  <option value="other">Other</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editBloodGroup">Blood Group</label>
                <input type="text" id="editBloodGroup" class="form-control" placeholder="A+">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editStudentPhone">Phone</label>
                <input type="text" id="editStudentPhone" class="form-control">
              </div>
              <div class="col-12">
                <label class="form-label" for="editStudentAddress">Address</label>
                <textarea id="editStudentAddress" class="form-control" rows="2"></textarea>
              </div>

              <div class="col-12 mt-2">
                <h2 class="h6 mb-0">Academic Details</h2>
                <hr class="mt-2 mb-0">
              </div>

              <div class="col-md-6">
                <label class="form-label" for="editClassId">Class *</label>
                <select id="editClassId" class="form-select" required>
                  <option value="">Select class</option>
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editSectionId">Section *</label>
                <select id="editSectionId" class="form-select" required>
                  <option value="">Select section</option>
                </select>
              </div>

              <div class="col-12 mt-2">
                <h2 class="h6 mb-0">Guardian Details</h2>
                <hr class="mt-2 mb-0">
              </div>

              <div class="col-md-6">
                <label class="form-label" for="editGuardianName">Guardian Name *</label>
                <input type="text" id="editGuardianName" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editGuardianPhone">Guardian Phone *</label>
                <input type="text" id="editGuardianPhone" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editGuardianEmail">Guardian Email</label>
                <input type="email" id="editGuardianEmail" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editGuardianOccupation">Guardian Occupation</label>
                <input type="text" id="editGuardianOccupation" class="form-control">
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="studentViewModal" tabindex="-1" aria-labelledby="studentViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="studentViewModalLabel">Student Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="container-fluid px-0">
            <div class="mb-4">
              <h6 class="mb-3 border-bottom pb-2">Personal Info</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <span class="detail-label">Admission No</span>
                  <div id="viewAdmissionNo" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Roll No</span>
                  <div id="viewRollNo" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Name</span>
                  <div id="viewStudentName" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Gender</span>
                  <div id="viewStudentGender" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Date of Birth</span>
                  <div id="viewStudentDob" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Blood Group</span>
                  <div id="viewStudentBloodGroup" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Phone</span>
                  <div id="viewStudentPhone" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Address</span>
                  <div id="viewStudentAddress" class="detail-value">-</div>
                </div>
              </div>
            </div>

            <div class="mb-4">
              <h6 class="mb-3 border-bottom pb-2">Academic Info</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <span class="detail-label">Class</span>
                  <div id="viewStudentClass" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Section</span>
                  <div id="viewStudentSection" class="detail-value">-</div>
                </div>
              </div>
            </div>

            <div>
              <h6 class="mb-3 border-bottom pb-2">Guardian Info</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <span class="detail-label">Guardian Name</span>
                  <div id="viewGuardianName" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Guardian Phone</span>
                  <div id="viewGuardianPhone" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Guardian Email</span>
                  <div id="viewGuardianEmail" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Guardian Occupation</span>
                  <div id="viewGuardianOccupation" class="detail-value">-</div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/admin-students.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
