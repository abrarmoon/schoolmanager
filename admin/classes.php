<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Classes Management';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Classes Management</h1>
        <p class="text-muted mb-0">Add, edit, and delete class records.</p>
      </div>
      <a href="sections.php" class="btn btn-outline-primary">Go to Sections</a>
    </div>

    <div id="classAlert" class="alert d-none" role="alert"></div>

    <div class="row g-3">
      <div class="col-lg-4">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <h2 class="h6 mb-3" id="classFormTitle">Add New Class</h2>
            <form id="classForm" novalidate>
              <input type="hidden" id="classId">
              <div class="mb-3">
                <label for="className" class="form-label">Class Name</label>
                <input type="text" class="form-control" id="className" placeholder="Class 10" required>
              </div>
              <div class="mb-3">
                <label for="numericLevel" class="form-label">Numeric Level</label>
                <input type="number" class="form-control" id="numericLevel" placeholder="10">
              </div>
              <div class="mb-3">
                <label for="classDescription" class="form-label">Description</label>
                <textarea class="form-control" id="classDescription" rows="3" placeholder="Optional notes"></textarea>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="classSubmitBtn">Save Class</button>
                <button type="button" class="btn btn-outline-secondary d-none" id="classCancelEdit">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card shadow-sm border-0">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle" id="classesTable">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Level</th>
                    <th>Description</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="classesTableBody">
                  <tr>
                    <td colspan="5" class="text-muted">Loading classes...</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

<script src="../assets/js/admin-classes.js"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
