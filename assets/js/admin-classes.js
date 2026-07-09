(() => {
  const apiUrl = '../api/classes.php';

  const alertBox = document.getElementById('classAlert');
  const form = document.getElementById('classForm');
  const formTitle = document.getElementById('classFormTitle');
  const submitBtn = document.getElementById('classSubmitBtn');
  const cancelEditBtn = document.getElementById('classCancelEdit');
  const tableBody = document.getElementById('classesTableBody');

  const classId = document.getElementById('classId');
  const className = document.getElementById('className');
  const numericLevel = document.getElementById('numericLevel');
  const classDescription = document.getElementById('classDescription');

  const state = {
    classes: [],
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
    classId.value = '';
    formTitle.textContent = 'Add New Class';
    submitBtn.textContent = 'Save Class';
    cancelEditBtn.classList.add('d-none');
  }

  function startEdit(item) {
    state.editingId = item.id;
    classId.value = item.id;
    className.value = item.name ?? '';
    numericLevel.value = item.numeric_level ?? '';
    classDescription.value = item.description ?? '';
    formTitle.textContent = 'Edit Class';
    submitBtn.textContent = 'Update Class';
    cancelEditBtn.classList.remove('d-none');
  }

  function renderRows() {
    if (!state.classes.length) {
      tableBody.innerHTML = '<tr><td colspan="5" class="text-muted">No classes found.</td></tr>';
      return;
    }

    tableBody.innerHTML = state.classes.map((item, index) => `
      <tr>
        <td>${index + 1}</td>
        <td>${item.name ?? ''}</td>
        <td>${item.numeric_level ?? '-'}</td>
        <td>${item.description ?? '-'}</td>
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
    try {
      const res = await fetch(apiUrl);
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Failed to load classes');
      state.classes = Array.isArray(data.data) ? data.data : [];
      renderRows();
    } catch (error) {
      tableBody.innerHTML = `<tr><td colspan="5" class="text-danger">${error.message}</td></tr>`;
    }
  }

  async function deleteClass(id) {
    if (!confirm('Delete this class?')) return;

    try {
      const res = await fetch(apiUrl, {
        method: 'DELETE',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Delete failed');

      showAlert('Class deleted successfully.');
      await fetchClasses();
      resetForm();
    } catch (error) {
      showAlert(error.message, 'danger');
    }
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const payload = {
      id: classId.value ? Number(classId.value) : undefined,
      name: className.value.trim(),
      numeric_level: numericLevel.value.trim() === '' ? null : Number(numericLevel.value),
      description: classDescription.value.trim(),
    };

    if (!payload.name) {
      showAlert('Class name is required.', 'warning');
      return;
    }

    try {
      const isEditing = Boolean(state.editingId);
      const res = await fetch(apiUrl, {
        method: isEditing ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });

      const data = await res.json();
      if (!data.success) throw new Error(data.message || 'Save failed');

      showAlert(isEditing ? 'Class updated successfully.' : 'Class added successfully.');
      resetForm();
      await fetchClasses();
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
    const row = state.classes.find((item) => Number(item.id) === id);

    if (!row) return;

    if (action === 'edit') {
      startEdit(row);
      return;
    }

    if (action === 'delete') {
      deleteClass(id);
    }
  });

  fetchClasses();
})();
