<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Sections Management';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Sections Management</h1>
        <p class="text-muted mb-0">Add, edit, and delete sections under classes.</p>
      </div>
      <a href="classes.php" class="btn btn-outline-primary">Go to Classes</a>
    </div>

    <div id="sectionAlert" class="alert d-none" role="alert"></div>

    <div class="row g-3">
      <div class="col-lg-4">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <h2 class="h6 mb-3" id="sectionFormTitle">Add New Section</h2>
            <form id="sectionForm" novalidate>
              <input type="hidden" id="sectionId">
              <div class="mb-3">
                <label for="sectionClass" class="form-label">Class</label>
                <select class="form-select" id="sectionClass" required>
                  <option value="">Select class</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="sectionName" class="form-label">Section Name</label>
                <input type="text" class="form-control" id="sectionName" placeholder="A" required>
              </div>
              <div class="mb-3">
                <label for="sectionRoom" class="form-label">Room No</label>
                <input type="text" class="form-control" id="sectionRoom" placeholder="R-101">
              </div>
              <div class="mb-3">
                <label for="sectionCapacity" class="form-label">Capacity</label>
                <input type="number" class="form-control" id="sectionCapacity" placeholder="40">
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="sectionSubmitBtn">Save Section</button>
                <button type="button" class="btn btn-outline-secondary d-none" id="sectionCancelEdit">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle" id="sectionsTable">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Class</th>
                    <th>Section</th>
                    <th>Room</th>
                    <th>Capacity</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="sectionsTableBody">
                  <tr>
                    <td colspan="6" class="text-muted">Loading sections...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<script src="../assets/js/admin-sections.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
