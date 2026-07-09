(() => {
  const studentsApi = '../api/students.php';
  const classesApi = '../api/classes.php';
  const sectionsApi = '../api/sections.php';

  const alertBox = document.getElementById('studentsAlert');
  const tableBody = document.getElementById('studentsTableBody');
  const paginationContainer = document.getElementById('studentsPagination');
  const paginationSummary = document.getElementById('studentsPaginationSummary');
  const pageSizeSelect = document.getElementById('pageSizeSelect');

  const searchInput = document.getElementById('search');
  const classFilter = document.getElementById('filterClass');
  const sectionFilter = document.getElementById('filterSection');
  const resetBtn = document.getElementById('resetFilters');
  const editForm = document.getElementById('studentEditForm');
  const editStudentId = document.getElementById('editStudentId');
  const editAdmissionNo = document.getElementById('editAdmissionNo');
  const editRollNo = document.getElementById('editRollNo');
  const editFirstName = document.getElementById('editFirstName');
  const editLastName = document.getElementById('editLastName');
  const editDob = document.getElementById('editDob');
  const editGender = document.getElementById('editGender');
  const editBloodGroup = document.getElementById('editBloodGroup');
  const editStudentPhone = document.getElementById('editStudentPhone');
  const editStudentAddress = document.getElementById('editStudentAddress');
  const editClassId = document.getElementById('editClassId');
  const editSectionId = document.getElementById('editSectionId');
  const editGuardianName = document.getElementById('editGuardianName');
  const editGuardianPhone = document.getElementById('editGuardianPhone');
  const editGuardianEmail = document.getElementById('editGuardianEmail');
  const editGuardianOccupation = document.getElementById('editGuardianOccupation');

  const viewAdmissionNo = document.getElementById('viewAdmissionNo');
  const viewRollNo = document.getElementById('viewRollNo');
  const viewStudentName = document.getElementById('viewStudentName');
  const viewStudentGender = document.getElementById('viewStudentGender');
  const viewStudentDob = document.getElementById('viewStudentDob');
  const viewStudentBloodGroup = document.getElementById('viewStudentBloodGroup');
  const viewStudentPhone = document.getElementById('viewStudentPhone');
  const viewStudentAddress = document.getElementById('viewStudentAddress');
  const viewStudentClass = document.getElementById('viewStudentClass');
  const viewStudentSection = document.getElementById('viewStudentSection');
  const viewGuardianName = document.getElementById('viewGuardianName');
  const viewGuardianPhone = document.getElementById('viewGuardianPhone');
  const viewGuardianEmail = document.getElementById('viewGuardianEmail');
  const viewGuardianOccupation = document.getElementById('viewGuardianOccupation');

  const editModalElement = document.getElementById('studentEditModal');
  const editModal = (editModalElement && window.bootstrap && window.bootstrap.Modal)
    ? new window.bootstrap.Modal(editModalElement)
    : null;

  const viewModalElement = document.getElementById('studentViewModal');
  const viewModal = (viewModalElement && window.bootstrap && window.bootstrap.Modal)
    ? new window.bootstrap.Modal(viewModalElement)
    : null;

  let allSections = [];
  let currentPage = 1;
  let perPage = Number(pageSizeSelect?.value || 20);
  let totalPages = 1;
  let totalRows = 0;

  function showAlert(message, type = 'warning') {
    if (typeof Swal !== 'undefined') {
      const iconMap = { 'success': 'success', 'danger': 'error', 'warning': 'warning', 'info': 'info' };
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: iconMap[type] || 'warning',
        title: message,
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
      });
    } else {
      if (!alertBox) return;
      alertBox.className = `alert alert-${type}`;
      alertBox.textContent = message;
      alertBox.classList.remove('d-none');
      setTimeout(() => alertBox.classList.add('d-none'), 3000);
    }
  }

  function setButtonLoading(btn, isLoading, text = 'Saving...') {
    if (!btn) return;
    if (isLoading) {
      btn.dataset.originalText = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = `<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> ${text}`;
    } else {
      btn.disabled = false;
      if (btn.dataset.originalText) {
        btn.innerHTML = btn.dataset.originalText;
      }
    }
  }

  function renderRows(students, context = {}) {
    if (!students.length) {
      // Keep this log for production debugging when API/filter mismatch causes empty table.
      console.warn('No students found for current query.', context);
      tableBody.innerHTML = '<tr><td colspan="8" class="text-muted">No students found.</td></tr>';
      return;
    }

    tableBody.innerHTML = students.map((item, index) => `
      <tr>
        <td>${((currentPage - 1) * perPage) + index + 1}</td>
        <td>${item.admission_no ?? '-'}</td>
        <td>${[item.first_name ?? '', item.last_name ?? ''].join(' ').trim() || '-'}</td>
        <td>${item.class_name ?? '-'} / ${item.section_name ?? '-'}</td>
        <td>${item.phone ?? '-'}</td>
        <td>${item.guardian_name ?? '-'}</td>
        <td>${item.guardian_phone ?? '-'}</td>
        <td>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-info" data-action="view" data-id="${item.id}" title="View Details">
              <i class="fas fa-eye"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${item.id}" title="Edit">
              <i class="fa-solid fa-pen"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}" title="Delete">
              <i class="fa-solid fa-trash"></i>
            </button>
          </div>
        </td>
      </tr>
    `).join('');
  }

  function getVisiblePages(current, total) {
    const pages = [];

    if (total <= 7) {
      for (let i = 1; i <= total; i += 1) {
        pages.push(i);
      }
      return pages;
    }

    pages.push(1);

    if (current > 3) {
      pages.push('ellipsis-left');
    }

    const start = Math.max(2, current - 1);
    const end = Math.min(total - 1, current + 1);

    for (let i = start; i <= end; i += 1) {
      pages.push(i);
    }

    if (current < total - 2) {
      pages.push('ellipsis-right');
    }

    pages.push(total);

    return pages;
  }

  function renderPagination() {
    if (!paginationContainer) {
      return;
    }

    if (totalRows === 0) {
      paginationContainer.innerHTML = '';
      if (paginationSummary) {
        paginationSummary.textContent = 'No students found.';
      }
      return;
    }

    const start = (currentPage - 1) * perPage + 1;
    const end = Math.min(currentPage * perPage, totalRows);

    if (paginationSummary) {
      paginationSummary.textContent = `Showing ${start}-${end} of ${totalRows} students`;
    }

    const pageItems = getVisiblePages(currentPage, totalPages);

    const prevDisabled = currentPage <= 1 ? ' disabled' : '';
    const nextDisabled = currentPage >= totalPages ? ' disabled' : '';

    const html = [];
    html.push(`<li class="page-item${prevDisabled}"><button class="page-link" data-page="${Math.max(1, currentPage - 1)}" type="button">Previous</button></li>`);

    for (const item of pageItems) {
      if (typeof item === 'string') {
        html.push('<li class="page-item disabled"><span class="page-link">...</span></li>');
      } else {
        const active = item === currentPage ? ' active' : '';
        html.push(`<li class="page-item${active}"><button class="page-link" data-page="${item}" type="button">${item}</button></li>`);
      }
    }

    html.push(`<li class="page-item${nextDisabled}"><button class="page-link" data-page="${Math.min(totalPages, currentPage + 1)}" type="button">Next</button></li>`);

    paginationContainer.innerHTML = html.join('');
  }

  function renderSectionOptions(targetSelect, selectedClassId = '', selectedSectionId = '') {
    const filtered = selectedClassId
      ? allSections.filter((item) => String(item.class_id) === String(selectedClassId))
      : allSections;

    targetSelect.innerHTML = ['<option value="">Select section</option>']
      .concat(filtered.map((item) => `<option value="${item.id}" ${String(item.id) === String(selectedSectionId) ? 'selected' : ''}>${item.name}${item.class_name ? ` (${item.class_name})` : ''}</option>`))
      .join('');
  }

  async function loadClasses() {
    const data = await fetchJson(classesApi);

    if (!data.success) {
      throw new Error(data.message || 'Failed to load classes');
    }

    const rows = Array.isArray(data.data) ? data.data : [];
    classFilter.innerHTML = ['<option value="">All classes</option>']
      .concat(rows.map((item) => `<option value="${item.id}">${item.name}</option>`))
      .join('');
  }

  async function loadSections() {
    const data = await fetchJson(sectionsApi);

    if (!data.success) {
      throw new Error(data.message || 'Failed to load sections');
    }

    allSections = Array.isArray(data.data) ? data.data : [];
    renderSectionFilter();
  }

  function renderSectionFilter() {
    const selectedClassId = classFilter.value;
    const filtered = selectedClassId
      ? allSections.filter((item) => String(item.class_id) === String(selectedClassId))
      : allSections;

    sectionFilter.innerHTML = ['<option value="">All sections</option>']
      .concat(filtered.map((item) => `<option value="${item.id}">${item.name}${item.class_name ? ` (${item.class_name})` : ''}</option>`))
      .join('');
  }

  function renderEditClassOptions(selectedClassId = '') {
    const classOptions = ['<option value="">Select class</option>']
      .concat(Array.from(classFilter.options)
        .filter((option) => option.value !== '')
        .map((option) => `<option value="${option.value}" ${String(option.value) === String(selectedClassId) ? 'selected' : ''}>${option.textContent}</option>`));

    editClassId.innerHTML = classOptions.join('');
  }

  async function fetchJson(url, options = {}) {
    const res = await fetch(url, options);
    const raw = await res.text();

    let data;
    try {
      data = raw ? JSON.parse(raw) : {};
    } catch (error) {
      throw new Error(`Invalid JSON response from server (HTTP ${res.status}).`);
    }

    if (!res.ok) {
      throw new Error(data.message || `Request failed with status ${res.status}.`);
    }

    return data;
  }

  async function openEditModal(studentId) {
    const data = await fetchJson(`${studentsApi}?id=${encodeURIComponent(studentId)}`);

    if (!data.success) {
      throw new Error(data.message || 'Failed to load student details');
    }

    const student = data.data || {};
    const gender = String(student.gender || '').toLowerCase();

    editStudentId.value = student.id || '';
    editAdmissionNo.value = student.admission_no || '';
    editRollNo.value = student.roll_no || '';
    editFirstName.value = student.first_name || '';
    editLastName.value = student.last_name || '';
    editDob.value = student.date_of_birth || '';
    editGender.value = ['male', 'female', 'other'].includes(gender) ? gender : '';
    editBloodGroup.value = student.blood_group || '';
    editStudentPhone.value = student.phone || '';
    editStudentAddress.value = student.address || '';
    editGuardianName.value = student.guardian_name || '';
    editGuardianPhone.value = student.guardian_phone || '';
    editGuardianEmail.value = student.guardian_email || '';
    editGuardianOccupation.value = student.guardian_occupation || '';

    renderEditClassOptions(student.class_id || '');
    renderSectionOptions(editSectionId, student.class_id || '', student.section_id || '');

    if (editModal) {
      editModal.show();
    }
  }

  function setDetail(target, value) {
    if (!target) {
      return;
    }

    const text = value === null || value === undefined || String(value).trim() === ''
      ? '-'
      : String(value);

    target.textContent = text;
  }

  async function openViewModal(studentId) {
    const data = await fetchJson(`${studentsApi}?id=${encodeURIComponent(studentId)}`);

    if (!data.success) {
      throw new Error(data.message || 'Failed to load student details');
    }

    const student = data.data || {};

    setDetail(viewAdmissionNo, student.admission_no);
    setDetail(viewRollNo, student.roll_no);
    setDetail(viewStudentName, [student.first_name ?? '', student.last_name ?? ''].join(' ').trim());
    setDetail(viewStudentGender, student.gender);
    setDetail(viewStudentDob, student.date_of_birth);
    setDetail(viewStudentBloodGroup, student.blood_group);
    setDetail(viewStudentPhone, student.phone);
    setDetail(viewStudentAddress, student.address);
    setDetail(viewStudentClass, student.class_name);
    setDetail(viewStudentSection, student.section_name);
    setDetail(viewGuardianName, student.guardian_name);
    setDetail(viewGuardianPhone, student.guardian_phone);
    setDetail(viewGuardianEmail, student.guardian_email);
    setDetail(viewGuardianOccupation, student.guardian_occupation);

    if (viewModal) {
      viewModal.show();
    }
  }

  async function updateStudent() {
    const payload = {
      id: Number(editStudentId.value),
      admission_no: editAdmissionNo.value.trim(),
      roll_no: editRollNo.value.trim(),
      first_name: editFirstName.value.trim(),
      last_name: editLastName.value.trim(),
      date_of_birth: editDob.value,
      gender: editGender.value,
      blood_group: editBloodGroup.value.trim(),
      phone: editStudentPhone.value.trim(),
      address: editStudentAddress.value.trim(),
      class_id: Number(editClassId.value),
      section_id: Number(editSectionId.value),
      guardian_name: editGuardianName.value.trim(),
      guardian_phone: editGuardianPhone.value.trim(),
      guardian_email: editGuardianEmail.value.trim(),
      guardian_occupation: editGuardianOccupation.value.trim(),
    };

    if (!payload.id || !payload.admission_no || !payload.first_name || !payload.class_id || !payload.section_id || !payload.guardian_name || !payload.guardian_phone) {
      throw new Error('Please fill all required fields in the edit form.');
    }

    const data = await fetchJson(studentsApi, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });

    if (!data.success) {
      throw new Error(data.message || 'Failed to update student');
    }
  }

  async function deleteStudent(studentId) {
    let confirmed = false;
    if (typeof Swal !== 'undefined') {
      const res = await Swal.fire({
        title: 'Are you sure?',
        text: 'You want to delete this student!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
      });
      confirmed = res.isConfirmed;
    } else {
      confirmed = confirm('Are you sure you want to delete this student?');
    }

    if (!confirmed) {
      return false;
    }

    const data = await fetchJson(studentsApi, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: Number(studentId) }),
    });

    if (!data.success) {
      throw new Error(data.message || 'Failed to delete student');
    }
    return true;
  }

  async function loadStudents(page = currentPage) {
    tableBody.innerHTML = '<tr><td colspan="8" class="text-muted">Loading students...</td></tr>';
    currentPage = page;

    const params = new URLSearchParams();
    if (searchInput.value.trim()) params.set('search', searchInput.value.trim());
    if (classFilter.value) params.set('class_id', classFilter.value);
    if (sectionFilter.value) params.set('section_id', sectionFilter.value);
    params.set('page', String(currentPage));
    params.set('per_page', String(perPage));
    params.set('limit', String(perPage));
    params.set('offset', String((currentPage - 1) * perPage));

    try {
      const data = await fetchJson(`${studentsApi}?${params.toString()}`);

      if (!data.success) {
        throw new Error(data.message || 'Failed to fetch students');
      }

      const payload = data.data;
      const isLegacyArray = Array.isArray(payload);
      const rows = isLegacyArray
        ? payload
        : Array.isArray(payload?.rows)
          ? payload.rows
          : Array.isArray(payload?.students)
            ? payload.students
            : [];
      const pagination = (!isLegacyArray && payload?.pagination && typeof payload.pagination === 'object')
        ? payload.pagination
        : {
          page: currentPage,
          per_page: perPage,
          total_rows: rows.length,
          total_pages: Number(payload?.total_pages || 1),
        };

      currentPage = Number(pagination.page || 1);
      perPage = Number(pagination.per_page || perPage || 20);
      totalRows = Number(pagination.total_rows || 0);
      totalPages = Math.max(1, Number(pagination.total_pages || 1));

      if (pageSizeSelect && Number(pageSizeSelect.value) !== perPage) {
        pageSizeSelect.value = String(perPage);
      }

      renderRows(rows, {
        page: currentPage,
        perPage,
        totalRows,
        totalPages,
        search: searchInput.value.trim(),
        classId: classFilter.value,
        sectionId: sectionFilter.value,
      });
      renderPagination();
    } catch (error) {
      console.error('Failed to load students list.', {
        error,
        request: {
          page: currentPage,
          perPage,
          search: searchInput.value.trim(),
          classId: classFilter.value,
          sectionId: sectionFilter.value,
          query: params.toString(),
        },
      });
      tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">${error.message}</td></tr>`;
      if (paginationSummary) {
        paginationSummary.textContent = 'Failed to load students.';
      }
      if (paginationContainer) {
        paginationContainer.innerHTML = '';
      }
      throw error;
    }
  }

  let searchTimer = null;

  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      loadStudents(1).catch((error) => {
        showAlert(error.message, 'danger');
      });
    }, 350);
  });

  classFilter.addEventListener('change', () => {
    renderSectionFilter();
    sectionFilter.value = '';
    loadStudents(1).catch((error) => showAlert(error.message, 'danger'));
  });

  editClassId.addEventListener('change', () => {
    renderSectionOptions(editSectionId, editClassId.value, '');
  });

  sectionFilter.addEventListener('change', () => {
    loadStudents(1).catch((error) => showAlert(error.message, 'danger'));
  });

  resetBtn.addEventListener('click', () => {
    searchInput.value = '';
    classFilter.value = '';
    renderSectionFilter();
    sectionFilter.value = '';
    loadStudents(1).catch((error) => showAlert(error.message, 'danger'));
  });

  if (pageSizeSelect) {
    pageSizeSelect.addEventListener('change', () => {
      perPage = Number(pageSizeSelect.value) || 20;
      loadStudents(1).catch((error) => showAlert(error.message, 'danger'));
    });
  }

  if (paginationContainer) {
    paginationContainer.addEventListener('click', (event) => {
      const button = event.target.closest('button[data-page]');
      if (!button || button.closest('.page-item.disabled, .page-item.active')) {
        return;
      }

      const page = Number(button.getAttribute('data-page'));
      if (!page || page < 1 || page > totalPages || page === currentPage) {
        return;
      }

      loadStudents(page).catch((error) => showAlert(error.message, 'danger'));
    });
  }

  tableBody.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button) {
      return;
    }

    const action = button.getAttribute('data-action');
    const studentId = Number(button.getAttribute('data-id'));

    if (!studentId) {
      showAlert('Invalid student id.', 'warning');
      return;
    }

    if (action === 'view') {
      openViewModal(studentId).catch((error) => showAlert(error.message, 'danger'));
      return;
    }

    if (action === 'edit') {
      openEditModal(studentId).catch((error) => showAlert(error.message, 'danger'));
      return;
    }

    if (action === 'delete') {
      deleteStudent(studentId)
        .then((proceeded) => {
          if (proceeded) {
            showAlert('Student deleted successfully.', 'success');
            return loadStudents(currentPage);
          }
        })
        .catch((error) => showAlert(error.message, 'danger'));
    }
  });

  editForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submitBtn = event.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true, 'Saving...');

    try {
      await updateStudent();
      if (editModal) {
        editModal.hide();
      }
      showAlert('Student updated successfully.', 'success');
      await loadStudents(currentPage);
    } catch (error) {
      showAlert(error.message, 'danger');
    } finally {
      setButtonLoading(submitBtn, false);
    }
  });

  (async () => {
    try {
      await Promise.all([loadClasses(), loadSections()]);
      await loadStudents();
    } catch (error) {
      showAlert(error.message, 'danger');
      tableBody.innerHTML = `<tr><td colspan="8" class="text-danger">${error.message}</td></tr>`;
    }
  })();
})();
