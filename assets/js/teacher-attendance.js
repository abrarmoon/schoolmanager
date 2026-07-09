(() => {
  const classesApi = '../api/classes.php';
  const sectionsApi = '../api/sections.php';
  const attendanceApi = '../api/attendance.php';

  const alertBox = document.getElementById('attendanceAlert');
  const classSelect = document.getElementById('attendanceClass');
  const sectionSelect = document.getElementById('attendanceSection');
  const dateInput = document.getElementById('attendanceDate');
  const loadBtn = document.getElementById('loadStudentsBtn');
  const markAllPresentBtn = document.getElementById('markAllPresentBtn');
  const studentsBody = document.getElementById('attendanceStudentsBody');
  const attendanceForm = document.getElementById('attendanceForm');
  const saveBtn = document.getElementById('saveAttendanceBtn');

  const state = {
    classes: [],
    sections: [],
    students: [],
  };

  function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
  }

  function renderClassOptions() {
    classSelect.innerHTML = ['<option value="">Select class</option>']
      .concat(state.classes.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');
  }

  function renderSectionOptions() {
    const classId = classSelect.value;
    const filtered = classId
      ? state.sections.filter((item) => String(item.class_id) === String(classId))
      : [];

    sectionSelect.innerHTML = ['<option value="">Select section</option>']
      .concat(filtered.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');
  }

  function rowStatus(studentId) {
    const checked = attendanceForm.querySelector(`input[name="status_${studentId}"]:checked`);
    return checked ? checked.value : 'present';
  }

  function renderStudents() {
    if (!state.students.length) {
      studentsBody.innerHTML = '<tr><td colspan="7" class="text-muted">No students found for selected class/section.</td></tr>';
      saveBtn.disabled = true;
      return;
    }

    studentsBody.innerHTML = state.students.map((student, index) => {
      const status = student.existing_status || 'present';
      const fullName = `${student.first_name ?? ''} ${student.last_name ?? ''}`.trim();

      return `
        <tr>
          <td>${index + 1}</td>
          <td>${student.admission_no ?? '-'}</td>
          <td>${student.roll_no ?? '-'}</td>
          <td>${fullName || '-'}</td>
          <td class="text-center"><input class="form-check-input" type="radio" name="status_${student.id}" value="present" ${status === 'present' ? 'checked' : ''}></td>
          <td class="text-center"><input class="form-check-input" type="radio" name="status_${student.id}" value="absent" ${status === 'absent' ? 'checked' : ''}></td>
          <td class="text-center"><input class="form-check-input" type="radio" name="status_${student.id}" value="late" ${status === 'late' ? 'checked' : ''}></td>
        </tr>
      `;
    }).join('');

    saveBtn.disabled = false;
  }

  async function loadInitialData() {
    const [classesRes, sectionsRes] = await Promise.all([
      fetch(classesApi),
      fetch(sectionsApi),
    ]);

    const classesData = await classesRes.json();
    const sectionsData = await sectionsRes.json();

    if (!classesData.success) throw new Error(classesData.message || 'Failed to load classes.');
    if (!sectionsData.success) throw new Error(sectionsData.message || 'Failed to load sections.');

    state.classes = Array.isArray(classesData.data) ? classesData.data : [];
    state.sections = Array.isArray(sectionsData.data) ? sectionsData.data : [];

    renderClassOptions();
    renderSectionOptions();
  }

  async function loadStudentsForAttendance() {
    const classId = classSelect.value;
    const sectionId = sectionSelect.value;
    const attendanceDate = dateInput.value;

    if (!classId || !sectionId) {
      showAlert('Please select class and section first.', 'warning');
      return;
    }

    const url = `${attendanceApi}?class_id=${encodeURIComponent(classId)}&section_id=${encodeURIComponent(sectionId)}&attendance_date=${encodeURIComponent(attendanceDate)}`;
    studentsBody.innerHTML = '<tr><td colspan="7" class="text-muted">Loading students...</td></tr>';

    const res = await fetch(url);
    const data = await res.json();

    if (!data.success) {
      throw new Error(data.message || 'Failed to load students for attendance.');
    }

    state.students = Array.isArray(data.data) ? data.data : [];
    renderStudents();
  }

  classSelect.addEventListener('change', () => {
    renderSectionOptions();
    state.students = [];
    renderStudents();
  });

  loadBtn.addEventListener('click', async () => {
    try {
      await loadStudentsForAttendance();
    } catch (error) {
      showAlert(error.message, 'danger');
      studentsBody.innerHTML = `<tr><td colspan="7" class="text-danger">${error.message}</td></tr>`;
      saveBtn.disabled = true;
    }
  });

  markAllPresentBtn.addEventListener('click', () => {
    state.students.forEach((student) => {
      const radio = attendanceForm.querySelector(`input[name="status_${student.id}"][value="present"]`);
      if (radio) {
        radio.checked = true;
      }
    });
  });

  attendanceForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (!state.students.length) {
      showAlert('No students loaded.', 'warning');
      return;
    }

    const payload = {
      class_id: Number(classSelect.value),
      section_id: Number(sectionSelect.value),
      attendance_date: dateInput.value,
      records: state.students.map((student) => ({
        student_id: Number(student.id),
        status: rowStatus(student.id),
      })),
    };

    try {
      const res = await fetch(attendanceApi, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) {
        throw new Error(data.message || 'Failed to save attendance.');
      }

      showAlert('Attendance saved successfully.');
      await loadStudentsForAttendance();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  });

  dateInput.value = new Date().toISOString().slice(0, 10);

  (async () => {
    try {
      await loadInitialData();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  })();
})();
