<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Personnel Management"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn primary" @click="openAddPersonnel">
            <UserPlus size="18" />
            <span>Add Personnel</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <h2>BFP Personnel</h2>
          <p class="section-subtitle">
            Manage and customize BFP personnel displayed on the home page
          </p>
        </div>

        <div v-if="personnel.length === 0" class="empty-state">
          <Users size="48" class="empty-icon" />
          <h3>No Personnel Added</h3>
          <p>Start by adding BFP personnel to display on the home page</p>
          <button class="btn btn-primary" @click="openAddPersonnel">
            <UserPlus size="18" />
            Add First Personnel
          </button>
        </div>

        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Title</th>
                <th>Role</th>
                <th>Position</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="person in personnel"
                :key="person.id"
                :class="{ 'is-chief': person.isChief }"
              >
                <td>{{ person.name }}</td>
                <td>{{ person.title }}</td>
                <td>
                  <span
                    :class="[
                      'role-badge',
                      person.isChief ? 'chief' : 'officer',
                    ]"
                  >
                    {{ person.isChief ? "Chief" : "Officer" }}
                  </span>
                </td>
                <td>{{ person.position }}</td>
                <td>
                  <span :class="['status-badge', person.status]">
                    {{ formatStatus(person.status) }}
                  </span>
                </td>
                <td>
                  <div class="action-icons">
                    <button
                      class="icon-btn"
                      @click="editPersonnel(person)"
                      title="Edit"
                    >
                      <Edit2 size="16" />
                    </button>
                    <button
                      class="icon-btn delete"
                      @click="deletePersonnel(person.id)"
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

      <!-- Add/Edit Personnel Modal -->
      <div v-if="showModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
          <div class="modal-header">
            <h2>{{ isEditing ? "Edit Personnel" : "Add New Personnel" }}</h2>
            <button class="close-btn" @click="closeModal">
              <X size="20" />
            </button>
          </div>

          <div class="modal-body">
            <form @submit.prevent="savePersonnel">
              <div class="form-group">
                <label for="name">Full Name *</label>
                <input
                  id="name"
                  v-model="formData.name"
                  type="text"
                  placeholder="e.g., Chief Fire Marshal"
                  required
                />
              </div>

              <div class="form-group">
                <label for="title">Title *</label>
                <input
                  id="title"
                  v-model="formData.title"
                  type="text"
                  placeholder="e.g., Director of Bureau of Fire Protection"
                  required
                />
              </div>

              <div class="form-group">
                <label for="position">Position/Role *</label>
                <input
                  id="position"
                  v-model="formData.position"
                  type="text"
                  placeholder="e.g., Operations Commander"
                  required
                />
              </div>

              <div class="form-group">
                <label for="description">Description</label>
                <textarea
                  id="description"
                  v-model="formData.description"
                  placeholder="Brief description of responsibilities"
                  rows="4"
                ></textarea>
              </div>

              <div class="form-group checkbox">
                <input
                  id="isChief"
                  v-model="formData.isChief"
                  type="checkbox"
                />
                <label for="isChief"
                  >This is the Head/Chief of BFP (will be displayed centered at
                  top)</label
                >
              </div>

              <div class="form-group">
                <label for="status">Status</label>
                <select id="status" v-model="formData.status">
                  <option value="active">Active</option>
                  <option value="inactive">Inactive</option>
                </select>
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
                  {{ isEditing ? "Update Personnel" : "Add Personnel" }}
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <ConfirmationModal
      v-model="confirm.open"
      :title="confirm.title"
      :description="confirm.description"
      :variant="confirm.variant"
      :confirm-text="confirm.confirmText"
      :loading="confirm.loading"
      :close-on-confirm="false"
      @confirm="handleDeleteConfirmed"
    />

    <NotificationModal
      v-model="notification.open"
      :variant="notification.variant"
      :title="notification.title"
      :message="notification.message"
    />
  </AdminLayout>
</template>

<script setup>
import { reactive, ref, onMounted } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { UserPlus, Edit2, Trash2, X, Users } from "lucide-vue-next";

const theme = ref("light");
const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const confirm = reactive({
  open: false,
  title: "",
  description: "",
  variant: "danger",
  confirmText: "Delete personnel",
  loading: false,
});

const notification = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const confirmTargetId = ref(null);

const personnel = ref([
  {
    id: 1,
    name: "Chief Fire Marshal",
    title: "Director of Bureau of Fire Protection",
    position: "Chief Fire Marshal",
    description:
      "Leading the BFP with dedication and expertise in fire prevention and response.",
    isChief: true,
    status: "active",
  },
  {
    id: 2,
    name: "Deputy Chief",
    title: "Deputy Chief",
    position: "Operations Commander",
    description: "",
    isChief: false,
    status: "active",
  },
  {
    id: 3,
    name: "Deputy Chief",
    title: "Deputy Chief",
    position: "Training Director",
    description: "",
    isChief: false,
    status: "active",
  },
  {
    id: 4,
    name: "Fire Chief",
    title: "Fire Chief",
    position: "District Commander",
    description: "",
    isChief: false,
    status: "active",
  },
  {
    id: 5,
    name: "Fire Chief",
    title: "Fire Chief",
    position: "Districts Operations",
    description: "",
    isChief: false,
    status: "active",
  },
]);

const formData = ref({
  name: "",
  title: "",
  position: "",
  description: "",
  isChief: false,
  status: "active",
});

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatStatus = (status) => {
  return status.charAt(0).toUpperCase() + status.slice(1);
};

const openAddPersonnel = () => {
  isEditing.value = false;
  editingId.value = null;
  formData.value = {
    name: "",
    title: "",
    position: "",
    description: "",
    isChief: false,
    status: "active",
  };
  showModal.value = true;
};

const editPersonnel = (person) => {
  isEditing.value = true;
  editingId.value = person.id;
  formData.value = {
    name: person.name,
    title: person.title,
    position: person.position,
    description: person.description,
    isChief: person.isChief,
    status: person.status,
  };
  showModal.value = true;
};

const savePersonnel = () => {
  if (isEditing.value) {
    const index = personnel.value.findIndex((p) => p.id === editingId.value);
    if (index !== -1) {
      personnel.value[index] = {
        ...personnel.value[index],
        ...formData.value,
      };
    }
  } else {
    const newId = Math.max(0, ...personnel.value.map((p) => p.id)) + 1;
    personnel.value.push({
      id: newId,
      ...formData.value,
    });
  }

  // Save to localStorage
  saveToLocalStorage();
  closeModal();
};

const deletePersonnel = (id) => {
  confirm.open = true;
  confirm.title = "Delete personnel entry";
  confirm.description =
    "This action cannot be undone. Deleted personnel will no longer appear in the public personnel list.";
  confirm.variant = "danger";
  confirm.confirmText = "Delete personnel";
  confirm.loading = false;
  confirmTargetId.value = id;
};

const handleDeleteConfirmed = ({ close }) => {
  if (!confirmTargetId.value) return;

  confirm.loading = true;

  try {
    personnel.value = personnel.value.filter(
      (p) => p.id !== confirmTargetId.value,
    );
    saveToLocalStorage();
    close();
    notification.variant = "success";
    notification.title = "Personnel deleted";
    notification.message = "The personnel entry was removed successfully.";
    notification.open = true;
  } catch (error) {
    notification.variant = "error";
    notification.title = "Unable to delete";
    notification.message =
      "The personnel entry could not be deleted. Please try again.";
  } finally {
    confirm.loading = false;
    confirmTargetId.value = null;
  }
};

const closeModal = () => {
  showModal.value = false;
  isEditing.value = false;
  editingId.value = null;
};

const saveToLocalStorage = () => {
  localStorage.setItem("bfp-personnel", JSON.stringify(personnel.value));
};

const loadFromLocalStorage = () => {
  const saved = localStorage.getItem("bfp-personnel");
  if (saved) {
    try {
      personnel.value = JSON.parse(saved);
    } catch (e) {
      console.error("Error loading personnel from localStorage:", e);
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

.data-table tbody tr.is-chief {
  background-color: rgba(255, 68, 68, 0.05);
  font-weight: 500;
}

.data-table td {
  padding: 1rem;
  color: var(--text-primary);
}

.role-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}

.role-badge.chief {
  background-color: rgba(255, 68, 68, 0.1);
  color: #ff4444;
}

.role-badge.officer {
  background-color: rgba(52, 168, 219, 0.1);
  color: #34a8db;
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
  max-width: 500px;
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
.form-group input[type="email"],
.form-group input[type="tel"],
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

.form-group input[type="text"]:focus,
.form-group input[type="email"]:focus,
.form-group select:focus,
.form-group textarea:focus {
  outline: none;
  border-color: var(--primary-color);
  box-shadow: 0 0 0 2px rgba(52, 168, 219, 0.1);
}

.form-group.checkbox {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.form-group.checkbox input[type="checkbox"] {
  width: auto;
  margin: 0;
  cursor: pointer;
}

.form-group.checkbox label {
  margin: 0;
  cursor: pointer;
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
  .action-btn span {
    display: none;
  }

  .page-content {
    padding: 1rem;
  }

  .modal {
    max-width: 95vw;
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
