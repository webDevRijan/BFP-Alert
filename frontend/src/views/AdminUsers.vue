<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <!-- Header Bar -->
      <PageHeaderBar
        title="Users Management"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn primary" type="button" @click="openAddUser">
            <UserPlus
              class="btn-icon"
              :size="18"
              :stroke-width="2.2"
              :color="'currentColor'"
            />
            <span>Add User</span>
          </button>
        </template>
      </PageHeaderBar>

      <!-- Content -->
      <div class="page-content">
        <div class="section-header">
          <h2>Registered Citizens</h2>

          <div class="filter-controls">
            <select v-model="statusFilter" class="filter-select">
              <option value="all">All Status</option>
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
            </select>
          </div>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Joined</th>
                <th class="actions-col">Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="user in filteredUsers" :key="user.id">
                <td>#{{ user.id }}</td>
                <td>{{ user.name }}</td>
                <td>{{ user.email }}</td>
                <td>
                  <span class="role-badge citizen">Citizen</span>
                </td>
                <td>
                  <span :class="['status-badge', user.status]">
                    {{ formatStatus(user.status) }}
                  </span>
                </td>
                <td>{{ formatDate(user.created_at) }}</td>

                <td>
                  <div class="action-icons">
                    <!-- ✅ View -->
                    <button
                      class="icon-btn"
                      type="button"
                      title="View"
                      aria-label="View citizen"
                      @click="viewUser(user)"
                    >
                      <Eye
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>

                    <!-- ✅ Edit -->
                    <button
                      class="icon-btn"
                      type="button"
                      title="Edit"
                      aria-label="Edit citizen"
                      @click="editUser(user)"
                    >
                      <Pencil
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>

                    <!-- ⚠️ Delete (disabled by default since citizens usually should not be deleted) -->
                    <button
                      class="icon-btn delete"
                      type="button"
                      title="Delete (disabled)"
                      aria-label="Delete citizen (disabled)"
                      disabled
                    >
                      <Trash2
                        class="btn-icon"
                        :size="16"
                        :stroke-width="2.2"
                        :color="'currentColor'"
                      />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="filteredUsers.length === 0">
                <td colspan="7" class="empty-row">
                  No citizens found for the selected status.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="empty-state" v-if="users.length === 0">
          <h3>No citizens yet</h3>
          <p>Registered citizens will appear here.</p>
        </div>

        <p class="hint" v-if="users.length > 0">
          Note: Citizens are typically not deleted for audit/history reasons.
          You can set them to <strong>Inactive</strong> instead.
        </p>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted, computed } from "vue";
import AdminLayout from "../layouts/AdminLayout.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { UserPlus, Eye, Pencil, Trash2 } from "lucide-vue-next";

const theme = ref("light");
const statusFilter = ref("all");

/* ✅ Hard-coded demo data: Citizens only */
const users = ref([
  {
    id: 201,
    name: "Juan Dela Cruz",
    email: "juan.delacruz@gmail.com",
    status: "active",
    created_at: "2026-01-18T09:40:00",
  },
  {
    id: 202,
    name: "Maria Santos",
    email: "maria.santos@gmail.com",
    status: "active",
    created_at: "2026-01-25T14:10:00",
  },
  {
    id: 203,
    name: "Pedro Reyes",
    email: "pedro.reyes@gmail.com",
    status: "inactive",
    created_at: "2026-02-02T11:25:00",
  },
  {
    id: 204,
    name: "Angela Cruz",
    email: "angela.cruz@gmail.com",
    status: "active",
    created_at: "2026-02-10T16:05:00",
  },
  {
    id: 205,
    name: "Mark Villanueva",
    email: "mark.villanueva@gmail.com",
    status: "inactive",
    created_at: "2026-02-12T08:55:00",
  },
]);

const toggleTheme = () => {
  const newTheme = theme.value === "light" ? "dark" : "light";
  theme.value = newTheme;
  localStorage.setItem("theme", newTheme);
  document.documentElement.setAttribute("data-theme", newTheme);
};

const formatStatus = (status) =>
  status.charAt(0).toUpperCase() + status.slice(1);

const formatDate = (date) => {
  const d = new Date(date);
  return d.toLocaleDateString("en-US", {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
};

const filteredUsers = computed(() => {
  if (statusFilter.value === "all") return users.value;
  return users.value.filter((u) => u.status === statusFilter.value);
});

const openAddUser = () => {
  console.log("Add user (citizen) - open modal");
  // NOTE: In many systems, citizens self-register.
  // If you keep this, use it for manual registration / importing.
};

const viewUser = (user) => {
  console.log("View citizen:", user);
  // TODO: Implement view modal/page
};

const editUser = (user) => {
  console.log("Edit citizen:", user);
  // TODO: Implement edit (e.g., set status active/inactive)
};

const deleteUser = (id) => {
  console.log("Delete citizen:", id);
  // Recommended: do NOT delete; set inactive instead.
};

onMounted(() => {
  const savedTheme = localStorage.getItem("theme") || "light";
  theme.value = savedTheme;
  document.documentElement.setAttribute("data-theme", savedTheme);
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

.page-content {
  flex: 1;
  padding: 2rem;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.section-header h2 {
  margin: 0;
  color: var(--text-primary);
  font-size: 1.5rem;
}

.filter-controls {
  display: flex;
  gap: 1rem;
}

.filter-select {
  padding: 0.5rem 1rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background-color: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}

.table-wrapper {
  overflow-x: auto;
  border-radius: 8px;
  border: 1px solid var(--border-light);
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  background-color: var(--bg-secondary);
}

.data-table thead {
  background-color: var(--bg-primary);
  border-bottom: 2px solid var(--border-light);
}

.data-table th {
  padding: 1rem;
  text-align: left;
  color: var(--text-primary);
  font-weight: 600;
  font-size: 0.9rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.data-table td {
  padding: 1rem;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
}

.data-table tbody tr:hover {
  background-color: var(--bg-primary);
}

.actions-col {
  width: 210px;
}

/* Top action button */
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  font-size: 0.9rem;
}

.action-btn.primary {
  background-color: #ff4444;
  color: white;
}

.action-btn.primary:hover {
  background-color: #ff2222;
  transform: translateY(-1px);
}

/* Role + Status badges */
.role-badge,
.status-badge {
  display: inline-block;
  padding: 0.4rem 0.8rem;
  border-radius: 4px;
  font-size: 0.8rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.role-badge.citizen {
  background-color: rgba(76, 175, 80, 0.1);
  color: #4caf50;
}

.status-badge.active {
  background-color: rgba(76, 175, 80, 0.1);
  color: #4caf50;
}

.status-badge.inactive {
  background-color: rgba(158, 158, 158, 0.1);
  color: #9e9e9e;
}

/* Actions cell */
.action-icons {
  display: flex;
  gap: 0.5rem;
}

/* ============================================
   ✅ OPTION B FIX (do NOT change global css)
   Global style.css defines `.icon-btn` as 16x16
   so we override ONLY when it is a button.
   ============================================ */
button.icon-btn {
  width: auto !important;
  height: auto !important;
  margin-right: 0 !important;
  background: none;
  border: 1px solid var(--border-light);
  border-radius: 4px;
  padding: 0.4rem;
  cursor: pointer;
  color: var(--text-primary);
  transition: all 0.2s ease;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  line-height: 0;
}

button.icon-btn:hover {
  background-color: var(--bg-primary);
  border-color: #ff4444;
  color: #ff4444;
}

button.icon-btn.delete:hover {
  background-color: rgba(255, 68, 68, 0.1);
}

/* Disabled delete button */
button.icon-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  border-color: var(--border-light);
  color: var(--text-secondary);
  background: transparent;
}

button.icon-btn:disabled:hover {
  background: transparent;
  border-color: var(--border-light);
  color: var(--text-secondary);
}

/* ✅ Force lucide SVG to be visible even if global CSS affects SVG */
button.icon-btn :deep(svg) {
  display: block !important;
  width: 16px !important;
  height: 16px !important;
  stroke: currentColor !important;
  fill: none !important;
  opacity: 1 !important;
  visibility: visible !important;
}

.btn-icon {
  display: block;
  color: currentColor;
}

.empty-row {
  text-align: center;
  padding: 1.25rem !important;
  color: var(--text-secondary);
}

.empty-state {
  margin-top: 1rem;
  text-align: center;
  padding: 1.25rem 1rem;
  border-radius: 12px;
  border: 1px dashed var(--border-light);
  background: var(--bg-secondary);
}

.hint {
  margin-top: 0.9rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
}

.hint strong {
  color: var(--text-primary);
}

@media (max-width: 768px) {
  .page-content {
    padding: 1rem;
  }

  .section-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 1rem;
  }

  .filter-controls {
    width: 100%;
  }

  .filter-select {
    width: 100%;
  }

  .data-table {
    font-size: 0.8rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.6rem 0.4rem;
  }

  .data-table th {
    font-size: 0.7rem;
  }

  .role-badge,
  .status-badge {
    font-size: 0.7rem;
    padding: 0.3rem 0.5rem;
  }

  .action-icons {
    flex-direction: column;
    gap: 0.3rem;
  }

  button.icon-btn {
    padding: 0.3rem;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 0.75rem;
  }

  .section-header h2 {
    font-size: 1rem;
  }

  .data-table th,
  .data-table td {
    padding: 0.5rem 0.3rem;
    font-size: 0.7rem;
  }

  .data-table th {
    font-size: 0.65rem;
  }

  button.icon-btn {
    padding: 0.3rem;
  }

  button.icon-btn :deep(svg) {
    width: 16px !important;
    height: 16px !important;
  }
}
</style>
