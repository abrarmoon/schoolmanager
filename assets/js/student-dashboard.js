(() => {
  const feesApi = '../api/fees.php';

  const studentIdInput = document.getElementById('studentId');
  const alertBox = document.getElementById('feesAlert');
  const pendingCount = document.getElementById('pendingCount');
  const totalDue = document.getElementById('totalDue');
  const body = document.getElementById('pendingFeesBody');
  const paymentBtn = document.getElementById('onlinePaymentBtn');

  function showAlert(message, type = 'info') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
  }

  function renderRows(rows) {
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="7" class="text-muted">No pending fees. Great job!</td></tr>';
      return;
    }

    body.innerHTML = rows.map((item) => `
      <tr>
        <td>${item.invoice_no ?? '-'}</td>
        <td>${item.title ?? '-'}</td>
        <td>${item.fee_month ?? '-'}</td>
        <td>${item.due_date ?? '-'}</td>
        <td>${item.class_name ?? '-'} / ${item.section_name ?? '-'}</td>
        <td class="text-end">${Number(item.due_amount ?? 0).toFixed(2)}</td>
        <td>
          <button class="btn btn-sm btn-outline-success" type="button" data-online-pay="1">Online Payment</button>
        </td>
      </tr>
    `).join('');
  }

  async function loadPendingFees() {
    const studentId = Number(studentIdInput.value || 0);
    if (!studentId) {
      showAlert('Missing student id.', 'warning');
      return;
    }

    const res = await fetch(`${feesApi}?action=pending&student_id=${encodeURIComponent(studentId)}`);
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.message || 'Failed to load pending fees.');
    }

    const summary = data.data?.summary || {};
    const invoices = Array.isArray(data.data?.invoices) ? data.data.invoices : [];

    pendingCount.textContent = String(summary.pending_count ?? 0);
    totalDue.textContent = Number(summary.total_due ?? 0).toFixed(2);
    renderRows(invoices);
  }

  paymentBtn.addEventListener('click', () => {
    showAlert('Online Payment gateway will be integrated soon.', 'secondary');
  });

  body.addEventListener('click', (event) => {
    const target = event.target;
    if (target instanceof HTMLElement && target.dataset.onlinePay === '1') {
      showAlert('Online Payment gateway will be integrated soon.', 'secondary');
    }
  });

  loadPendingFees().catch((error) => {
    showAlert(error.message, 'danger');
    body.innerHTML = `<tr><td colspan="7" class="text-danger">${error.message}</td></tr>`;
  });
})();
