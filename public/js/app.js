const API_URL = '../api/tasks.php';

const taskForm = document.getElementById('taskForm');
const formHeading = document.getElementById('formHeading');
const submitBtn = document.getElementById('submitBtn');
const cancelEditBtn = document.getElementById('cancelEditBtn');
const taskListEl = document.getElementById('taskList');
const alertBox = document.getElementById('alertBox');
const apiStatus = document.getElementById('apiStatus');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');

let allTasks = [];

function showAlert(message, type = 'success') {
  alertBox.textContent = message;
  alertBox.className = `alert alert-${type}`;
  setTimeout(() => {
    alertBox.classList.add('hidden');
  }, 3500);
}

function setApiHealth(isOnline, label) {
  apiStatus.className = `api-status ${isOnline ? 'online' : 'offline'}`;
  apiStatus.querySelector('.status-text').textContent = label;
}

function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function updateStats(tasks) {
  document.getElementById('statTotal').textContent = tasks.length;
  document.getElementById('statPending').textContent = tasks.filter(t => t.status === 'Pending').length;
  document.getElementById('statProgress').textContent = tasks.filter(t => t.status === 'In Progress').length;
  document.getElementById('statCompleted').textContent = tasks.filter(t => t.status === 'Completed').length;
}

function renderTasks(tasks) {
  if (!tasks.length) {
    taskListEl.innerHTML = '<p class="empty-state">No tasks match the current filter.</p>';
    return;
  }

  taskListEl.innerHTML = tasks.map(task => {
    const priorityClass = `badge-${task.priority.toLowerCase()}`;
    const statusClass = `badge-${task.status.toLowerCase().replace(/\s+/g, '-')}`;

    return `
      <article class="task-card" data-id="${task.id}">
        <div>
          <h3 class="task-title">${escapeHtml(task.title)}</h3>
          ${task.description ? `<p class="task-desc">${escapeHtml(task.description)}</p>` : ''}
          <div class="badges">
            <span class="badge">${escapeHtml(task.category)}</span>
            <span class="badge ${priorityClass}">${escapeHtml(task.priority)} Priority</span>
            <span class="badge ${statusClass}">${escapeHtml(task.status)}</span>
          </div>
        </div>
        <div class="task-actions">
          <button type="button" class="btn btn-secondary btn-sm" onclick="startEdit(${task.id})">Edit</button>
          <button type="button" class="btn btn-danger btn-sm" onclick="deleteTask(${task.id})">Delete</button>
        </div>
      </article>
    `;
  }).join('');
}

async function fetchTasks() {
  const params = new URLSearchParams();
  if (statusFilter.value) params.set('status', statusFilter.value);
  if (searchInput.value.trim()) params.set('q', searchInput.value.trim());

  const queryString = params.toString() ? `?${params.toString()}` : '';

  try {
    const response = await fetch(`${API_URL}${queryString}`);
    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.error || 'Failed to load tasks');
    }

    setApiHealth(true, 'REST API Connected');
    allTasks = result.data;
    renderTasks(allTasks);

    if (!queryString) {
      updateStats(allTasks);
    } else {
      const fullRes = await fetch(API_URL);
      const fullData = await fullRes.json();
      if (fullData.success) updateStats(fullData.data);
    }
  } catch (err) {
    setApiHealth(false, 'API Offline');
    showAlert(err.message, 'error');
  }
}

function resetForm() {
  taskForm.reset();
  document.getElementById('taskId').value = '';
  formHeading.textContent = 'Create New Task';
  submitBtn.textContent = 'Save Task';
  cancelEditBtn.classList.add('hidden');
}

window.startEdit = function(id) {
  const task = allTasks.find(t => Number(t.id) === Number(id));
  if (!task) return;

  document.getElementById('taskId').value = task.id;
  document.getElementById('title').value = task.title;
  document.getElementById('description').value = task.description || '';
  document.getElementById('category').value = task.category;
  document.getElementById('priority').value = task.priority;
  document.getElementById('status').value = task.status;

  formHeading.textContent = `Edit Task #${task.id}`;
  submitBtn.textContent = 'Update Task';
  cancelEditBtn.classList.remove('hidden');
  document.getElementById('title').focus();
};

window.deleteTask = async function(id) {
  if (!confirm('Delete this task permanently?')) return;

  try {
    const response = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`, {
      method: 'DELETE'
    });
    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.error || 'Delete failed');
    }

    showAlert('Task deleted.');
    await fetchTasks();
  } catch (err) {
    showAlert(err.message, 'error');
  }
};

taskForm.addEventListener('submit', async (e) => {
  e.preventDefault();

  const id = document.getElementById('taskId').value;
  const payload = {
    title: document.getElementById('title').value.trim(),
    description: document.getElementById('description').value.trim(),
    category: document.getElementById('category').value,
    priority: document.getElementById('priority').value,
    status: document.getElementById('status').value
  };

  if (!payload.title) {
    showAlert('Please enter a task title.', 'error');
    return;
  }

  const isEdit = Boolean(id);
  const endpoint = isEdit ? `${API_URL}?id=${encodeURIComponent(id)}` : API_URL;
  const method = isEdit ? 'PUT' : 'POST';

  try {
    const response = await fetch(endpoint, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.error || 'Save failed');
    }

    showAlert(isEdit ? 'Task updated.' : 'Task created.');
    resetForm();
    await fetchTasks();
  } catch (err) {
    showAlert(err.message, 'error');
  }
});

cancelEditBtn.addEventListener('click', resetForm);
statusFilter.addEventListener('change', fetchTasks);

let searchTimer;
searchInput.addEventListener('input', () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(fetchTasks, 250);
});

document.addEventListener('DOMContentLoaded', fetchTasks);
