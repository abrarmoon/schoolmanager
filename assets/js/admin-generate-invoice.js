(() => {
  const classesApi = '../api/classes.php';
  const sectionsApi = '../api/sections.php';
  const feesApi = '../api/fees.php';

  const form = document.getElementById('invoiceForm');
  const alertBox = document.getElementById('invoiceAlert');
  const summaryBox = document.getElementById('invoiceSummary');
  const summaryText = document.getElementById('invoiceSummaryText');

  const classSelect = document.getElementById('invoiceClass');
  const sectionSelect = document.getElementById('invoiceSection');
  const studentIdInput = document.getElementById('admission_id');
  const studentNameInput = document.getElementById('invoiceStudentName');
  const titleInput = document.getElementById('invoiceTitle');
  const monthInput = document.getElementById('invoiceMonth');
  const amountInput = document.getElementById('invoiceAmount');
  const paidDateInput = document.getElementById('invoicePaidDate');

  let sections = [];

  function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3500);
  }

  function renderSections() {
    const classId = classSelect.value;
    const filtered = classId
      ? sections.filter((item) => String(item.class_id) === String(classId))
      : [];

    sectionSelect.innerHTML = ['<option value="">All sections</option>']
      .concat(filtered.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');
  }

  async function loadDropdowns() {
    const [classesRes, sectionsRes] = await Promise.all([
      fetch(classesApi),
      fetch(sectionsApi),
    ]);

    const classesData = await classesRes.json();
    const sectionsData = await sectionsRes.json();

    if (!classesData.success) throw new Error(classesData.message || 'Failed to load classes');
    if (!sectionsData.success) throw new Error(sectionsData.message || 'Failed to load sections');

    const classOptions = Array.isArray(classesData.data) ? classesData.data : [];
    sections = Array.isArray(sectionsData.data) ? sectionsData.data : [];

    classSelect.innerHTML = ['<option value="">Select class</option>']
      .concat(classOptions.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');

    renderSections();
  }

  classSelect.addEventListener('change', renderSections);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const payload = {
      class_id: Number(classSelect.value),
      section_id: sectionSelect.value ? Number(sectionSelect.value) : null,
      student_id: studentIdInput ? studentIdInput.value.trim() : null,
      student_name: studentNameInput ? studentNameInput.value.trim() : null,
      title: titleInput.value.trim(),
      fee_month: monthInput.value,
      amount: Number(amountInput.value),
      paid_date: paidDateInput.value,
      due_date: paidDateInput.value // Sent for backend backward compatibility
    };

    if (!payload.class_id || !payload.title || !payload.fee_month || !payload.amount || !payload.paid_date) {
      showAlert('Please fill all required fields.', 'warning');
      return;
    }

    try {
      const res = await fetch(feesApi, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Invoice generation failed');

      showAlert('Invoices generated successfully.');
      
      // Populate Printable Invoice View
      if (document.getElementById('previewStudentName')) {
        document.getElementById('previewStudentName').textContent = payload.student_name || '-';
        document.getElementById('previewStudentId').textContent = payload.student_id || '-';
        document.getElementById('previewClass').textContent = classSelect.options[classSelect.selectedIndex]?.text || '-';
        document.getElementById('previewSection').textContent = sectionSelect.options[sectionSelect.selectedIndex]?.text || '-';
        document.getElementById('previewTitle').textContent = payload.title;
        document.getElementById('previewMonth').textContent = payload.fee_month;
        document.getElementById('previewPaidDate').textContent = payload.paid_date;
        document.getElementById('previewAmount').textContent = '$' + payload.amount.toFixed(2);
        document.getElementById('previewTotal').textContent = '$' + payload.amount.toFixed(2);
        document.getElementById('previewInvoiceNo').textContent = 'INV-' + Math.floor(100000 + Math.random() * 900000);
      }

      const previewContainer = document.getElementById('invoicePreviewContainer');
      if (previewContainer) previewContainer.classList.remove('d-none');

      // Trigger Print automatically after a short delay for DOM render
      setTimeout(() => {
        window.print();
        if (previewContainer) previewContainer.classList.add('d-none');
      }, 800);

    } catch (error) {
      if (summaryBox) {
        summaryBox.classList.add('d-none');
      }
      showAlert(error.message, 'danger');
    }
  });

  monthInput.value = new Date().toISOString().slice(0, 7);
  paidDateInput.value = new Date().toISOString().slice(0, 10);

  loadDropdowns().catch((error) => showAlert(error.message, 'danger'));
})();
