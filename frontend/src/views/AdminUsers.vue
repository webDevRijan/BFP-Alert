<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div class="admin-page">
      <PageHeaderBar
        title="Users & Role Management"
        :theme="theme"
        :toggleSidebar="toggleSidebar"
        :toggleTheme="toggleTheme"
      >
        <template #actions>
          <button class="action-btn primary" type="button" @click="openCreate">
            <UserPlus :size="18" />
            <span>Add Account</span>
          </button>
        </template>
      </PageHeaderBar>

      <div class="page-content">
        <div class="access-note">
          <ShieldCheck :size="20" />
          <span>{{ accessDescription }}</span>
        </div>

        <div class="filter-bar">
          <input
            v-model.trim="filters.search"
            class="filter-input"
            placeholder="Search name, email, phone, department..."
            @keyup.enter="loadUsers"
          />

          <select
            v-model="filters.role"
            class="filter-select"
            @change="loadUsers"
          >
            <option value="">All Roles</option>
            <option
              v-for="option in roleOptions"
              :key="option.value"
              :value="option.value"
            >
              {{ option.label }}
            </option>
          </select>

          <select
            v-model="filters.status"
            class="filter-select"
            @change="loadUsers"
          >
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>

          <button class="action-btn" type="button" @click="loadUsers">
            <RefreshCw :size="17" :class="{ spinning: loading }" />
            Refresh
          </button>
        </div>

        <p v-if="errorMessage" class="message error">{{ errorMessage }}</p>
        <p v-if="successMessage" class="message success">
          {{ successMessage }}
        </p>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>User</th>
                <th>Role</th>
                <th>Department / Position</th>
                <th>Status</th>
                <th>Last Login</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="account in users" :key="account.id">
                <td>
                  <strong>{{ account.name }}</strong>
                  <small>{{ account.email }}</small>
                  <small v-if="account.phone">{{ account.phone }}</small>
                </td>
                <td>
                  <span :class="['role-badge', account.role]">
                    {{ account.role_label }}
                  </span>
                  <small v-if="account.station_id">
                    {{ stationName(account.station_id) }}
                  </small>
                </td>
                <td>
                  <span>{{ account.department || "—" }}</span>
                  <small>{{ account.position || "No position" }}</small>
                </td>
                <td>
                  <span
                    :class="[
                      'status-badge',
                      account.is_active ? 'active' : 'inactive',
                    ]"
                  >
                    {{ account.is_active ? "Active" : "Inactive" }}
                  </span>
                </td>
                <td>{{ formatDateTime(account.last_login_at) }}</td>
                <td>{{ formatDate(account.created_at) }}</td>
                <td>
                  <div class="action-icons">
                    <button
                      class="icon-btn"
                      title="Edit account"
                      @click="openEdit(account)"
                    >
                      <Pencil :size="16" />
                    </button>
                    <button
                      class="icon-btn"
                      :class="{ danger: account.is_active }"
                      :disabled="account.id === currentUserId || saving"
                      :title="
                        account.is_active
                          ? 'Deactivate account'
                          : 'Activate account'
                      "
                      @click="openToggleConfirmation(account)"
                    >
                      <UserX v-if="account.is_active" :size="16" />
                      <UserCheck v-else :size="16" />
                    </button>
                  </div>
                </td>
              </tr>

              <tr v-if="!loading && users.length === 0">
                <td colspan="7" class="empty-row">
                  No manageable accounts found.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="pagination-row">
          <span
            >Page {{ meta.current_page }} of {{ meta.last_page }} ·
            {{ meta.total }} accounts</span
          >
          <div>
            <button
              class="page-btn"
              :disabled="meta.current_page <= 1 || loading"
              @click="changePage(meta.current_page - 1)"
            >
              Previous
            </button>
            <button
              class="page-btn"
              :disabled="meta.current_page >= meta.last_page || loading"
              @click="changePage(meta.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="modalOpen" class="modal-backdrop" @click.self="closeModal">
      <form class="account-modal" @submit.prevent="saveAccount">
        <div class="modal-header">
          <div>
            <h2>{{ editingUser ? "Edit Account" : "Create Account" }}</h2>
            <p>Assign only the minimum role needed for the person’s work.</p>
          </div>
          <button class="close-btn" type="button" @click="closeModal">
            <X :size="20" />
          </button>
        </div>

        <div class="form-grid">
          <label>
            Full name
            <input v-model.trim="form.name" required maxlength="255" />
          </label>
          <label>
            Email
            <input
              v-model.trim="form.email"
              type="email"
              required
              maxlength="255"
              :readonly="Boolean(editingUser)"
            />
            <small v-if="editingUser" class="field-help">
              Login email cannot be changed from account management.
            </small>
          </label>
          <label>
            Phone
            <input v-model.trim="form.phone" maxlength="20" />
          </label>
          <label>
            Role
            <select
              :value="selectedRole"
              required
              @change="selectRole($event.target.value)"
            >
              <option
                v-for="option in roleOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>
            </select>
          </label>
          <label v-if="stationRequired" class="full-width">
            Municipal/City BFP Station
            <select
              v-model.number="form.station_id"
              :disabled="stationsLoading || !canChooseStation"
              required
            >
              <option value="" disabled>
                {{ stationsLoading ? "Loading stations..." : "Select an existing station" }}
              </option>
              <option
                v-for="item in stations"
                :key="item.station.id"
                :value="item.station.id"
              >
                {{ stationOptionLabel(item) }}
              </option>
            </select>
            <small v-if="!stationsLoading && stations.length === 0" class="field-help error-text">
              No active station is available. Create or activate a station first.
            </small>
            <small v-else-if="selectedStationHasAnotherAdmin" class="field-help warning-text">
              This will replace {{ selectedStation.station.municipal_admin.name }} as the station's designated Municipal BFP Admin.
            </small>
            <small v-else class="field-help">
              {{ canChooseStation ? "Assign this account to an existing station." : "Personnel will be assigned to your station." }}
            </small>
          </label>
          <label>
            Department
            <input v-model.trim="form.department" maxlength="255" />
          </label>
          <label>
            Position
            <input v-model.trim="form.position" maxlength="255" />
          </label>
          <label class="full-width">
            Address
            <textarea v-model.trim="form.address" maxlength="500"></textarea>
          </label>
          <label v-if="!editingUser">
            Temporary password
            <input
              v-model="form.password"
              type="password"
              required
              minlength="8"
            />
          </label>
          <label v-if="!editingUser">
            Confirm password
            <input
              v-model="form.password_confirmation"
              type="password"
              required
              minlength="8"
            />
          </label>
          <label class="checkbox-row full-width">
            <input v-model="form.is_active" type="checkbox" />
            Account is active
          </label>
        </div>

        <p v-if="modalError" class="message error">{{ modalError }}</p>

        <div class="modal-actions">
          <button class="action-btn" type="button" @click="closeModal">
            Cancel
          </button>
          <button class="action-btn primary" type="submit" :disabled="saving">
            {{ saving ? "Saving..." : `Save as ${selectedRoleLabel}` }}
          </button>
        </div>
      </form>
    </div>

    <ConfirmationModal
      v-model="confirm.open"
      :title="confirm.title"
      :description="confirm.description"
      :variant="confirm.variant"
      :confirm-text="confirm.confirmText"
      :loading="confirm.loading"
      @confirm="handleToggleConfirmed"
    />
  </AdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import {
  Pencil,
  RefreshCw,
  ShieldCheck,
  UserCheck,
  UserPlus,
  UserX,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { ROLES } from "../constants/roles";
import { fetchStationReadiness } from "../services/operations";
import {
  createUser,
  fetchUsers,
  toggleUserActive,
  updateUser,
} from "../services/users";

const { user, userRole } = useAuth();
const currentUserId = computed(() => user.value?.id);
const theme = ref(localStorage.getItem("theme") || "light");
const loading = ref(false);
const saving = ref(false);
const users = ref([]);
const roleOptions = ref([]);
const selectedRole = ref("");
const stations = ref([]);
const stationsLoading = ref(false);
const modalOpen = ref(false);
const editingUser = ref(null);
const errorMessage = ref("");
const successMessage = ref("");
const modalError = ref("");

const confirm = reactive({
  open: false,
  title: "",
  description: "",
  variant: "warning",
  confirmText: "Confirm",
  loading: false,
});
const pendingAccount = ref(null);

const filters = reactive({
  search: "",
  role: "",
  status: "",
  page: 1,
});

const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 25,
  total: 0,
});

const emptyForm = () => ({
  name: "",
  email: "",
  phone: "",
  address: "",
  department: "",
  position: "",
  station_id: "",
  password: "",
  password_confirmation: "",
  is_active: true,
});

const form = reactive(emptyForm());

const stationRequired = computed(() =>
  [
    ROLES.BFP_PERSONNEL,
    ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
  ].includes(selectedRole.value),
);
const selectedRoleLabel = computed(
  () =>
    roleOptions.value.find((option) => option.value === selectedRole.value)
      ?.label ?? "Account",
);
const canChooseStation = computed(
  () => userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
);
const selectedStation = computed(
  () =>
    stations.value.find(
      (item) => Number(item.station.id) === Number(form.station_id),
    )?.station ?? null,
);
const selectedStationHasAnotherAdmin = computed(
  () =>
    selectedRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR &&
    selectedStation.value?.municipal_admin &&
    Number(selectedStation.value.municipal_admin.id) !==
      Number(editingUser.value?.id),
);

const accessDescription = computed(() => {
  if (userRole.value === ROLES.SYSTEM_ADMINISTRATOR) {
    return "System administrators manage technical and security accounts only.";
  }
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) {
    return "Provincial BFP administrators can create Provincial Operations Admins, designate Municipal/City BFP Admins, and assign station personnel.";
  }
  return "Municipal/City BFP administrators can manage personnel assigned to their own station.";
});

function toggleTheme() {
  theme.value = theme.value === "light" ? "dark" : "light";
  localStorage.setItem("theme", theme.value);
  document.documentElement.setAttribute("data-theme", theme.value);
}

async function loadUsers() {
  loading.value = true;
  errorMessage.value = "";

  try {
    const result = await fetchUsers({
      search: filters.search || undefined,
      role: filters.role || undefined,
      status: filters.status || undefined,
      page: filters.page,
      per_page: 25,
    });

    users.value = result.users;
    roleOptions.value = result.role_options;
    Object.assign(meta, result.meta);
  } catch (error) {
    errorMessage.value = apiError(error, "Unable to load user accounts.");
  } finally {
    loading.value = false;
  }
}

async function loadStations() {
  if (
    ![
      ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
    ].includes(userRole.value)
  ) {
    stations.value = [];
    return;
  }

  stationsLoading.value = true;

  try {
    const result = await fetchStationReadiness({
      active_only: true,
      province: user.value?.province || undefined,
    });
    stations.value = (result.stations ?? []).filter(
      (item) => item.station?.is_active !== false,
    );
  } catch (error) {
    errorMessage.value = apiError(error, "Unable to load BFP stations.");
  } finally {
    stationsLoading.value = false;
  }
}

function openCreate() {
  editingUser.value = null;
  const defaultRole =
    roleOptions.value[0]?.value ??
    (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR
      ? ROLES.PROVINCIAL_OPERATIONS_ADMIN
      : userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR
        ? ROLES.BFP_PERSONNEL
        : ROLES.SYSTEM_ADMINISTRATOR);

  Object.assign(form, emptyForm(), {
    station_id:
      userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR
        ? Number(user.value?.station_id) || ""
        : "",
  });
  selectRole(defaultRole);
  modalError.value = "";
  modalOpen.value = true;
}

function openEdit(account) {
  editingUser.value = account;
  selectedRole.value = account.role;
  Object.assign(form, emptyForm(), {
    name: account.name,
    email: account.email,
    phone: account.phone ?? "",
    address: account.address ?? "",
    department: account.department ?? "",
    position: account.position ?? "",
    station_id: account.station_id ? Number(account.station_id) : "",
    is_active: account.is_active,
  });
  modalError.value = "";
  modalOpen.value = true;
}

function closeModal() {
  modalOpen.value = false;
  editingUser.value = null;
  selectedRole.value = "";
  modalError.value = "";
}

async function saveAccount() {
  modalError.value = "";

  const submittedRole = String(selectedRole.value || "");
  const allowedRole = roleOptions.value.some(
    (option) => option.value === submittedRole,
  );

  if (!allowedRole) {
    modalError.value = "Select a valid account role before saving.";
    return;
  }

  if (stationRequired.value && !form.station_id) {
    modalError.value =
      "Select the Municipal/City BFP station for this account.";
    return;
  }

  saving.value = true;

  try {
    const payload = {
      ...form,
      role: submittedRole,
    };

    if (editingUser.value) {
      delete payload.email;
      delete payload.password;
      delete payload.password_confirmation;
    }

    payload.station_id = stationRequired.value
      ? Number(form.station_id)
      : null;

    if (!editingUser.value && !payload.password) {
      delete payload.password;
      delete payload.password_confirmation;
    }

    const result = editingUser.value
      ? await updateUser(editingUser.value.id, payload)
      : await createUser(payload);

    if (result.user?.role && result.user.role !== submittedRole) {
      modalError.value = `The server returned ${result.user.role} instead of ${submittedRole}. The account form was kept open so this mismatch is not hidden.`;
      await loadUsers();
      return;
    }

    successMessage.value = result.message;
    closeModal();
    await loadUsers();
  } catch (error) {
    modalError.value = apiError(error, "Unable to save the account.");
  } finally {
    saving.value = false;
  }
}

function selectRole(role) {
  selectedRole.value = String(role || "");

  if (!stationRequired.value) {
    form.station_id = "";
    return;
  }

  if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
    form.station_id = Number(user.value?.station_id) || "";
  }
}

function stationName(stationId) {
  return (
    stations.value.find(
      (item) => Number(item.station.id) === Number(stationId),
    )?.station.name ?? `Station #${stationId}`
  );
}

function stationOptionLabel(item) {
  const station = item.station;
  return `${station.name}${station.municipality_city ? ` · ${station.municipality_city}` : ""}`;
}

function openToggleConfirmation(account) {
  if (account.id === currentUserId.value) return;

  pendingAccount.value = account;
  confirm.open = true;
  confirm.loading = false;
  confirm.title = account.is_active ? "Deactivate account" : "Activate account";
  confirm.description = `Are you sure you want to ${account.is_active ? "deactivate" : "activate"} ${account.email}?`;
  confirm.variant = account.is_active ? "danger" : "warning";
  confirm.confirmText = account.is_active
    ? "Deactivate account"
    : "Activate account";
}

async function handleToggleConfirmed({ close }) {
  if (!pendingAccount.value) return;

  saving.value = true;
  errorMessage.value = "";
  confirm.loading = true;

  try {
    const result = await toggleUserActive(pendingAccount.value.id);
    successMessage.value = result.message;
    await loadUsers();
    close();
  } catch (error) {
    errorMessage.value = apiError(
      error,
      `Unable to ${pendingAccount.value.is_active ? "deactivate" : "activate"} the account.`,
    );
  } finally {
    saving.value = false;
    confirm.loading = false;
    pendingAccount.value = null;
  }
}

function changePage(page) {
  filters.page = page;
  loadUsers();
}

function formatDate(value) {
  if (!value) return "—";
  return new Date(value).toLocaleDateString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
  });
}

function formatDateTime(value) {
  if (!value) return "Never";
  return new Date(value).toLocaleString("en-PH", {
    year: "numeric",
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

function apiError(error, fallback) {
  const errors = error.response?.data?.errors;
  if (errors) return Object.values(errors).flat()[0];
  return error.response?.data?.message ?? fallback;
}

onMounted(() => {
  document.documentElement.setAttribute("data-theme", theme.value);
  loadUsers();
  loadStations();
});
</script>

<style scoped>
.admin-page {
  min-height: 100vh;
  background: var(--bg-primary);
}
.page-content {
  padding: 2rem;
}
.access-note {
  display: flex;
  gap: 0.65rem;
  align-items: center;
  padding: 0.9rem 1rem;
  margin-bottom: 1rem;
  border: 1px solid var(--border-light);
  border-left: 4px solid var(--primary-color);
  border-radius: 8px;
  background: var(--bg-secondary);
  color: var(--text-secondary);
}
.filter-bar {
  display: grid;
  grid-template-columns: minmax(220px, 1fr) 190px 160px auto;
  gap: 0.75rem;
  margin-bottom: 1rem;
}
.filter-input,
.filter-select,
.form-grid input,
.form-grid select,
.form-grid textarea {
  width: 100%;
  border: 1px solid var(--border-light);
  border-radius: 7px;
  padding: 0.7rem 0.8rem;
  color: var(--text-primary);
  background: var(--bg-secondary);
}
.table-wrapper {
  overflow-x: auto;
  border: 1px solid var(--border-light);
  border-radius: 9px;
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  background: var(--bg-secondary);
}
.data-table th,
.data-table td {
  padding: 0.9rem;
  text-align: left;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
  vertical-align: top;
}
.data-table th {
  color: var(--text-primary);
  font-size: 0.76rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  background: var(--bg-primary);
}
.data-table strong,
.data-table small {
  display: block;
}
.data-table small {
  margin-top: 0.18rem;
  color: var(--text-secondary);
}
.role-badge,
.status-badge {
  display: inline-block;
  padding: 0.3rem 0.55rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 700;
}
.role-badge.citizen {
  background: rgba(34, 197, 94, 0.12);
  color: #16a34a;
}
.role-badge.bfp_personnel {
  background: rgba(234, 88, 12, 0.12);
  color: #ea580c;
}
.role-badge.bfp_administrator {
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}
.role-badge.municipal_bfp_administrator {
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}
.role-badge.provincial_operations_admin {
  background: rgba(37, 99, 235, 0.12);
  color: #2563eb;
}
.role-badge.provincial_bfp_administrator {
  background: rgba(185, 28, 28, 0.14);
  color: #b91c1c;
}
.role-badge.system_administrator {
  background: rgba(126, 34, 206, 0.12);
  color: #7e22ce;
}
.status-badge.active {
  background: rgba(34, 197, 94, 0.12);
  color: #16a34a;
}
.status-badge.inactive {
  background: rgba(100, 116, 139, 0.14);
  color: #64748b;
}
.action-icons {
  display: flex;
  gap: 0.45rem;
}
.icon-btn,
.close-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
  border-radius: 6px;
  padding: 0.45rem;
  cursor: pointer;
}
.icon-btn.danger {
  color: #dc2626;
}
.icon-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.action-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  border: 1px solid var(--border-light);
  border-radius: 7px;
  padding: 0.65rem 1rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
  font-weight: 650;
}
.action-btn.primary {
  border-color: var(--primary-color);
  background: var(--primary-color);
  color: white;
}
.message {
  margin: 0.75rem 0;
  padding: 0.75rem 1rem;
  border-radius: 7px;
}
.message.error {
  color: #b91c1c;
  background: rgba(220, 38, 38, 0.1);
}
.message.success {
  color: #15803d;
  background: rgba(34, 197, 94, 0.1);
}
.pagination-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 1rem;
  color: var(--text-secondary);
}
.page-btn {
  margin-left: 0.4rem;
  padding: 0.5rem 0.8rem;
  border: 1px solid var(--border-light);
  border-radius: 6px;
  background: var(--bg-secondary);
  color: var(--text-primary);
  cursor: pointer;
}
.page-btn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.empty-row {
  text-align: center !important;
  padding: 1.5rem !important;
}
.modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1000;
  display: grid;
  place-items: center;
  padding: 1rem;
  background: rgba(0, 0, 0, 0.55);
}
.account-modal {
  width: min(760px, 100%);
  max-height: 92vh;
  overflow-y: auto;
  border: 1px solid var(--border-light);
  border-radius: 12px;
  padding: 1.25rem;
  background: var(--bg-secondary);
}
.modal-header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1rem;
}
.modal-header h2 {
  margin: 0;
  color: var(--text-primary);
}
.modal-header p {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
}
.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.9rem;
}
.form-grid label {
  color: var(--text-primary);
  font-size: 0.86rem;
  font-weight: 650;
}
.form-grid input,
.form-grid select,
.form-grid textarea {
  margin-top: 0.35rem;
}
.form-grid select:disabled {
  cursor: not-allowed;
  opacity: 0.75;
}
.field-help {
  display: block;
  margin-top: 0.35rem;
  color: var(--text-secondary);
  font-size: 0.74rem;
  font-weight: 500;
}
.warning-text {
  color: #b45309;
}
.error-text {
  color: #b91c1c;
}
.form-grid textarea {
  min-height: 80px;
  resize: vertical;
}
.full-width {
  grid-column: 1 / -1;
}
.checkbox-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.checkbox-row input {
  width: auto;
  margin: 0;
}
.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.65rem;
  margin-top: 1rem;
}
.spinning {
  animation: spin 0.8s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
@media (max-width: 900px) {
  .filter-bar {
    grid-template-columns: 1fr 1fr;
  }
}
@media (max-width: 640px) {
  .page-content {
    padding: 1rem;
  }
  .filter-bar,
  .form-grid {
    grid-template-columns: 1fr;
  }
  .full-width {
    grid-column: auto;
  }
  .pagination-row {
    align-items: flex-start;
    gap: 0.75rem;
    flex-direction: column;
  }
}
</style>
