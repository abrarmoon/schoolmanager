(() => {
  const fetchTeacherApi = 'get_teacher_details.php';
  const addTeacherApi = 'add_teacher.php';
  const updateTeacherApi = 'update_teacher.php';
  const deleteTeacherApi = 'delete_teacher.php';

  const alertBox = document.getElementById('teachersAlert');
  const tableBody = document.querySelector('table tbody');

  const addForm = document.getElementById('teacherAddForm');
  const addTeacherName = document.getElementById('addTeacherName');
  const addTeacherEmail = document.getElementById('addTeacherEmail');
  const addTeacherPhone = document.getElementById('addTeacherPhone');
  const addTeacherAddress = document.getElementById('addTeacherAddress');
  const addTeacherDesignation = document.getElementById('addTeacherDesignation');
  const addTeacherDepartment = document.getElementById('addTeacherDepartment');
  const addTeacherSpecialization = document.getElementById('addTeacherSpecialization');
  const addTeacherQualification = document.getElementById('addTeacherQualification');
  const addTeacherExperience = document.getElementById('addTeacherExperience');
  const addTeacherJoiningDate = document.getElementById('addTeacherJoiningDate');

  const editForm = document.getElementById('teacherEditForm');
  const editTeacherId = document.getElementById('editTeacherId');
  const editTeacherName = document.getElementById('editTeacherName');
  const editTeacherEmail = document.getElementById('editTeacherEmail');
  const editTeacherPhone = document.getElementById('editTeacherPhone');
  const editTeacherAddress = document.getElementById('editTeacherAddress');
  const editTeacherDesignation = document.getElementById('editTeacherDesignation');
  const editTeacherDepartment = document.getElementById('editTeacherDepartment');
  const editTeacherSpecialization = document.getElementById('editTeacherSpecialization');
  const editTeacherQualification = document.getElementById('editTeacherQualification');
  const editTeacherExperience = document.getElementById('editTeacherExperience');
  const editTeacherJoiningDate = document.getElementById('editTeacherJoiningDate');

  const viewTeacherName = document.getElementById('viewTeacherName');
  const viewTeacherEmail = document.getElementById('viewTeacherEmail');
  const viewTeacherPhone = document.getElementById('viewTeacherPhone');
  const viewTeacherAddress = document.getElementById('viewTeacherAddress');
  const viewTeacherQualification = document.getElementById('viewTeacherQualification');
  const viewTeacherSpecialization = document.getElementById('viewTeacherSpecialization');
  const viewTeacherExperience = document.getElementById('viewTeacherExperience');
  const viewTeacherJoiningDate = document.getElementById('viewTeacherJoiningDate');

  const editModalElement = document.getElementById('teacherEditModal');
  const editModal = (editModalElement && window.bootstrap && window.bootstrap.Modal)
    ? new window.bootstrap.Modal(editModalElement)
    : null;

  const addModalElement = document.getElementById('teacherAddModal');
  const addModal = (addModalElement && window.bootstrap && window.bootstrap.Modal)
    ? new window.bootstrap.Modal(addModalElement)
    : null;

  const viewModalElement = document.getElementById('viewTeacherModal');
  const viewModal = (viewModalElement && window.bootstrap && window.bootstrap.Modal)
    ? new window.bootstrap.Modal(viewModalElement)
    : null;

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

  async function openEditModal(teacherId) {
    const data = await fetchJson(`${fetchTeacherApi}?id=${encodeURIComponent(teacherId)}`);

    if (!data.success) {
      throw new Error(data.message || 'Failed to fetch teacher details.');
    }

    const teacher = data.data || {};

    editTeacherId.value = teacher.id || '';
    editTeacherName.value = teacher.name || '';
    editTeacherEmail.value = teacher.email || '';
    editTeacherPhone.value = teacher.phone || '';
    editTeacherAddress.value = teacher.address || '';
    editTeacherDesignation.value = teacher.designation || '';
    editTeacherDepartment.value = teacher.department || '';
    editTeacherSpecialization.value = teacher.specialization || '';
    editTeacherQualification.value = teacher.qualification || '';
    editTeacherExperience.value = teacher.experience_years || '';
    editTeacherJoiningDate.value = teacher.joining_date || '';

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

  async function openViewModal(teacherId) {
    const data = await fetchJson(`${fetchTeacherApi}?id=${encodeURIComponent(teacherId)}`);

    if (!data.success) {
      throw new Error(data.message || 'Failed to fetch teacher details.');
    }

    const teacher = data.data || {};

    setDetail(viewTeacherName, teacher.name);
    setDetail(viewTeacherEmail, teacher.email);
    setDetail(viewTeacherPhone, teacher.phone);
    setDetail(viewTeacherAddress, teacher.address);
    setDetail(viewTeacherQualification, teacher.qualification);
    setDetail(viewTeacherSpecialization, teacher.specialization);
    setDetail(viewTeacherExperience, teacher.experience_years ? `${teacher.experience_years} years` : '-');
    setDetail(viewTeacherJoiningDate, teacher.joining_date);

    if (viewModal) {
      viewModal.show();
    }
  }

  async function updateTeacher() {
    const payload = {
      id: Number(editTeacherId.value),
      name: editTeacherName.value.trim(),
      email: editTeacherEmail.value.trim(),
      phone: editTeacherPhone.value.trim(),
      address: editTeacherAddress.value.trim(),
      designation: editTeacherDesignation.value.trim(),
      department: editTeacherDepartment.value.trim(),
      specialization: editTeacherSpecialization.value.trim(),
      qualification: editTeacherQualification.value.trim(),
      experience_years: editTeacherExperience.value.trim() ? Number(editTeacherExperience.value.trim()) : null,
      joining_date: editTeacherJoiningDate.value.trim(),
    };

    if (!payload.id || !payload.name || !payload.email) {
      throw new Error('Please fill Name and Email.');
    }

    const data = await fetchJson(updateTeacherApi, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });

    if (!data.success) {
      throw new Error(data.message || 'Failed to update teacher.');
    }
  }

  async function addTeacher() {
    const payload = {
      name: addTeacherName.value.trim(),
      email: addTeacherEmail.value.trim(),
      phone: addTeacherPhone.value.trim(),
      address: addTeacherAddress.value.trim(),
      designation: addTeacherDesignation.value.trim(),
      department: addTeacherDepartment.value.trim(),
      specialization: addTeacherSpecialization.value.trim(),
      qualification: addTeacherQualification.value.trim(),
      experience_years: addTeacherExperience.value.trim() ? Number(addTeacherExperience.value.trim()) : null,
      joining_date: addTeacherJoiningDate.value.trim(),
    };

    if (!payload.name || !payload.email) {
      throw new Error('Please fill Name and Email.');
    }

    const data = await fetchJson(addTeacherApi, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });

    if (!data.success) {
      throw new Error(data.message || 'Failed to add teacher.');
    }
  }

  async function deleteTeacher(teacherId) {
    let confirmed = false;
    if (typeof Swal !== 'undefined') {
      const res = await Swal.fire({
        title: 'Are you sure?',
        text: 'You want to delete this teacher!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
      });
      confirmed = res.isConfirmed;
    } else {
      confirmed = confirm('Are you sure you want to delete this teacher?');
    }

    if (!confirmed) return false;

    const data = await fetchJson(deleteTeacherApi, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: Number(teacherId) }),
    });

    if (!data.success) {
      throw new Error(data.message || 'Failed to delete teacher.');
    }
    return true;
  }

  tableBody?.addEventListener('click', (event) => {
    const viewButton = event.target.closest('.view-teacher-btn');
    if (viewButton) {
      const teacherId = Number(viewButton.getAttribute('data-id'));

      if (!teacherId) {
        showAlert('Invalid teacher id.', 'warning');
        return;
      }

      openViewModal(teacherId).catch((error) => showAlert(error.message, 'danger'));
      return;
    }

    const button = event.target.closest('button[data-action]');
    if (!button) {
      return;
    }

    const action = button.getAttribute('data-action');
    const teacherId = Number(button.getAttribute('data-id'));

    if (!teacherId) {
      showAlert('Invalid teacher id.', 'warning');
      return;
    }

    if (action === 'edit') {
      openEditModal(teacherId).catch((error) => showAlert(error.message, 'danger'));
      return;
    }

    if (action === 'delete') {
      deleteTeacher(teacherId)
        .then((proceeded) => {
          if (proceeded) {
            showAlert('Teacher deleted successfully.', 'success');
            setTimeout(() => window.location.reload(), 1000);
          }
        })
        .catch((error) => showAlert(error.message, 'danger'));
    }
  });

  addForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submitBtn = event.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true, 'Saving...');

    try {
      await addTeacher();
      if (addModal) addModal.hide();
      showAlert('Staff added successfully.', 'success');
      setTimeout(() => window.location.reload(), 1000);
    } catch (error) {
      showAlert(error.message, 'danger');
    } finally {
      setButtonLoading(submitBtn, false);
    }
  });

  editForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submitBtn = event.target.querySelector('button[type="submit"]');
    setButtonLoading(submitBtn, true, 'Saving...');

    try {
      await updateTeacher();
      if (editModal) editModal.hide();
      showAlert('Teacher updated successfully.', 'success');
      setTimeout(() => window.location.reload(), 1000);
    } catch (error) {
      showAlert(error.message, 'danger');
    } finally {
      setButtonLoading(submitBtn, false);
    }
  });
})();
