(() => {
  const classesApi = '../api/classes.php';
  const sectionsApi = '../api/sections.php';
  const studentsApi = '../api/student-admission.php';

  const alertBox = document.getElementById('admissionAlert');
  const form = document.getElementById('admissionForm');

  const classSelect = document.getElementById('classId');
  const sectionSelect = document.getElementById('sectionId');

  let classes = [];
  let sections = [];

  function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 3000);
  }

  function renderClassOptions() {
    classSelect.innerHTML = ['<option value="">Select class</option>']
      .concat(classes.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');
  }

  function renderSectionOptions(selectedClassId = '') {
    const filtered = selectedClassId
      ? sections.filter((item) => String(item.class_id) === String(selectedClassId))
      : sections;

    sectionSelect.innerHTML = ['<option value="">Select section</option>']
      .concat(filtered.map((item) => `<option value="${item.id}">${item.name}${item.class_name ? ` (${item.class_name})` : ''}</option>`))
      .join('');
  }

  async function loadDropdownData() {
    const [classRes, sectionRes] = await Promise.all([
      fetch(classesApi),
      fetch(sectionsApi),
    ]);

    const classData = await classRes.json();
    const sectionData = await sectionRes.json();

    if (!classData.success) throw new Error(classData.message || 'Failed to load classes.');
    if (!sectionData.success) throw new Error(sectionData.message || 'Failed to load sections.');

    classes = Array.isArray(classData.data) ? classData.data : [];
    sections = Array.isArray(sectionData.data) ? sectionData.data : [];

    renderClassOptions();
    renderSectionOptions();
  }

  classSelect.addEventListener('change', () => {
    renderSectionOptions(classSelect.value);
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const payload = {
      admission_no: document.getElementById('admissionNo').value.trim(),
      roll_no: document.getElementById('rollNo').value.trim(),
      first_name: document.getElementById('firstName').value.trim(),
      last_name: document.getElementById('lastName').value.trim(),
      date_of_birth: document.getElementById('dob').value,
      gender: document.getElementById('gender').value,
      blood_group: document.getElementById('bloodGroup').value.trim(),
      phone: document.getElementById('studentPhone').value.trim(),
      address: document.getElementById('studentAddress').value.trim(),
      class_id: Number(classSelect.value),
      section_id: Number(sectionSelect.value),
      guardian_name: document.getElementById('guardianName').value.trim(),
      guardian_phone: document.getElementById('guardianPhone').value.trim(),
      guardian_email: document.getElementById('guardianEmail').value.trim(),
      guardian_occupation: document.getElementById('guardianOccupation').value.trim(),
    };

    if (!payload.admission_no || !payload.first_name || !payload.class_id || !payload.section_id || !payload.guardian_name || !payload.guardian_phone) {
      showAlert('Please fill all required fields.', 'warning');
      return;
    }

    try {
      const res = await fetch(studentsApi, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Admission failed');

      showAlert('Student admitted successfully.');
      form.reset();
      renderSectionOptions();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  });

  (async () => {
    try {
      await loadDropdownData();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  })();
})();
