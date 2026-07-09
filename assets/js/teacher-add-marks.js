(() => {
  const marksApi = '../api/marks.php';

  const alertBox = document.getElementById('marksAlert');
  const examSelect = document.getElementById('examId');
  const subjectSelect = document.getElementById('subjectId');
  const classSelect = document.getElementById('classId');
  const sectionSelect = document.getElementById('sectionId');
  const loadBtn = document.getElementById('loadStudentsBtn');
  const setAllZeroBtn = document.getElementById('setAllZeroBtn');
  const saveBtn = document.getElementById('saveMarksBtn');
  const marksForm = document.getElementById('marksForm');
  const body = document.getElementById('marksStudentsBody');

  const state = {
    sections: [],
    students: [],
  };

  function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
  }

  function renderSections() {
    const classId = classSelect.value;
    const filtered = classId
      ? state.sections.filter((sec) => String(sec.class_id) === String(classId))
      : [];

    sectionSelect.innerHTML = ['<option value="">Select section</option>']
      .concat(filtered.map((sec) => `<option value="${sec.id}">${sec.name}</option>`))
      .join('');
  }

  function renderStudents() {
    if (!state.students.length) {
      body.innerHTML = '<tr><td colspan="5" class="text-muted">No students found.</td></tr>';
      saveBtn.disabled = true;
      return;
    }

    body.innerHTML = state.students.map((student, index) => {
      const fullName = `${student.first_name ?? ''} ${student.last_name ?? ''}`.trim();
      const existing = student.marks_obtained !== null && student.marks_obtained !== undefined
        ? Number(student.marks_obtained)
        : '';

      return `
        <tr>
          <td>${index + 1}</td>
          <td>${student.admission_no ?? '-'}</td>
          <td>${student.roll_no ?? '-'}</td>
          <td>${fullName || '-'}</td>
          <td>
            <input
              type="number"
              class="form-control form-control-sm"
              min="0"
              max="100"
              step="0.01"
              data-student-id="${student.id}"
              value="${existing}"
              placeholder="0-100"
            >
          </td>
        </tr>
      `;
    }).join('');

    saveBtn.disabled = false;
  }

  async function loadMeta() {
    const res = await fetch(`${marksApi}?action=meta`);
    const data = await res.json();
    if (!data.success) throw new Error(data.message || 'Failed to load metadata.');

    const exams = Array.isArray(data.data?.exams) ? data.data.exams : [];
    const subjects = Array.isArray(data.data?.subjects) ? data.data.subjects : [];
    const classes = Array.isArray(data.data?.classes) ? data.data.classes : [];
    state.sections = Array.isArray(data.data?.sections) ? data.data.sections : [];

    examSelect.innerHTML = ['<option value="">Select exam</option>']
      .concat(exams.map((e) => `<option value="${e.id}">${e.name}</option>`))
      .join('');

    subjectSelect.innerHTML = ['<option value="">Select subject</option>']
      .concat(subjects.map((s) => `<option value="${s.id}">${s.name}${s.code ? ` (${s.code})` : ''}</option>`))
      .join('');

    classSelect.innerHTML = ['<option value="">Select class</option>']
      .concat(classes.map((c) => `<option value="${c.id}">${c.name}</option>`))
      .join('');

    renderSections();
  }

  async function loadStudents() {
    const examId = Number(examSelect.value);
    const subjectId = Number(subjectSelect.value);
    const classId = Number(classSelect.value);
    const sectionId = Number(sectionSelect.value);

    if (!examId || !subjectId || !classId || !sectionId) {
      showAlert('Select exam, subject, class and section first.', 'warning');
      return;
    }

    body.innerHTML = '<tr><td colspan="5" class="text-muted">Loading students...</td></tr>';

    const url = `${marksApi}?action=students&exam_id=${examId}&subject_id=${subjectId}&class_id=${classId}&section_id=${sectionId}`;
    const res = await fetch(url);
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.message || 'Failed to load students.');
    }

    state.students = Array.isArray(data.data) ? data.data : [];
    renderStudents();
  }

  classSelect.addEventListener('change', () => {
    renderSections();
    state.students = [];
    renderStudents();
  });

  loadBtn.addEventListener('click', async () => {
    try {
      await loadStudents();
    } catch (error) {
      showAlert(error.message, 'danger');
      body.innerHTML = `<tr><td colspan="5" class="text-danger">${error.message}</td></tr>`;
      saveBtn.disabled = true;
    }
  });

  setAllZeroBtn.addEventListener('click', () => {
    body.querySelectorAll('input[data-student-id]').forEach((input) => {
      input.value = '0';
    });
  });

  marksForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!state.students.length) {
      showAlert('No students loaded.', 'warning');
      return;
    }

    const records = [];
    let invalid = false;

    body.querySelectorAll('input[data-student-id]').forEach((input) => {
      const studentId = Number(input.dataset.studentId);
      const value = input.value.trim();
      if (value === '') {
        return;
      }

      const marks = Number(value);
      if (Number.isNaN(marks) || marks < 0 || marks > 100) {
        invalid = true;
        return;
      }

      records.push({
        student_id: studentId,
        marks_obtained: marks,
      });
    });

    if (invalid) {
      showAlert('Marks must be between 0 and 100.', 'danger');
      return;
    }

    if (!records.length) {
      showAlert('Enter marks for at least one student.', 'warning');
      return;
    }

    const payload = {
      exam_id: Number(examSelect.value),
      subject_id: Number(subjectSelect.value),
      class_id: Number(classSelect.value),
      section_id: Number(sectionSelect.value),
      records,
    };

    try {
      const res = await fetch(marksApi, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) {
        throw new Error(data.message || 'Failed to save marks.');
      }

      showAlert('Marks saved successfully.');
      await loadStudents();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  });

  loadMeta().catch((error) => {
    showAlert(error.message, 'danger');
  });
})();
