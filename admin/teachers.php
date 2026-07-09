<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

require_once __DIR__ . '/../config/db.php';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Staff';
$basePath = '../';
$assetBase = '../assets';

$teachers = [];
$errorMessage = '';

function teacherColumnExists(PDO $pdo, string $column): bool
{
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name');
  $stmt->execute([
    'table_name' => 'teachers',
    'column_name' => $column,
  ]);

  return (int) $stmt->fetchColumn() > 0;
}

function ensureTeacherStatusColumn(PDO $pdo): void
{
  if (teacherColumnExists($pdo, 'status')) {
    return;
  }

  $pdo->exec('ALTER TABLE teachers ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 1');
}

try {
  $pdo = db();
  ensureTeacherStatusColumn($pdo);

  $stmt = $pdo->query(
    'SELECT
      t.id,
      t.first_name,
      t.last_name,
      t.phone,
      t.qualification,
      t.specialization,
      t.experience_years,
      t.joining_date,
      t.status,
      u.email,
      u.username,
      u.is_active
    FROM teachers t
    LEFT JOIN users u ON u.id = t.user_id
    WHERE t.status = 1
    ORDER BY t.id ASC'
  );

  $teachers = $stmt->fetchAll();
} catch (Throwable $e) {
  $errorMessage = $e->getMessage();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
  .detail-label {
    display: block;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.02em;
    color: #6c757d;
    margin-bottom: 0.15rem;
  }

  .detail-value {
    font-weight: 500;
    color: #212529;
    word-break: break-word;
  }

  #viewTeacherModal .row > [class*="col-"] {
    padding-bottom: 0.35rem;
  }

  #teacherEditModal .modal-body,
  #teacherAddModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
  }
</style>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4" style="flex-grow: 1; min-width: 0;">
  <div class="container-fluid">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Staff</h1>
        <p class="text-muted mb-0">Teachers list loaded from the database.</p>
      </div>
      <button type="button" id="newStaffBtn" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#teacherAddModal">New Staff</button>
    </div>

    <div id="teachersAlert" class="alert d-none" role="alert"></div>

    <?php if ($errorMessage !== ''): ?>
      <div class="alert alert-danger" role="alert">
        Failed to load staff data: <?= htmlspecialchars($errorMessage) ?>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead>
              <tr>
                <th>SL</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Qualification</th>
                <th>Specialization</th>
                <th>Experience</th>
                <th>Joining Date</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($teachers)): ?>
                <tr>
                  <td colspan="10" class="text-muted">No teachers found.</td>
                </tr>
              <?php else: ?>
                <?php
                  $current_page = max(1, (int) ($_GET['page'] ?? 1));
                  $limit = max(1, (int) ($_GET['limit'] ?? 20));
                ?>
                <?php foreach ($teachers as $index => $teacher): ?>
                  <?php $sl_no = (($current_page - 1) * $limit) + $index + 1; ?>
                  <tr>
                    <td><?= (int) $sl_no ?></td>
                    <td><?= htmlspecialchars(trim((string) ($teacher['first_name'] ?? '') . ' ' . (string) ($teacher['last_name'] ?? ''))) ?></td>
                    <td><?= htmlspecialchars((string) ($teacher['email'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string) ($teacher['phone'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string) ($teacher['qualification'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string) ($teacher['specialization'] ?? '-')) ?></td>
                    <td><?= htmlspecialchars((string) ($teacher['experience_years'] ?? '0')) ?> years</td>
                    <td><?= htmlspecialchars((string) ($teacher['joining_date'] ?? '-')) ?></td>
                    <td>
                      <?php if ((int) ($teacher['is_active'] ?? 0) === 1): ?>
                        <span class="badge text-bg-success">Active</span>
                      <?php else: ?>
                        <span class="badge text-bg-secondary">Inactive</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="d-flex gap-2">
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-info view-teacher-btn"
                          data-action="view"
                          data-id="<?= (int) ($teacher['id'] ?? 0) ?>"
                          title="View Details"
                        >
                          <i class="fas fa-eye"></i>
                        </button>
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-primary"
                          data-action="edit"
                          data-id="<?= (int) ($teacher['id'] ?? 0) ?>"
                          title="Edit"
                        >
                          <i class="fa-solid fa-pen"></i>
                        </button>
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-danger"
                          data-action="delete"
                          data-id="<?= (int) ($teacher['id'] ?? 0) ?>"
                          title="Delete"
                        >
                          <i class="fa-solid fa-trash"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="teacherEditModal" tabindex="-1" aria-labelledby="teacherEditModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="teacherEditModalLabel">Edit Teacher</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="teacherEditForm">
          <div class="modal-body">
            <input type="hidden" id="editTeacherId">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="editTeacherName">Name *</label>
                <input type="text" id="editTeacherName" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherEmail">Email *</label>
                <input type="email" id="editTeacherEmail" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherPhone">Phone</label>
                <input type="text" id="editTeacherPhone" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherQualification">Qualification</label>
                <input type="text" id="editTeacherQualification" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherExperience">Experience</label>
                <input type="number" id="editTeacherExperience" class="form-control" placeholder="Years">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherJoiningDate">Joining Date</label>
                <input type="date" id="editTeacherJoiningDate" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherDesignation">Designation</label>
                <input type="text" id="editTeacherDesignation" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherSpecialization">Specialization</label>
                <input type="text" id="editTeacherSpecialization" name="specialization" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="editTeacherDepartment">Department</label>
                <input type="text" id="editTeacherDepartment" class="form-control">
              </div>
              <div class="col-12">
                <label class="form-label" for="editTeacherAddress">Address</label>
                <textarea id="editTeacherAddress" class="form-control" rows="2"></textarea>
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

  <div class="modal fade" id="teacherAddModal" tabindex="-1" aria-labelledby="teacherAddModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="teacherAddModalLabel">New Staff</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="teacherAddForm">
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="addTeacherName">Name *</label>
                <input type="text" id="addTeacherName" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherEmail">Email *</label>
                <input type="email" id="addTeacherEmail" class="form-control" required>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherPhone">Phone</label>
                <input type="text" id="addTeacherPhone" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherQualification">Qualification</label>
                <input type="text" id="addTeacherQualification" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherExperience">Experience</label>
                <input type="number" id="addTeacherExperience" class="form-control" placeholder="Years">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherJoiningDate">Joining Date</label>
                <input type="date" id="addTeacherJoiningDate" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherDesignation">Designation</label>
                <input type="text" id="addTeacherDesignation" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherSpecialization">Specialization</label>
                <input type="text" id="addTeacherSpecialization" name="specialization" class="form-control">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="addTeacherDepartment">Department</label>
                <input type="text" id="addTeacherDepartment" class="form-control">
              </div>
              <div class="col-12">
                <label class="form-label" for="addTeacherAddress">Address</label>
                <textarea id="addTeacherAddress" class="form-control" rows="2"></textarea>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Add Staff</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="viewTeacherModal" tabindex="-1" aria-labelledby="viewTeacherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="viewTeacherModalLabel">Teacher Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="container-fluid px-0">
            <div class="mb-4">
              <h6 class="mb-3 border-bottom pb-2">Personal Info</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <span class="detail-label">Name</span>
                  <div id="viewTeacherName" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Phone</span>
                  <div id="viewTeacherPhone" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Email</span>
                  <div id="viewTeacherEmail" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Address</span>
                  <div id="viewTeacherAddress" class="detail-value">-</div>
                </div>
              </div>
            </div>

            <div>
              <h6 class="mb-3 border-bottom pb-2">Academic Info</h6>
              <div class="row g-3">
                <div class="col-md-6">
                  <span class="detail-label">Qualification</span>
                  <div id="viewTeacherQualification" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Specialization</span>
                  <div id="viewTeacherSpecialization" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Experience</span>
                  <div id="viewTeacherExperience" class="detail-value">-</div>
                </div>
                <div class="col-md-6">
                  <span class="detail-label">Joining Date</span>
                  <div id="viewTeacherJoiningDate" class="detail-value">-</div>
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

<script>
document.addEventListener('DOMContentLoaded', function () {
  if (typeof $ !== 'undefined') {
    $(document).on('click', '.view-teacher-btn', function () {
      const teacherId = $(this).data('id');
      
      $.ajax({
        url: 'get_teacher_details.php',
        type: 'GET',
        data: { id: teacherId },
        dataType: 'json',
        success: function (res) {
          if (res.success && res.data) {
            $('#viewTeacherName').text(res.data.name || '-');
            $('#viewTeacherPhone').text(res.data.phone || '-');
            $('#viewTeacherEmail').text(res.data.email || '-');
            $('#viewTeacherQualification').text(res.data.qualification || '-');
            $('#viewTeacherAddress').text(res.data.address || '-');
            $('#viewTeacherSpecialization').text(res.data.specialization || '-');
            $('#viewTeacherExperience').text(res.data.experience_years ? res.data.experience_years + ' years' : '-');
            $('#viewTeacherJoiningDate').text(res.data.joining_date || '-');
            
            const viewModal = new bootstrap.Modal(document.getElementById('viewTeacherModal'));
            viewModal.show();
          } else {
            alert(res.message || 'Failed to fetch details.');
          }
        },
        error: function () {
          alert('An error occurred while fetching details.');
        }
      });
    });
  }
});
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/admin-teachers.js" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
