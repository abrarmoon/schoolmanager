<?php

declare(strict_types=1);

session_start();
$_SESSION['role'] = 'admin';

$currentUser = [
  'name' => 'Admin User',
  'role' => 'Admin',
];
$pageTitle = 'Admin - Generate Invoice';
$basePath = '../';
$assetBase = '../assets';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
/* Print Specific CSS */
@media print {
    body * { visibility: hidden; }
    .no-print { display: none !important; }
    #invoicePreviewContainer, #invoicePreviewContainer * { visibility: visible; }
    #invoicePreviewContainer { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 20px; border: none; }
    .table thead th { background-color: #f8f9fa !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .badge.bg-success { background-color: #198754 !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>

<main id="mainContent" class="layout-content app-content content p-3 p-lg-4">
  <div class="container-fluid no-print">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h1 class="h4 mb-1">Generate Invoice</h1>
        <p class="text-muted mb-0">Create fee invoices in bulk for a class or class-section.</p>
      </div>
      <a href="all-students.php" class="btn btn-outline-primary">All Students</a>
    </div>

    <div id="invoiceAlert" class="alert d-none" role="alert"></div>

    <div class="card border-0 shadow-sm">
      <div class="card-body">
        <form id="invoiceForm" class="row g-3" novalidate>
          <div class="col-md-3">
            <label for="admission_id" class="form-label">Admission ID *</label>
            <input type="text" id="admission_id" class="form-control" placeholder="Search Admission ID..." required>
          </div>

          <div class="col-md-3">
            <label for="invoiceStudentName" class="form-label">Student Name</label>
            <input type="text" id="invoiceStudentName" class="form-control" placeholder="Auto-filled" readonly>
          </div>

          <div class="col-md-3">
            <label for="invoiceClass" class="form-label">Class *</label>
            <select id="invoiceClass" class="form-select" required>
              <option value="">Select class</option>
            </select>
          </div>

          <div class="col-md-3">
            <label for="invoiceSection" class="form-label">Section (Optional)</label>
            <select id="invoiceSection" class="form-select">
              <option value="">All sections</option>
            </select>
          </div>

          <div class="col-md-3">
            <label for="invoiceTitle" class="form-label">Fee Title *</label>
            <input type="text" id="invoiceTitle" class="form-control" value="Tuition Fee" required>
          </div>

          <div class="col-md-3">
            <label for="invoiceMonth" class="form-label">Fee Month (YYYY-MM) *</label>
            <input type="month" id="invoiceMonth" class="form-control" required>
          </div>

          <div class="col-md-3">
            <label for="invoiceAmount" class="form-label">Amount *</label>
            <input type="number" id="invoiceAmount" class="form-control" min="1" step="0.01" required>
          </div>

          <div class="col-md-3">
            <label for="invoicePaidDate" class="form-label">Paid Date *</label>
            <input type="date" id="invoicePaidDate" class="form-control" required>
          </div>

          <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Generate Invoice</button>
            <button type="reset" class="btn btn-outline-secondary">Reset</button>
          </div>
        </form>

        <div id="invoiceSummary" class="mt-3 d-none">
          <div class="alert alert-info mb-0" id="invoiceSummaryText"></div>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Printable Invoice Layout -->
  <div class="container-fluid d-none" id="invoicePreviewContainer">
    <div style="border: 1px solid #ddd; padding: 30px; background: #fff;">
        <div style="border-bottom: 2px solid #ddd; padding-bottom: 20px; margin-bottom: 20px;" class="d-flex justify-content-between">
            <div>
                <h2 style="color: #10b981; margin: 0;">PAYMENT RECEIPT</h2>
                <p style="margin: 0; color: #666;">Receipt No: <strong id="previewInvoiceNo" style="color: #000;">#</strong></p>
            </div>
            <div class="text-end">
                <h4 style="margin: 0;">SchoolManager Academy</h4>
                <p style="margin: 0; color: #666;">contact@schoolmanager.com</p>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-6">
                <p style="margin-bottom: 4px; color: #666;">Billed To</p>
                <h5 id="previewStudentName" style="margin-bottom: 4px; color: #0d6efd;">-</h5>
                <p style="margin-bottom: 4px;">Student ID: <strong id="previewStudentId">-</strong></p>
                <p style="margin-bottom: 4px;">Class: <span id="previewClass">-</span> | Section: <span id="previewSection">-</span></p>
            </div>
            <div class="col-6 text-end">
                <p style="margin-bottom: 4px; color: #666;">Payment Status</p>
                <span class="badge bg-success fs-6 px-3 py-2 mb-2">PAID</span>
                <p style="margin-bottom: 4px; color: #666;">Paid Date</p>
                <p id="previewPaidDate" style="font-weight: bold;">-</p>
            </div>
        </div>
        <table class="table table-bordered mb-4">
            <thead class="table-light"><tr><th>Description</th><th>Fee Month</th><th class="text-end">Amount</th></tr></thead>
            <tbody><tr><td id="previewTitle" class="fw-medium text-dark">-</td><td id="previewMonth" class="text-muted">-</td><td class="text-end fw-bold" id="previewAmount">$0.00</td></tr></tbody>
            <tfoot><tr><td colspan="2" class="text-end fw-bold">Total Paid</td><td class="text-end fw-bold text-success fs-5" id="previewTotal">$0.00</td></tr></tfoot>
        </table>
        <div class="row mt-5 pt-4 text-center">
            <div class="col-6"><div class="border-top border-dark w-50 mx-auto mt-4 pt-2 fw-bold text-muted small text-uppercase">Parent / Guardian</div></div>
            <div class="col-6"><div class="border-top border-dark w-50 mx-auto mt-4 pt-2 fw-bold text-muted small text-uppercase">Authorized Signature</div></div>
        </div>
    </div>
  </div>

<script src="../assets/js/admin-generate-invoice.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
$(document).ready(function() {
    $('#admission_id').on('blur', function() {
        var admissionId = $(this).val().trim();
        
        if (admissionId !== '') {
            $.ajax({
                url: '../api/fetch_student.php',
                type: 'GET',
                data: { admission_id: admissionId },
                dataType: 'json',
                success: function(response) {
                    if (response.success && response.data) {
                        $('#invoiceStudentName').val(response.data.first_name + ' ' + (response.data.last_name || ''));
                        
                        // Set class and trigger native change event so sections render
                        var classSelect = document.getElementById('invoiceClass');
                        classSelect.value = response.data.class_id;
                        classSelect.dispatchEvent(new Event('change'));
                        
                        setTimeout(function() {
                            $('#invoiceSection').val(response.data.section_id);
                        }, 100);
                    } else {
                        $('#invoiceStudentName').val('');
                        alert('Student not found. Please verify the Admission ID.');
                    }
                },
                error: function() {
                    alert('An error occurred while fetching student details.');
                }
            });
        } else {
            $('#invoiceStudentName').val('');
        }
    });
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
