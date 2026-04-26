<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Notifications Manager"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn primary" @click="openAddNotification">
            <Plus size="18" />
            <span>Create Notification</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <h2>Manage Notifications</h2>
          <p class="section-subtitle">
            Create and manage notifications for users on the home page
          </p>
        </div>

        <div v-if="notifications.length === 0" class="empty-state">
          <Bell size="48" class="empty-icon" />
          <h3>No Notifications Yet</h3>
          <p>Create a notification to inform users about important updates</p>
          <button class="btn btn-primary" @click="openAddNotification">
            <Plus size="18" />
            Create Your First Notification
          </button>
        </div>

        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Content</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="notification in notifications" :key="notification.id">
                <td class="cell-title">{{ notification.title }}</td>
                <td class="cell-content">
                  {{ truncateText(notification.content, 50) }}
                </td>
                <td>
                  <span :class="['priority-badge', notification.priority]">
                    {{ formatPriority(notification.priority) }}
                  </span>
                </td>
                <td>
                  <span :class="['status-badge', notification.status]">
                    {{ formatStatus(notification.status) }}
                  </span>
                </td>
                <td>{{ formatDate(notification.created_at) }}</td>
                <td>
                  <div class="action-icons">
                    <button
                      class="icon-btn"
                      @click="editNotification(notification)"
                      title="Edit"
                    >
                      <Edit2 size="16" />
                    </button>
                    <button
                      class="icon-btn delete"
                      @click="deleteNotification(notification.id)"
                      title="Delete"
                    >
                      <Trash2 size="16" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Add/Edit Modal -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h2>
              {{ isEditing ? "Edit Notification" : "Create New Notification" }}
            </h2>
            <button class="close-btn" @click="closeModal">
              <X size="20" />
            </button>
          </div>

          <div class="modal-body">
            <form @submit.prevent="saveNotification">
              <div class="form-group">
                <label for="title">Title *</label>
                <input
                  id="title"
                  v-model="formData.title"
                  type="text"
                  placeholder="e.g., Fire Safety Alert"
                  required
                />
              </div>

              <div class="form-group">
                <label for="content">Content *</label>
                <textarea
                  id="content"
                  v-model="formData.content"
                  placeholder="Notification message for users"
                  rows="5"
                  required
                ></textarea>
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label for="priority">Priority Level</label>
                  <select id="priority" v-model="formData.priority">
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                  </select>
                </div>

                <div class="form-group">
                  <label for="status">Status</label>
                  <select id="status" v-model="formData.status">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                  </select>
                </div>
              </div>

              <div class="form-group">
                <label for="expiry">Expiry Date (Optional)</label>
                <input id="expiry" v-model="formData.expiry_date" type="date" />
                <p class="form-help">Leave blank to never expire</p>
              </div>

              <div class="form-actions">
                <button
                  type="button"
                  class="btn btn-secondary"
                  @click="closeModal"
                >
                  Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                  {{
                    isEditing ? "Update Notification" : "Create Notification"
                  }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { Plus, Edit2, Trash2, X, Bell } from "lucide-vue-next";

const theme = ref("light");
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const notifications = ref([]);

const formData = ref({
  title: "",
  content: "",
  priority: "medium",
  status: "active",
  expiry_date: "",
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatPriority = (priority) => {
  return priority.charAt(0).toUpperCase() + priority.slice(1);
};

const formatStatus = (status) => {
  return status.charAt(0).toUpperCase() + status.slice(1);
};

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString("en-US", {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
};

const truncateText = (text, length) => {
  return text.length > length ? text.substring(0, length) + "..." : text;
};

const openAddNotification = () => {
  isEditing.value = false;
  editingId.value = null;
  formData.value = {
    title: "",
    content: "",
    priority: "medium",
    status: "active",
    expiry_date: "",
  };
  showModal.value = true;
};

const editNotification = (notification) => {
  isEditing.value = true;
  editingId.value = notification.id;
  formData.value = {
    title: notification.title,
    content: notification.content,
    priority: notification.priority,
    status: notification.status,
    expiry_date: notification.expiry_date || "",
  };
  showModal.value = true;
};

const saveNotification = () => {
  if (isEditing.value) {
    const index = notifications.value.findIndex(
      (n) => n.id === editingId.value,
    );
    if (index !== -1) {
      notifications.value[index] = {
        ...notifications.value[index],
        ...formData.value,
        updated_at: new Date().toISOString(),
      };
    }
  } else {
    const newId = Math.max(0, ...notifications.value.map((n) => n.id || 0)) + 1;
    notifications.value.unshift({
      id: newId,
      ...formData.value,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString(),
    });
  }

  saveToLocalStorage();
  closeModal();
};

const deleteNotification = (id) => {
  if (confirm("Are you sure you want to delete this notification?")) {
    notifications.value = notifications.value.filter((n) => n.id !== id);
    saveToLocalStorage();
  }
};

const closeModal = () => {
  showModal.value = false;
  isEditing.value = false;
  editingId.value = null;
};

const saveToLocalStorage = () => {
  localStorage.setItem(
    "bfp-notifications",
    JSON.stringify(notifications.value),
  );
};

const loadFromLocalStorage = () => {
  const saved = localStorage.getItem("bfp-notifications");
  if (saved) {
    try {
      notifications.value = JSON.parse(saved);
    } catch (e) {
      console.error("Error loading notifications from localStorage:", e);
    }
  }
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);

  loadFromLocalStorage();
});
</script>

<style scoped>
.admin-page {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background-color: var(--bg-primary);
  overflow-y: auto;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.header-left h1 {
  margin: 0;
  font-size: 1.5rem;
  color: var(--text-primary);
}

.menu-btn {
  display: none;
  background: none;
  border: none;
  color: var(--text-primary);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 6px;
  transition: all 0.2s ease;
}

.menu-btn:hover {
  background-color: var(--bg-primary);
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.9rem;
  transition: all 0.2s ease;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
}

.action-btn.primary {
  background-color: var(--primary-color);
  color: white;
  border-color: var(--primary-color);
}

.action-btn:hover {
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.theme-toggle-btn {
  background: none;
  border: none;
  color: var(--text-primary);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 6px;
  transition: all 0.2s ease;
}

.theme-toggle-btn:hover {
  background-color: var(--bg-primary);
}

.page-content {
  flex: 1;
  padding: 2rem;
}

.section-header {
  margin-bottom: 2rem;
}

.section-header h2 {
  margin: 0 0 0.5rem 0;
  font-size: 1.75rem;
  color: var(--text-primary);
}

.section-subtitle {
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.95rem;
}

.empty-state {
  text-align: center;
  padding: 3rem;
  background-color: var(--bg-secondary);
  border-radius: 8px;
  border: 2px dashed var(--border-light);
}

.empty-icon {
  width: 48px;
  height: 48px;
  color: var(--text-tertiary);
  margin-bottom: 1rem;
}

.empty-state h3 {
  margin: 1rem 0 0.5rem 0;
  color: var(--text-primary);
}

.empty-state p {
  margin-bottom: 1.5rem;
  color: var(--text-secondary);
}

.empty-state .btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.table-wrapper {
  background-color: var(--bg-secondary);
  border-radius: 8px;
  border: 1px solid var(--border-light);
  overflow: hidden;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table thead {
  background-color: var(--bg-primary);
  border-bottom: 2px solid var(--border-light);
}

.data-table th {
  padding: 1rem;
  text-align: left;
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.data-table tbody tr {
  border-bottom: 1px solid var(--border-light);
  transition: background-color 0.2s ease;
}

.data-table tbody tr:hover {
  background-color: var(--bg-primary);
}

.data-table td {
  padding: 1rem;
  color: var(--text-primary);
}

.cell-title {
  font-weight: 600;
}

.cell-content {
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.priority-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.priority-badge.high {
  background-color: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.priority-badge.medium {
  background-color: rgba(245, 158, 11, 0.1);
  color: #f59e0b;
}

.priority-badge.low {
  background-color: rgba(34, 197, 94, 0.1);
  color: #22c55e;
}

.status-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.status-badge.active {
  background-color: rgba(34, 197, 94, 0.1);
  color: #22c55e;
}

.status-badge.inactive {
  background-color: rgba(107, 114, 128, 0.1);
  color: #6b7280;
}

.action-icons {
  display: flex;
  gap: 0.5rem;
}

.icon-btn {
  background: none;
  border: none;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.icon-btn:hover {
  background-color: var(--bg-primary);
  color: var(--primary-color);
}

.icon-btn.delete:hover {
  color: #ff4444;
}

/* Modal Styles */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}

.modal {
  background-color: var(--bg-secondary);
  border-radius: 8px;
  box-shadow: var(--shadow-lg);
  width: 100%;
  max-width: 550px;
  max-height: 90vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid var(--border-light);
}

.modal-header h2 {
  margin: 0;
  font-size: 1.25rem;
  color: var(--text-primary);
}

.close-btn {
  background: none;
  border: none;
  color: var(--text-secondary);
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  background-color: var(--bg-primary);
  color: var(--text-primary);
}

.modal-body {
  padding: 1.5rem;
}

.form-group {
  margin-bottom: 1.5rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: var(--text-primary);
  font-size: 0.95rem;
}

.form-group input[type="text"],
.form-group input[type="date"],
.form-group select,
.form-group textarea {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-primary);
  color: var(--text-primary);
  font-family: inherit;
  font-size: 0.95rem;
  transition: border-color 0.2s ease;
  box-sizing: border-box;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 2px rgba(52, 168, 219, 0.1);
}

.form-row {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1rem;
}

.form-help {
  margin: 0.5rem 0 0 0;
  color: var(--text-tertiary);
  font-size: 0.85rem;
  font-style: italic;
}

.form-actions {
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
  margin-top: 2rem;
  padding-top: 1rem;
  border-top: 1px solid var(--border-light);
}

.btn {
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 6px;
  font-weight: 600;
  cursor: pointer;
  font-size: 0.95rem;
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.btn.btn-primary {
  background-color: var(--primary-color);
  color: white;
}

.btn.btn-primary:hover {
  background-color: var(--primary-dark);
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.btn.btn-secondary {
  background-color: var(--bg-primary);
  color: var(--text-primary);
  border: 1px solid var(--border-light);
}

.btn.btn-secondary:hover {
  background-color: var(--bg-primary);
  border-color: var(--primary-color);
  color: var(--primary-color);
}

@media (max-width: 768px) {
  .menu-btn {
    display: flex;
  }

  .page-header-bar {
    padding: 1rem;
  }

  .header-left h1 {
    font-size: 1.2rem;
  }

  .action-btn span {
    display: none;
  }

  .page-content {
    padding: 1rem;
  }

  .modal {
    max-width: 95vw;
  }

  .form-row {
    grid-template-columns: 1fr;
  }

  .data-table {
    font-size: 0.85rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.75rem 0.5rem;
  }

  .action-icons {
    gap: 0.25rem;
  }

  .icon-btn {
    padding: 0.25rem;
  }
}
</style>
