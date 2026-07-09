(() => {
  const marksApi = '../api/marks.php';

  const studentIdInput = document.getElementById('studentId');
  const examSelect = document.getElementById('examId');
  const loadBtn = document.getElementById('loadResultBtn');
  const alertBox = document.getElementById('resultAlert');
  const wrap = document.getElementById('resultCardWrap');

  const studentName = document.getElementById('studentName');
  const studentClassSection = document.getElementById('studentClassSection');
  const examName = document.getElementById('examName');
  const marksBody = document.getElementById('resultMarksBody');

  const summaryTotal = document.getElementById('summaryTotal');
  const summaryAverage = document.getElementById('summaryAverage');
  const summaryGrade = document.getElementById('summaryGrade');

  function showAlert(message, type = 'info') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
  }

  function renderResult(payload) {
    const student = payload.student || {};
    const exam = payload.exam || {};
    const summary = payload.summary || {};
    const marks = Array.isArray(payload.marks) ? payload.marks : [];

    studentName.textContent = `${student.first_name ?? ''} ${student.last_name ?? ''}`.trim() || '-';
    studentClassSection.textContent = `${student.class_name ?? '-'} / ${student.section_name ?? '-'}`;
    examName.textContent = exam.name ?? '-';

    if (!marks.length) {
      marksBody.innerHTML = '<tr><td colspan="4" class="text-muted">No marks found for this exam.</td></tr>';
    } else {
      marksBody.innerHTML = marks.map((row) => `
        <tr>
          <td>${row.subject_name ?? '-'}</td>
          <td>${row.subject_code ?? '-'}</td>
          <td class="text-end">${Number(row.marks_obtained ?? 0).toFixed(2)}</td>
          <td class="text-center"><span class="badge text-bg-primary">${row.grade ?? '-'}</span></td>
        </tr>
      `).join('');
    }

    summaryTotal.textContent = Number(summary.total_marks ?? 0).toFixed(2);
    summaryAverage.textContent = Number(summary.average_marks ?? 0).toFixed(2);
    summaryGrade.textContent = summary.overall_grade ?? '-';

    wrap.classList.remove('d-none');
  }

  async function loadExams() {
    const res = await fetch(`${marksApi}?action=meta`);
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'Failed to load exams.');

    const exams = Array.isArray(data.data?.exams) ? data.data.exams : [];
    examSelect.innerHTML = ['<option value="">Select exam</option>']
      .concat(exams.map((exam) => `<option value="${exam.id}">${exam.name}</option>`))
      .join('');
  }

  async function loadResultCard() {
    const studentId = Number(studentIdInput.value || 0);
    const examId = Number(examSelect.value || 0);

    if (!studentId || !examId) {
      showAlert('Select an exam first.', 'warning');
      return;
    }

    const res = await fetch(`${marksApi}?action=result_card&student_id=${studentId}&exam_id=${examId}`);
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.message || 'Failed to load result card.');
    }

    renderResult(data.data || {});
  }

  loadBtn.addEventListener('click', () => {
    loadResultCard().catch((error) => {
      showAlert(error.message, 'danger');
      wrap.classList.add('d-none');
    });
  });

  loadExams().catch((error) => {
    showAlert(error.message, 'danger');
  });
})();
