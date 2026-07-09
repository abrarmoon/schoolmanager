(() => {
  const classesApi = '../api/classes.php';
  const sectionsApi = '../api/sections.php';

  const alertBox = document.getElementById('sectionAlert');
  const form = document.getElementById('sectionForm');
  const formTitle = document.getElementById('sectionFormTitle');
  const submitBtn = document.getElementById('sectionSubmitBtn');
  const cancelEditBtn = document.getElementById('sectionCancelEdit');
  const tableBody = document.getElementById('sectionsTableBody');

  const sectionId = document.getElementById('sectionId');
  const sectionClass = document.getElementById('sectionClass');
  const sectionName = document.getElementById('sectionName');
  const sectionRoom = document.getElementById('sectionRoom');
  const sectionCapacity = document.getElementById('sectionCapacity');

  const state = {
    classes: [],
    sections: [],
    editingId: null,
  };

  function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
    setTimeout(() => alertBox.classList.add('d-none'), 2500);
  }

  function resetForm() {
    state.editingId = null;
    form.reset();
    sectionId.value = '';
    formTitle.textContent = 'Add New Section';
    submitBtn.textContent = 'Save Section';
    cancelEditBtn.classList.add('d-none');
  }

  function renderClassOptions() {
    const options = ['<option value="">Select class</option>']
      .concat(state.classes.map((item) => `<option value="${item.id}">${item.name}</option>`));
    sectionClass.innerHTML = options.join('');
  }

  function startEdit(item) {
    state.editingId = item.id;
    sectionId.value = item.id;
    sectionClass.value = String(item.class_id ?? '');
    sectionName.value = item.name ?? '';
    sectionRoom.value = item.room_no ?? '';
    sectionCapacity.value = item.capacity ?? '';
    formTitle.textContent = 'Edit Section';
    submitBtn.textContent = 'Update Section';
    cancelEditBtn.classList.remove('d-none');
  }

  function renderRows() {
    if (!state.sections.length) {
      tableBody.innerHTML = '<tr><td colspan="6" class="text-muted">No sections found.</td></tr>';
      return;
    }

    tableBody.innerHTML = state.sections.map((item, index) => `
      <tr>
        <td>${index + 1}</td>
        <td>${item.class_name ?? '-'}</td>
        <td>${item.name ?? ''}</td>
        <td>${item.room_no ?? '-'}</td>
        <td>${item.capacity ?? '-'}</td>
        <td>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary" data-action="edit" data-id="${item.id}">Edit</button>
            <button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${item.id}">Delete</button>
          </div>
        </td>
      </tr>
    `).join('');
  }

  async function fetchClasses() {
    const res = await fetch(classesApi);
    const data = await res.json();
    if (!data.success) {
      throw new Error(data.message || 'Failed to load classes');
    }
    state.classes = Array.isArray(data.data) ? data.data : [];
    renderClassOptions();
  }

  async function fetchSections() {
    try {
      const res = await fetch(sectionsApi);
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Failed to load sections');
      state.sections = Array.isArray(data.data) ? data.data : [];
      renderRows();
    } catch (error) {
      tableBody.innerHTML = `<tr><td colspan="6" class="text-danger">${error.message}</td></tr>`;
    }
  }

  async function deleteSection(id) {
    if (!confirm('Delete this section?')) return;

    try {
      const res = await fetch(sectionsApi, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Delete failed');

      showAlert('Section deleted successfully.');
      await fetchSections();
      resetForm();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const payload = {
      id: sectionId.value ? Number(sectionId.value) : undefined,
      class_id: Number(sectionClass.value),
      name: sectionName.value.trim(),
      room_no: sectionRoom.value.trim(),
      capacity: sectionCapacity.value.trim() === '' ? null : Number(sectionCapacity.value),
    };

    if (!payload.class_id || !payload.name) {
      showAlert('Class and section name are required.', 'warning');
      return;
    }

    try {
      const isEditing = Boolean(state.editingId);
      const res = await fetch(sectionsApi, {
        method: isEditing ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Save failed');

      showAlert(isEditing ? 'Section updated successfully.' : 'Section added successfully.');
      resetForm();
      await fetchSections();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  });

  cancelEditBtn.addEventListener('click', resetForm);

  tableBody.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-action]');
    if (!button) return;

    const id = Number(button.dataset.id);
    const action = button.dataset.action;
    const row = state.sections.find((item) => Number(item.id) === id);

    if (!row) return;

    if (action === 'edit') {
      startEdit(row);
      return;
    }

    if (action === 'delete') {
      deleteSection(id);
    }
  });

  (async () => {
    try {
      await fetchClasses();
      await fetchSections();
    } catch (error) {
      showAlert(error.message, 'danger');
      tableBody.innerHTML = `<tr><td colspan="6" class="text-danger">${error.message}</td></tr>`;
    }
  })();
})();
