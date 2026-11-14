<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('users.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="header-action primary-action"
            type="button"
            :disabled="loading || roleOptions.length === 0"
            @click="openCreate"
          >
            <UserPlus :size="16" />
            <span>{{ t("users.addAccount") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="scope-card">
          <span class="scope-icon"><ShieldCheck :size="21" /></span>
          <div class="scope-copy">
            <span class="eyebrow">{{ t("users.managementScope") }}</span>
            <h1>{{ t("users.directoryTitle") }}</h1>
            <p>{{ accessDescription }}</p>
          </div>
          <div class="scope-meta">
            <span>{{ t("users.rolesYouCanAssign") }}</span>
            <strong>{{ roleOptions.length }}</strong>
          </div>
        </section>

        <section class="stats-grid" :aria-label="t('users.summaryAria')">
          <article class="stat-card">
            <span class="stat-icon tone-red"><UsersRound :size="17" /></span>
            <div>
              <span>{{ t("users.manageableAccounts") }}</span>
              <strong>{{ number(meta.total) }}</strong>
              <small>{{ t("users.currentScope") }}</small>
            </div>
          </article>
          <article class="stat-card">
            <span class="stat-icon tone-green"><UserCheck :size="17" /></span>
            <div>
              <span>{{ t("users.activeOnPage") }}</span>
              <strong>{{ pageStats.active }}</strong>
              <small>{{ t("users.currentPage") }}</small>
            </div>
          </article>
          <article class="stat-card">
            <span class="stat-icon tone-slate"><UserX :size="17" /></span>
            <div>
              <span>{{ t("users.inactiveOnPage") }}</span>
              <strong>{{ pageStats.inactive }}</strong>
              <small>{{ t("users.currentPage") }}</small>
            </div>
          </article>
          <article class="stat-card">
            <span class="stat-icon tone-blue"><Shield :size="17" /></span>
            <div>
              <span>{{ t("users.assignableRoles") }}</span>
              <strong>{{ roleOptions.length }}</strong>
              <small>{{ t("users.basedOnRole") }}</small>
            </div>
          </article>
        </section>

        <form class="filter-card" @submit.prevent="applyFilters">
          <label class="search-control">
            <Search :size="15" />
            <input
              v-model.trim="draftFilters.search"
              type="search"
              :placeholder="t('users.searchPlaceholder')"
              :aria-label="t('users.searchAria')"
            />
            <button
              v-if="draftFilters.search"
              class="clear-search"
              type="button"
              :aria-label="t('users.clearSearch')"
              @click="draftFilters.search = ''"
            >
              <X :size="13" />
            </button>
          </label>

          <label class="select-control">
            <Shield :size="15" />
            <select v-model="draftFilters.role" :aria-label="t('users.filterRole')">
              <option value="">{{ t("users.allRoles") }}</option>
              <option v-for="option in roleOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>
          </label>

          <label class="select-control">
            <Activity :size="15" />
            <select v-model="draftFilters.status" :aria-label="t('users.filterStatus')">
              <option value="">{{ t("users.allStatuses") }}</option>
              <option value="active">{{ t("users.active") }}</option>
              <option value="inactive">{{ t("users.inactive") }}</option>
            </select>
          </label>

          <label class="select-control per-page-control">
            <ListFilter :size="15" />
            <select v-model.number="draftFilters.per_page" :aria-label="t('users.perPage')">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
          </label>

          <button class="filter-button" type="submit" :disabled="loading">
            <Filter :size="15" />
            {{ t("users.apply") }}
          </button>

          <button
            class="filter-button icon-only"
            type="button"
            :disabled="loading"
            :title="t('users.refresh')"
            :aria-label="t('users.refresh')"
            @click="loadUsers"
          >
            <RefreshCw :size="15" :class="{ spinning: loading }" />
          </button>

          <div class="filter-footer">
            <span v-if="hasUnappliedChanges" class="pending-note">
              <CircleAlert :size="13" />{{ t("users.unappliedChanges") }}
            </span>
            <button v-if="hasAnyFilter" class="reset-link" type="button" @click="resetFilters">
              <RotateCcw :size="13" />{{ t("users.resetFilters") }}
            </button>
          </div>
        </form>

        <section class="directory-card" :class="{ refreshing: loading && users.length }">
          <header class="directory-head">
            <div class="directory-title">
              <span class="section-icon tone-red"><UserCog :size="17" /></span>
              <div>
                <span class="eyebrow">{{ t("users.accountDirectory") }}</span>
                <h2>{{ t("users.directoryHeading") }}</h2>
                <p>{{ t("users.directoryHelp") }}</p>
              </div>
            </div>
            <div class="directory-meta">
              <span v-if="loading && users.length" class="refresh-chip">
                <LoaderCircle class="spinning" :size="13" />{{ t("users.refreshing") }}
              </span>
              <span class="count-chip">{{ t("users.accountCount", { count: number(meta.total) }) }}</span>
            </div>
          </header>

          <div v-if="loading && !users.length" class="skeleton-list desktop-directory">
            <div v-for="n in 6" :key="`skeleton-${n}`" class="skeleton-row">
              <span class="skeleton avatar-skeleton"></span>
              <div><span class="skeleton line wide"></span><span class="skeleton line short"></span></div>
              <span class="skeleton line medium"></span>
              <span class="skeleton line medium"></span>
              <span class="skeleton pill-skeleton"></span>
              <span class="skeleton line short"></span>
            </div>
          </div>

          <div v-else-if="loadError && !users.length" class="state-panel error-state">
            <span class="state-icon tone-red"><CircleAlert :size="24" /></span>
            <h3>{{ t("users.loadFailed") }}</h3>
            <p>{{ loadError }}</p>
            <button class="secondary-button" type="button" @click="loadUsers">
              <RefreshCw :size="14" />{{ t("users.tryAgain") }}
            </button>
          </div>

          <template v-else-if="users.length">
            <div class="desktop-directory">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>{{ t("users.account") }}</th>
                    <th>{{ t("users.roleAssignment") }}</th>
                    <th>{{ t("users.workProfile") }}</th>
                    <th>{{ t("users.status") }}</th>
                    <th>{{ t("users.activity") }}</th>
                    <th class="actions-column">{{ t("users.actions") }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="account in users" :key="account.id">
                    <td>
                      <div class="identity-cell">
                        <span class="avatar">{{ initials(account.name) }}</span>
                        <div>
                          <strong>{{ account.name }}</strong>
                          <small><Mail :size="12" />{{ account.email }}</small>
                          <small v-if="account.phone"><Phone :size="12" />{{ account.phone }}</small>
                        </div>
                      </div>
                    </td>
                    <td>
                      <span :class="['role-badge', roleClass(account.role)]">
                        <Shield :size="11" />{{ accountRoleLabel(account) }}
                      </span>
                      <small v-if="account.station_id" class="assignment-line">
                        <Building2 :size="12" />{{ stationName(account) }}
                      </small>
                      <small v-else-if="account.province" class="assignment-line">
                        <MapPin :size="12" />{{ account.province }}
                      </small>
                    </td>
                    <td>
                      <strong class="profile-main">{{ account.position || account.rank || t("users.noPosition") }}</strong>
                      <small>{{ account.department || t("users.noDepartment") }}</small>
                      <small v-if="account.rank && account.position">{{ account.rank }}</small>
                    </td>
                    <td>
                      <span :class="['status-badge', account.is_active ? 'active' : 'inactive']">
                        <span class="status-dot"></span>{{ account.is_active ? t("users.active") : t("users.inactive") }}
                      </span>
                      <small v-if="account.id === currentUserId" class="self-tag">{{ t("users.yourAccount") }}</small>
                    </td>
                    <td>
                      <span class="activity-line"><Clock3 :size="12" />{{ formatDateTime(account.last_login_at) }}</span>
                      <small>{{ t("users.joined") }} {{ formatDate(account.created_at) }}</small>
                    </td>
                    <td>
                      <div class="row-actions">
                        <button
                          class="icon-button"
                          type="button"
                          :disabled="isUpdating(account.id)"
                          :title="t('users.editAccount')"
                          :aria-label="t('users.editAccount')"
                          @click="openEdit(account)"
                        >
                          <Pencil :size="15" />
                        </button>
                        <button
                          class="icon-button"
                          :class="{ danger: account.is_active, success: !account.is_active }"
                          type="button"
                          :disabled="account.id === currentUserId || isUpdating(account.id)"
                          :title="account.is_active ? t('users.deactivateAccount') : t('users.activateAccount')"
                          :aria-label="account.is_active ? t('users.deactivateAccount') : t('users.activateAccount')"
                          @click="openToggleConfirmation(account)"
                        >
                          <LoaderCircle v-if="isUpdating(account.id)" class="spinning" :size="15" />
                          <UserX v-else-if="account.is_active" :size="15" />
                          <UserCheck v-else :size="15" />
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mobile-directory">
              <article v-for="account in users" :key="`mobile-${account.id}`" class="user-card">
                <header class="user-card-head">
                  <div class="identity-cell">
                    <span class="avatar">{{ initials(account.name) }}</span>
                    <div>
                      <strong>{{ account.name }}</strong>
                      <small>{{ account.email }}</small>
                    </div>
                  </div>
                  <span :class="['status-badge', account.is_active ? 'active' : 'inactive']">
                    <span class="status-dot"></span>{{ account.is_active ? t("users.active") : t("users.inactive") }}
                  </span>
                </header>

                <div class="mobile-role-row">
                  <span :class="['role-badge', roleClass(account.role)]">
                    <Shield :size="11" />{{ accountRoleLabel(account) }}
                  </span>
                  <span v-if="account.id === currentUserId" class="self-tag">{{ t("users.yourAccount") }}</span>
                </div>

                <div class="mobile-info-grid">
                  <div>
                    <span><Building2 :size="12" />{{ t("users.assignment") }}</span>
                    <strong>{{ account.station_id ? stationName(account) : account.province || t("users.notAssigned") }}</strong>
                  </div>
                  <div>
                    <span><BriefcaseBusiness :size="12" />{{ t("users.position") }}</span>
                    <strong>{{ account.position || account.rank || t("users.noPosition") }}</strong>
                  </div>
                  <div>
                    <span><Clock3 :size="12" />{{ t("users.lastLogin") }}</span>
                    <strong>{{ formatDateTime(account.last_login_at) }}</strong>
                  </div>
                  <div>
                    <span><CalendarDays :size="12" />{{ t("users.joinedLabel") }}</span>
                    <strong>{{ formatDate(account.created_at) }}</strong>
                  </div>
                </div>

                <footer class="user-card-actions">
                  <button class="secondary-button" type="button" :disabled="isUpdating(account.id)" @click="openEdit(account)">
                    <Pencil :size="14" />{{ t("users.edit") }}
                  </button>
                  <button
                    class="secondary-button"
                    :class="{ danger: account.is_active, success: !account.is_active }"
                    type="button"
                    :disabled="account.id === currentUserId || isUpdating(account.id)"
                    @click="openToggleConfirmation(account)"
                  >
                    <LoaderCircle v-if="isUpdating(account.id)" class="spinning" :size="14" />
                    <UserX v-else-if="account.is_active" :size="14" />
                    <UserCheck v-else :size="14" />
                    {{ account.is_active ? t("users.deactivate") : t("users.activate") }}
                  </button>
                </footer>
              </article>
            </div>
          </template>

          <div v-else class="state-panel empty-state">
            <span class="state-icon tone-red"><UsersRound :size="25" /></span>
            <h3>{{ t("users.emptyTitle") }}</h3>
            <p>{{ hasAnyFilter ? t("users.emptyFiltered") : t("users.emptyScope") }}</p>
            <button v-if="hasAnyFilter" class="secondary-button" type="button" @click="resetFilters">
              <RotateCcw :size="14" />{{ t("users.resetFilters") }}
            </button>
          </div>

          <footer v-if="meta.total" class="pagination-row">
            <span>{{ t("users.pageSummary", { page: meta.current_page, pages: meta.last_page, total: number(meta.total) }) }}</span>
            <div>
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page <= 1 || loading"
                @click="changePage(meta.current_page - 1)"
              >
                <ChevronLeft :size="14" /><span>{{ t("users.previous") }}</span>
              </button>
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page >= meta.last_page || loading"
                @click="changePage(meta.current_page + 1)"
              >
                <span>{{ t("users.next") }}</span><ChevronRight :size="14" />
              </button>
            </div>
          </footer>
        </section>
      </main>

      <Teleport to="body">
        <div v-if="modalOpen" class="modal-backdrop" @mousedown.self="requestCloseModal">
          <form class="account-modal" novalidate @submit.prevent="requestSaveAccount">
            <header class="modal-header">
              <div class="modal-title-wrap">
                <span class="modal-icon"><UserCog v-if="editingUser" :size="20" /><UserPlus v-else :size="20" /></span>
                <div>
                  <span class="eyebrow">{{ editingUser ? t("users.editEyebrow") : t("users.createEyebrow") }}</span>
                  <h2>{{ editingUser ? t("users.editAccountTitle") : t("users.createAccountTitle") }}</h2>
                  <p>{{ t("users.minimumRoleHelp") }}</p>
                </div>
              </div>
              <button class="modal-close" type="button" :disabled="saving" :aria-label="t('users.close')" @click="requestCloseModal">
                <X :size="18" />
              </button>
            </header>

            <div class="modal-body">
              <div v-if="modalError" class="modal-error">
                <CircleAlert :size="16" />
                <span>{{ modalError }}</span>
              </div>

              <section class="form-section">
                <header>
                  <span class="form-section-icon tone-red"><ContactRound :size="17" /></span>
                  <div><h3>{{ t("users.identityContact") }}</h3><p>{{ t("users.identityContactHelp") }}</p></div>
                </header>
                <div class="form-grid">
                  <label>
                    <span>{{ t("users.fullName") }} <b>*</b></span>
                    <div class="input-shell"><UserRound :size="15" /><input v-model.trim="form.name" required maxlength="255" autocomplete="name" /></div>
                  </label>
                  <label>
                    <span>{{ t("users.email") }} <b>*</b></span>
                    <div class="input-shell" :class="{ readonly: Boolean(editingUser) }">
                      <Mail :size="15" /><input v-model.trim="form.email" type="email" required maxlength="255" autocomplete="email" :readonly="Boolean(editingUser)" />
                    </div>
                    <small v-if="editingUser">{{ t("users.emailLocked") }}</small>
                  </label>
                  <label>
                    <span>{{ t("users.phone") }}</span>
                    <div class="input-shell"><Phone :size="15" /><input v-model.trim="form.phone" maxlength="20" autocomplete="tel" /></div>
                  </label>
                  <label class="full-width">
                    <span>{{ t("users.address") }}</span>
                    <div class="input-shell textarea-shell"><MapPin :size="15" /><textarea v-model.trim="form.address" maxlength="500" rows="2"></textarea></div>
                  </label>
                </div>
              </section>

              <section class="form-section">
                <header>
                  <span class="form-section-icon tone-blue"><Shield :size="17" /></span>
                  <div><h3>{{ t("users.roleAssignmentSection") }}</h3><p>{{ t("users.roleAssignmentHelp") }}</p></div>
                </header>
                <div class="form-grid">
                  <label>
                    <span>{{ t("users.role") }} <b>*</b></span>
                    <div class="input-shell select-shell" :class="{ readonly: isSelfEditing }">
                      <Shield :size="15" />
                      <select v-model="form.role" required :disabled="isSelfEditing">
                        <option v-for="option in roleOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                      </select>
                    </div>
                    <small v-if="isSelfEditing">{{ t("users.cannotChangeOwnRole") }}</small>
                  </label>

                  <label v-if="stationRequired" :class="{ 'full-width': !canChooseStation }">
                    <span>{{ t("users.station") }} <b>*</b></span>
                    <div class="input-shell select-shell" :class="{ readonly: !canChooseStation }">
                      <Building2 :size="15" />
                      <select
                        v-model.number="form.station_id"
                        required
                        :disabled="!canChooseStation || stationsLoading"
                      >
                        <option value="" disabled>{{ stationsLoading ? t("users.loadingStations") : t("users.selectStation") }}</option>
                        <option
                          v-for="item in stationOptions"
                          :key="item.station.id"
                          :value="item.station.id"
                          :disabled="item.station.is_active === false && Number(item.station.id) !== Number(editingUser?.station_id)"
                        >
                          {{ stationOptionLabel(item) }}{{ item.station.is_active === false ? ` · ${t("users.inactive")}` : "" }}
                        </option>
                      </select>
                    </div>
                    <small v-if="!canChooseStation">{{ t("users.stationLockedToOwn") }}</small>
                    <small v-else-if="stationsLoading">{{ t("users.loadingStations") }}</small>
                    <small v-else-if="stationOptions.length === 0" class="error-text">{{ t("users.noStations") }}</small>
                  </label>

                  <div v-if="selectedStationHasAnotherAdmin" class="replacement-warning full-width">
                    <AlertTriangle :size="17" />
                    <div>
                      <strong>{{ t("users.adminReplacementTitle") }}</strong>
                      <span>{{ t("users.adminReplacementHelp", { name: selectedStation.station.municipal_admin.name }) }}</span>
                    </div>
                  </div>

                  <label>
                    <span>{{ t("users.department") }}</span>
                    <div class="input-shell"><Building2 :size="15" /><input v-model.trim="form.department" maxlength="255" /></div>
                  </label>
                  <label>
                    <span>{{ t("users.position") }}</span>
                    <div class="input-shell"><BriefcaseBusiness :size="15" /><input v-model.trim="form.position" maxlength="255" /></div>
                  </label>
                  <label>
                    <span>{{ t("users.rank") }}</span>
                    <div class="input-shell"><BadgeCheck :size="15" /><input v-model.trim="form.rank" maxlength="80" /></div>
                  </label>
                  <label v-if="form.role === ROLES.BFP_PERSONNEL">
                    <span>{{ t("users.availability") }}</span>
                    <div class="input-shell select-shell">
                      <Activity :size="15" />
                      <select v-model="form.availability_status">
                        <option value="available">{{ t("users.available") }}</option>
                        <option value="assigned">{{ t("users.assigned") }}</option>
                        <option value="off_duty">{{ t("users.offDuty") }}</option>
                        <option value="leave">{{ t("users.leave") }}</option>
                        <option value="unavailable">{{ t("users.unavailable") }}</option>
                      </select>
                    </div>
                  </label>
                </div>
              </section>

              <section v-if="!editingUser" class="form-section">
                <header>
                  <span class="form-section-icon tone-orange"><KeyRound :size="17" /></span>
                  <div><h3>{{ t("users.initialAccess") }}</h3><p>{{ t("users.initialAccessHelp") }}</p></div>
                </header>
                <div class="form-grid">
                  <label>
                    <span>{{ t("users.tempPassword") }} <b>*</b></span>
                    <div class="input-shell">
                      <LockKeyhole :size="15" />
                      <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required minlength="8" autocomplete="new-password" />
                      <button class="password-toggle" type="button" :aria-label="t('users.togglePassword')" @click="showPassword = !showPassword">
                        <EyeOff v-if="showPassword" :size="15" /><Eye v-else :size="15" />
                      </button>
                    </div>
                  </label>
                  <label>
                    <span>{{ t("users.confirmPassword") }} <b>*</b></span>
                    <div class="input-shell">
                      <LockKeyhole :size="15" />
                      <input v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'" required minlength="8" autocomplete="new-password" />
                      <button class="password-toggle" type="button" :aria-label="t('users.togglePassword')" @click="showPasswordConfirmation = !showPasswordConfirmation">
                        <EyeOff v-if="showPasswordConfirmation" :size="15" /><Eye v-else :size="15" />
                      </button>
                    </div>
                  </label>
                  <div class="password-rules full-width">
                    <span :class="{ valid: passwordLengthValid }"><CheckCircle2 :size="13" />{{ t("users.passwordMin") }}</span>
                    <span :class="{ valid: passwordsMatch }"><CheckCircle2 :size="13" />{{ t("users.passwordMatch") }}</span>
                  </div>
                </div>
              </section>

              <section class="form-section status-section">
                <header>
                  <span class="form-section-icon tone-green"><Activity :size="17" /></span>
                  <div><h3>{{ t("users.accountStatusSection") }}</h3><p>{{ t("users.accountStatusHelp") }}</p></div>
                </header>
                <button
                  class="status-toggle"
                  type="button"
                  :class="{ on: form.is_active }"
                  :disabled="isSelfEditing"
                  :aria-pressed="form.is_active"
                  @click="form.is_active = !form.is_active"
                >
                  <span class="toggle-track"><i></i></span>
                  <span>
                    <strong>{{ form.is_active ? t("users.activeAccount") : t("users.inactiveAccount") }}</strong>
                    <small>{{ form.is_active ? t("users.activeAccountHelp") : t("users.inactiveAccountHelp") }}</small>
                  </span>
                </button>
                <p v-if="isSelfEditing" class="self-protection"><ShieldCheck :size="14" />{{ t("users.cannotDeactivateOwn") }}</p>
              </section>
            </div>

            <footer class="modal-footer">
              <span v-if="editingUser && !isDirty" class="no-change-note">{{ t("users.noChanges") }}</span>
              <div>
                <button class="secondary-button" type="button" :disabled="saving" @click="requestCloseModal">{{ t("users.cancel") }}</button>
                <button class="primary-button" type="submit" :disabled="saving">
                  <LoaderCircle v-if="saving" class="spinning" :size="15" />
                  <Save v-else :size="15" />
                  {{ saving ? t("users.saving") : editingUser ? t("users.saveChanges") : t("users.createAccount") }}
                </button>
              </div>
            </footer>
          </form>
        </div>
      </Teleport>

      <ConfirmationModal
        v-model="confirm.open"
        :title="confirm.title"
        :description="confirm.description"
        :variant="confirm.variant"
        :confirm-text="confirm.confirmText"
        :loading="confirm.loading"
        @confirm="handleConfirmation"
      />

      <NotificationModal
        v-model="notice.open"
        :variant="notice.variant"
        :title="notice.title"
        :message="notice.message"
      />
    </div>
  </AdminLayout>
</template>

<script setup>
import {
  computed,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  Activity,
  AlertTriangle,
  BadgeCheck,
  BriefcaseBusiness,
  Building2,
  CalendarDays,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  Clock3,
  ContactRound,
  Eye,
  EyeOff,
  Filter,
  KeyRound,
  ListFilter,
  LoaderCircle,
  LockKeyhole,
  Mail,
  MapPin,
  Pencil,
  Phone,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  Shield,
  ShieldCheck,
  UserCheck,
  UserCog,
  UserPlus,
  UserRound,
  UsersRound,
  UserX,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import { fetchStationReadiness } from "../services/operations";
import {
  createUser,
  fetchUsers,
  toggleUserActive,
  updateUser,
} from "../services/users";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "users.pageTitle": "Users & Role Management",
    "users.addAccount": "Add Account",
    "users.managementScope": "Authorized account management",
    "users.directoryTitle": "Account administration",
    "users.rolesYouCanAssign": "Roles you can assign",
    "users.summaryAria": "User management summary",
    "users.manageableAccounts": "Manageable accounts",
    "users.currentScope": "Within your authorized scope",
    "users.activeOnPage": "Active",
    "users.inactiveOnPage": "Inactive",
    "users.currentPage": "On the current page",
    "users.assignableRoles": "Assignable roles",
    "users.basedOnRole": "Based on your authority",
    "users.searchPlaceholder": "Search name, email, phone, department...",
    "users.searchAria": "Search manageable accounts",
    "users.clearSearch": "Clear search",
    "users.filterRole": "Filter by role",
    "users.filterStatus": "Filter by account status",
    "users.allRoles": "All roles",
    "users.allStatuses": "All statuses",
    "users.active": "Active",
    "users.inactive": "Inactive",
    "users.perPage": "Accounts per page",
    "users.apply": "Apply",
    "users.refresh": "Refresh accounts",
    "users.unappliedChanges": "Filters changed — apply to update the directory.",
    "users.resetFilters": "Reset filters",
    "users.accountDirectory": "Account directory",
    "users.directoryHeading": "Manage roles and operational access",
    "users.directoryHelp": "Review account identity, role assignment, station scope, status, and recent activity.",
    "users.refreshing": "Refreshing",
    "users.accountCount": "{count} account(s)",
    "users.account": "Account",
    "users.roleAssignment": "Role & assignment",
    "users.workProfile": "Work profile",
    "users.status": "Status",
    "users.activity": "Activity",
    "users.actions": "Actions",
    "users.noPosition": "No position recorded",
    "users.noDepartment": "No department recorded",
    "users.yourAccount": "Your account",
    "users.joined": "Joined",
    "users.editAccount": "Edit account",
    "users.deactivateAccount": "Deactivate account",
    "users.activateAccount": "Activate account",
    "users.assignment": "Assignment",
    "users.position": "Position",
    "users.lastLogin": "Last login",
    "users.joinedLabel": "Joined",
    "users.notAssigned": "Not assigned",
    "users.edit": "Edit",
    "users.deactivate": "Deactivate",
    "users.activate": "Activate",
    "users.loadFailed": "Unable to load accounts",
    "users.tryAgain": "Try again",
    "users.emptyTitle": "No manageable accounts found",
    "users.emptyFiltered": "No accounts match the applied search and filters.",
    "users.emptyScope": "There are no accounts available within your management scope.",
    "users.pageSummary": "Page {page} of {pages} · {total} accounts",
    "users.previous": "Previous",
    "users.next": "Next",
    "users.editEyebrow": "Account maintenance",
    "users.createEyebrow": "New managed account",
    "users.editAccountTitle": "Edit account",
    "users.createAccountTitle": "Create account",
    "users.minimumRoleHelp": "Assign only the minimum role and operational access required for this person's duties.",
    "users.close": "Close",
    "users.identityContact": "Identity & contact",
    "users.identityContactHelp": "Basic account identity and contact information.",
    "users.fullName": "Full name",
    "users.email": "Email",
    "users.emailLocked": "Login email cannot be changed from account management.",
    "users.phone": "Phone",
    "users.address": "Address",
    "users.roleAssignmentSection": "Role & operational assignment",
    "users.roleAssignmentHelp": "Choose the authorized role, station, and work details for this account.",
    "users.role": "Role",
    "users.cannotChangeOwnRole": "You cannot change your own role from this page.",
    "users.station": "Municipal/City BFP Station",
    "users.loadingStations": "Loading stations...",
    "users.selectStation": "Select an existing station",
    "users.stationLockedToOwn": "Personnel will remain assigned to your designated station.",
    "users.noStations": "No active station is available. Create or activate a station first.",
    "users.adminReplacementTitle": "Municipal administrator replacement",
    "users.adminReplacementHelp": "Saving this account will replace {name} as the station's designated Municipal/City BFP Administrator.",
    "users.department": "Department",
    "users.rank": "Rank",
    "users.availability": "Availability",
    "users.available": "Available",
    "users.assigned": "Assigned",
    "users.offDuty": "Off duty",
    "users.leave": "On leave",
    "users.unavailable": "Unavailable",
    "users.initialAccess": "Initial account access",
    "users.initialAccessHelp": "Create a temporary password for this new account. Existing passwords cannot be changed here.",
    "users.tempPassword": "Temporary password",
    "users.confirmPassword": "Confirm password",
    "users.togglePassword": "Show or hide password",
    "users.passwordMin": "At least 8 characters",
    "users.passwordMatch": "Passwords match",
    "users.accountStatusSection": "Account status",
    "users.accountStatusHelp": "Inactive accounts cannot continue using authenticated access.",
    "users.activeAccount": "Account is active",
    "users.activeAccountHelp": "The user can sign in when their credentials and role remain valid.",
    "users.inactiveAccount": "Account is inactive",
    "users.inactiveAccountHelp": "The account will be unable to continue authenticated access.",
    "users.cannotDeactivateOwn": "You cannot deactivate your own account.",
    "users.noChanges": "No unsaved changes",
    "users.cancel": "Cancel",
    "users.saving": "Saving...",
    "users.saveChanges": "Save changes",
    "users.createAccount": "Create account",
    "users.never": "Never",
    "users.accountSaved": "Account saved",
    "users.accountUpdatedHelp": "The account information was updated successfully.",
    "users.accountCreatedHelp": "The new managed account was created successfully.",
    "users.saveFailed": "Unable to save account",
    "users.loadAccountsFailed": "Unable to load user accounts.",
    "users.loadStationsFailed": "Unable to load BFP stations.",
    "users.invalidRole": "Select a valid account role before saving.",
    "users.stationRequired": "Select the Municipal/City BFP station for this account.",
    "users.passwordInvalid": "The temporary password must contain at least 8 characters and both password fields must match.",
    "users.validationTitle": "Check account details",
    "users.requiredFields": "Complete the required fields: {fields}.",
    "users.invalidEmail": "Enter a valid email address.",
    "users.invalidPhone": "Enter a valid contact number.",
    "users.roleMismatch": "The server returned a different account role than the one selected. The editor was kept open so the mismatch is not hidden.",
    "users.discardTitle": "Discard account changes?",
    "users.discardHelp": "Unsaved account changes will be lost.",
    "users.discard": "Discard changes",
    "users.deactivateTitle": "Deactivate account",
    "users.activateTitle": "Activate account",
    "users.deactivateHelp": "Deactivate {email}? Their current authentication tokens will be revoked.",
    "users.activateHelp": "Activate {email}? The account will be allowed to authenticate again.",
    "users.replaceAdminTitle": "Replace municipal administrator?",
    "users.replaceAdminHelp": "This will designate this account as the new Municipal/City BFP Administrator for {station} and replace {name}.",
    "users.replaceAdmin": "Replace administrator",
    "users.statusUpdated": "Account status updated",
    "users.statusUpdateFailed": "Unable to update account status",
    "users.systemScope": "System administrators manage technical and security administrator accounts only.",
    "users.provincialScope": "Provincial BFP administrators can create Provincial Operations Administrators, designate Municipal/City BFP Administrators, and manage BFP personnel within their province.",
    "users.municipalScope": "Municipal/City BFP administrators can manage BFP personnel assigned to their designated station.",
  },
  fil: {
    "users.pageTitle": "Users at Role Management",
    "users.addAccount": "Magdagdag ng Account",
    "users.managementScope": "Awtorisadong pamamahala ng account",
    "users.directoryTitle": "Pamamahala ng account",
    "users.rolesYouCanAssign": "Mga role na maaari mong italaga",
    "users.summaryAria": "Buod ng user management",
    "users.manageableAccounts": "Mapapamahalaang accounts",
    "users.currentScope": "Sa loob ng iyong awtorisadong scope",
    "users.activeOnPage": "Aktibo",
    "users.inactiveOnPage": "Inactive",
    "users.currentPage": "Sa kasalukuyang page",
    "users.assignableRoles": "Maaaring italagang roles",
    "users.basedOnRole": "Batay sa iyong awtoridad",
    "users.searchPlaceholder": "Hanapin ang pangalan, email, phone, department...",
    "users.searchAria": "Maghanap ng manageable accounts",
    "users.clearSearch": "Burahin ang search",
    "users.filterRole": "I-filter ayon sa role",
    "users.filterStatus": "I-filter ayon sa status",
    "users.allRoles": "Lahat ng role",
    "users.allStatuses": "Lahat ng status",
    "users.active": "Aktibo",
    "users.inactive": "Inactive",
    "users.perPage": "Accounts bawat page",
    "users.apply": "I-apply",
    "users.refresh": "I-refresh ang accounts",
    "users.unappliedChanges": "May binagong filters — i-apply para ma-update ang directory.",
    "users.resetFilters": "I-reset ang filters",
    "users.accountDirectory": "Account directory",
    "users.directoryHeading": "Pamahalaan ang roles at operational access",
    "users.directoryHelp": "Suriin ang identity, role, station assignment, status, at huling activity ng mga account.",
    "users.refreshing": "Nagre-refresh",
    "users.accountCount": "{count} account",
    "users.account": "Account",
    "users.roleAssignment": "Role at assignment",
    "users.workProfile": "Work profile",
    "users.status": "Status",
    "users.activity": "Activity",
    "users.actions": "Actions",
    "users.noPosition": "Walang naitalang position",
    "users.noDepartment": "Walang naitalang department",
    "users.yourAccount": "Iyong account",
    "users.joined": "Nagsimula",
    "users.editAccount": "I-edit ang account",
    "users.deactivateAccount": "I-deactivate ang account",
    "users.activateAccount": "I-activate ang account",
    "users.assignment": "Assignment",
    "users.position": "Position",
    "users.lastLogin": "Huling login",
    "users.joinedLabel": "Nagsimula",
    "users.notAssigned": "Walang assignment",
    "users.edit": "I-edit",
    "users.deactivate": "I-deactivate",
    "users.activate": "I-activate",
    "users.loadFailed": "Hindi ma-load ang accounts",
    "users.tryAgain": "Subukan muli",
    "users.emptyTitle": "Walang manageable accounts",
    "users.emptyFiltered": "Walang account na tumutugma sa kasalukuyang search at filters.",
    "users.emptyScope": "Walang account sa loob ng iyong management scope.",
    "users.pageSummary": "Page {page} ng {pages} · {total} accounts",
    "users.previous": "Nakaraan",
    "users.next": "Susunod",
    "users.editEyebrow": "Account maintenance",
    "users.createEyebrow": "Bagong managed account",
    "users.editAccountTitle": "I-edit ang account",
    "users.createAccountTitle": "Gumawa ng account",
    "users.minimumRoleHelp": "Italaga lamang ang pinakamababang role at operational access na kailangan sa tungkulin ng taong ito.",
    "users.close": "Isara",
    "users.identityContact": "Identity at contact",
    "users.identityContactHelp": "Pangunahing identity at contact information ng account.",
    "users.fullName": "Buong pangalan",
    "users.email": "Email",
    "users.emailLocked": "Hindi maaaring baguhin dito ang login email.",
    "users.phone": "Phone",
    "users.address": "Address",
    "users.roleAssignmentSection": "Role at operational assignment",
    "users.roleAssignmentHelp": "Piliin ang awtorisadong role, station, at work details para sa account.",
    "users.role": "Role",
    "users.cannotChangeOwnRole": "Hindi mo maaaring baguhin dito ang sarili mong role.",
    "users.station": "Municipal/City BFP Station",
    "users.loadingStations": "Nilo-load ang stations...",
    "users.selectStation": "Pumili ng kasalukuyang station",
    "users.stationLockedToOwn": "Mananatiling naka-assign ang personnel sa iyong designated station.",
    "users.noStations": "Walang aktibong station. Gumawa o mag-activate muna ng station.",
    "users.adminReplacementTitle": "Pagpapalit ng municipal administrator",
    "users.adminReplacementHelp": "Kapag sinave ito, papalitan si {name} bilang designated Municipal/City BFP Administrator ng station.",
    "users.department": "Department",
    "users.rank": "Rank",
    "users.availability": "Availability",
    "users.available": "Available",
    "users.assigned": "Assigned",
    "users.offDuty": "Off duty",
    "users.leave": "Naka-leave",
    "users.unavailable": "Unavailable",
    "users.initialAccess": "Paunang account access",
    "users.initialAccessHelp": "Gumawa ng temporary password para sa bagong account. Hindi mababago dito ang existing password.",
    "users.tempPassword": "Temporary password",
    "users.confirmPassword": "Kumpirmahin ang password",
    "users.togglePassword": "Ipakita o itago ang password",
    "users.passwordMin": "Hindi bababa sa 8 characters",
    "users.passwordMatch": "Magkapareho ang passwords",
    "users.accountStatusSection": "Account status",
    "users.accountStatusHelp": "Hindi makakapagpatuloy sa authenticated access ang inactive accounts.",
    "users.activeAccount": "Aktibo ang account",
    "users.activeAccountHelp": "Maaaring mag-sign in ang user kung valid pa ang credentials at role.",
    "users.inactiveAccount": "Inactive ang account",
    "users.inactiveAccountHelp": "Hindi makakapagpatuloy sa authenticated access ang account.",
    "users.cannotDeactivateOwn": "Hindi mo maaaring i-deactivate ang sarili mong account.",
    "users.noChanges": "Walang unsaved changes",
    "users.cancel": "Kanselahin",
    "users.saving": "Sine-save...",
    "users.saveChanges": "I-save ang changes",
    "users.createAccount": "Gumawa ng account",
    "users.never": "Hindi pa",
    "users.accountSaved": "Na-save ang account",
    "users.accountUpdatedHelp": "Matagumpay na na-update ang impormasyon ng account.",
    "users.accountCreatedHelp": "Matagumpay na nagawa ang bagong managed account.",
    "users.saveFailed": "Hindi ma-save ang account",
    "users.loadAccountsFailed": "Hindi ma-load ang user accounts.",
    "users.loadStationsFailed": "Hindi ma-load ang BFP stations.",
    "users.invalidRole": "Pumili ng wastong account role bago mag-save.",
    "users.stationRequired": "Piliin ang Municipal/City BFP station para sa account.",
    "users.passwordInvalid": "Dapat may hindi bababa sa 8 characters ang temporary password at magkapareho ang dalawang password field.",
    "users.validationTitle": "Suriin ang detalye ng account",
    "users.requiredFields": "Kumpletuhin ang mga kinakailangang field: {fields}.",
    "users.invalidEmail": "Maglagay ng wastong email address.",
    "users.invalidPhone": "Maglagay ng wastong contact number.",
    "users.roleMismatch": "Ibang account role ang ibinalik ng server kumpara sa napili. Nanatiling bukas ang editor para hindi maitago ang mismatch.",
    "users.discardTitle": "I-discard ang account changes?",
    "users.discardHelp": "Mawawala ang hindi pa nase-save na account changes.",
    "users.discard": "I-discard ang changes",
    "users.deactivateTitle": "I-deactivate ang account",
    "users.activateTitle": "I-activate ang account",
    "users.deactivateHelp": "I-deactivate ang {email}? Mare-revoke ang kasalukuyang authentication tokens nito.",
    "users.activateHelp": "I-activate ang {email}? Muli itong papayagang mag-authenticate.",
    "users.replaceAdminTitle": "Palitan ang municipal administrator?",
    "users.replaceAdminHelp": "Itatalaga ang account na ito bilang bagong Municipal/City BFP Administrator ng {station} at papalitan si {name}.",
    "users.replaceAdmin": "Palitan ang administrator",
    "users.statusUpdated": "Na-update ang account status",
    "users.statusUpdateFailed": "Hindi ma-update ang account status",
    "users.systemScope": "Ang System Administrators ay namamahala lamang ng technical at security administrator accounts.",
    "users.provincialScope": "Maaaring gumawa ang Provincial BFP Administrators ng Provincial Operations Administrators, magtalaga ng Municipal/City BFP Administrators, at mamahala ng BFP personnel sa kanilang probinsya.",
    "users.municipalScope": "Maaaring pamahalaan ng Municipal/City BFP Administrators ang BFP personnel na naka-assign sa kanilang designated station.",
  },
};

const { user, userRole } = useAuth();
const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

const currentUserId = computed(() => Number(user.value?.id || 0));
const loading = ref(false);
const saving = ref(false);
const users = ref([]);
const roleOptions = ref([]);
const stations = ref([]);
const stationsLoading = ref(false);
const stationsLoaded = ref(false);
const modalOpen = ref(false);
const editingUser = ref(null);
const modalError = ref("");
const loadError = ref("");
const showPassword = ref(false);
const showPasswordConfirmation = ref(false);
const formSnapshot = ref("");
const replacementAcknowledged = ref(false);
const updatingIds = ref(new Set());
let loadRequestId = 0;

const draftFilters = reactive({ search: "", role: "", status: "", per_page: 25 });
const appliedFilters = reactive({ search: "", role: "", status: "", per_page: 25, page: 1 });
const meta = reactive({ current_page: 1, last_page: 1, per_page: 25, total: 0 });

const form = reactive(emptyForm());

const confirm = reactive({
  open: false,
  action: "",
  title: "",
  description: "",
  variant: "warning",
  confirmText: "",
  loading: false,
});
const pendingAccount = ref(null);

const notice = reactive({ open: false, variant: "success", title: "", message: "" });

function emptyForm() {
  return {
    name: "",
    email: "",
    phone: "",
    address: "",
    department: "",
    position: "",
    rank: "",
    station_id: "",
    availability_status: "available",
    role: "",
    password: "",
    password_confirmation: "",
    is_active: true,
  };
}

const stationRequired = computed(() =>
  [ROLES.BFP_PERSONNEL, ROLES.MUNICIPAL_BFP_ADMINISTRATOR].includes(form.role),
);
const canChooseStation = computed(() => userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR);
const isSelfEditing = computed(() => Number(editingUser.value?.id || 0) === currentUserId.value);
const selectedStation = computed(() =>
  stationOptions.value.find((item) => Number(item.station.id) === Number(form.station_id))?.station ?? null,
);
const selectedStationHasAnotherAdmin = computed(() =>
  form.role === ROLES.MUNICIPAL_BFP_ADMINISTRATOR &&
  selectedStation.value?.municipal_admin &&
  Number(selectedStation.value.municipal_admin.id) !== Number(editingUser.value?.id || 0),
);

const stationOptions = computed(() => {
  const list = [...stations.value];
  const currentStation = editingUser.value?.station || user.value?.station || null;
  if (
    currentStation?.id &&
    !list.some((item) => Number(item.station?.id) === Number(currentStation.id))
  ) {
    list.unshift({ station: currentStation });
  }
  if (
    form.station_id &&
    !list.some((item) => Number(item.station?.id) === Number(form.station_id))
  ) {
    list.unshift({
      station: {
        id: Number(form.station_id),
        name: `Station #${form.station_id}`,
        municipality_city: null,
        is_active: true,
      },
    });
  }
  return list.filter((item) => item?.station?.id);
});

const pageStats = computed(() => ({
  active: users.value.filter((account) => account.is_active).length,
  inactive: users.value.filter((account) => !account.is_active).length,
}));
const hasAnyFilter = computed(() => Boolean(appliedFilters.search || appliedFilters.role || appliedFilters.status));
const hasUnappliedChanges = computed(() =>
  draftFilters.search !== appliedFilters.search ||
  draftFilters.role !== appliedFilters.role ||
  draftFilters.status !== appliedFilters.status ||
  Number(draftFilters.per_page) !== Number(appliedFilters.per_page),
);
const passwordLengthValid = computed(() => form.password.length >= 8);
const passwordsMatch = computed(() => Boolean(form.password) && form.password === form.password_confirmation);
const formSignature = computed(() => JSON.stringify({
  name: form.name.trim(),
  email: form.email.trim(),
  phone: form.phone.trim(),
  address: form.address.trim(),
  department: form.department.trim(),
  position: form.position.trim(),
  rank: form.rank.trim(),
  station_id: stationRequired.value ? Number(form.station_id || 0) : null,
  availability_status: form.role === ROLES.BFP_PERSONNEL ? form.availability_status : null,
  role: form.role,
  is_active: Boolean(form.is_active),
}));
const isDirty = computed(() => !editingUser.value || formSignature.value !== formSnapshot.value);

const accessDescription = computed(() => {
  if (userRole.value === ROLES.SYSTEM_ADMINISTRATOR) return t("users.systemScope");
  if (userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR) return t("users.provincialScope");
  return t("users.municipalScope");
});

async function loadUsers() {
  const requestId = ++loadRequestId;
  loading.value = true;
  loadError.value = "";
  try {
    const result = await fetchUsers({
      search: appliedFilters.search || undefined,
      role: appliedFilters.role || undefined,
      status: appliedFilters.status || undefined,
      page: appliedFilters.page,
      per_page: appliedFilters.per_page,
    });
    if (requestId !== loadRequestId) return;
    users.value = Array.isArray(result.users) ? result.users : [];
    roleOptions.value = Array.isArray(result.role_options) ? result.role_options : [];
    Object.assign(meta, result.meta || {});
  } catch (error) {
    if (requestId !== loadRequestId) return;
    loadError.value = apiError(error, t("users.loadAccountsFailed"));
  } finally {
    if (requestId === loadRequestId) loading.value = false;
  }
}

async function ensureStationsLoaded() {
  if (!canChooseStation.value || stationsLoaded.value || stationsLoading.value) return;
  stationsLoading.value = true;
  try {
    const result = await fetchStationReadiness({
      active_only: true,
      province: user.value?.province || undefined,
    });
    stations.value = (result.stations ?? []).filter((item) => item?.station);
    stationsLoaded.value = true;
  } catch (error) {
    showNotice("error", t("users.loadFailed"), apiError(error, t("users.loadStationsFailed")));
  } finally {
    stationsLoading.value = false;
  }
}

watch(
  () => form.role,
  async () => {
    replacementAcknowledged.value = false;
    if (!stationRequired.value) {
      form.station_id = "";
      return;
    }
    if (userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR) {
      form.station_id = Number(user.value?.station_id) || "";
      return;
    }
    await ensureStationsLoaded();
  },
);

function applyFilters() {
  Object.assign(appliedFilters, {
    search: draftFilters.search.trim(),
    role: draftFilters.role,
    status: draftFilters.status,
    per_page: Number(draftFilters.per_page) || 25,
    page: 1,
  });
  loadUsers();
}

function resetFilters() {
  Object.assign(draftFilters, { search: "", role: "", status: "", per_page: 25 });
  Object.assign(appliedFilters, { search: "", role: "", status: "", per_page: 25, page: 1 });
  loadUsers();
}

async function openCreate() {
  editingUser.value = null;
  replacementAcknowledged.value = false;
  showPassword.value = false;
  showPasswordConfirmation.value = false;
  const preferredRole = userRole.value === ROLES.PROVINCIAL_BFP_ADMINISTRATOR
    ? ROLES.MUNICIPAL_BFP_ADMINISTRATOR
    : userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR
      ? ROLES.BFP_PERSONNEL
      : ROLES.SYSTEM_ADMINISTRATOR;
  const defaultRole = roleOptions.value.find((option) => option.value === preferredRole)?.value ||
    roleOptions.value[0]?.value ||
    preferredRole;
  Object.assign(form, emptyForm(), {
    role: defaultRole,
    station_id: userRole.value === ROLES.MUNICIPAL_BFP_ADMINISTRATOR ? Number(user.value?.station_id) || "" : "",
  });
  modalError.value = "";
  formSnapshot.value = formSignature.value;
  modalOpen.value = true;
  if (stationRequired.value) await ensureStationsLoaded();
}

async function openEdit(account) {
  editingUser.value = account;
  replacementAcknowledged.value = false;
  showPassword.value = false;
  showPasswordConfirmation.value = false;
  Object.assign(form, emptyForm(), {
    name: account.name ?? "",
    email: account.email ?? "",
    phone: account.phone ?? "",
    address: account.address ?? "",
    department: account.department ?? "",
    position: account.position ?? "",
    rank: account.rank ?? "",
    station_id: account.station_id ? Number(account.station_id) : "",
    availability_status: account.availability_status || "available",
    role: account.role ?? roleOptions.value[0]?.value ?? "",
    is_active: Boolean(account.is_active),
  });
  modalError.value = "";
  formSnapshot.value = formSignature.value;
  modalOpen.value = true;
  if (stationRequired.value) await ensureStationsLoaded();
}

function requestCloseModal() {
  if (saving.value) return;
  if (editingUser.value && isDirty.value) {
    confirm.action = "discard";
    confirm.title = t("users.discardTitle");
    confirm.description = t("users.discardHelp");
    confirm.variant = "warning";
    confirm.confirmText = t("users.discard");
    confirm.loading = false;
    confirm.open = true;
    return;
  }
  closeModal();
}

function closeModal() {
  modalOpen.value = false;
  editingUser.value = null;
  replacementAcknowledged.value = false;
  modalError.value = "";
  Object.assign(form, emptyForm());
}

function requestSaveAccount() {
  modalError.value = "";
  const missingFields = [];
  if (!form.name.trim()) missingFields.push(t("users.fullName"));
  if (!form.email.trim()) missingFields.push(t("users.email"));
  if (!form.role) missingFields.push(t("users.role"));
  if (stationRequired.value && !form.station_id) missingFields.push(t("users.station"));
  if (!editingUser.value && !form.password) missingFields.push(t("users.tempPassword"));
  if (!editingUser.value && !form.password_confirmation) missingFields.push(t("users.confirmPassword"));
  if (missingFields.length) {
    showNotice(
      "warning",
      t("users.validationTitle"),
      t("users.requiredFields", { fields: missingFields.join(", ") }),
    );
    return;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
    showNotice("warning", t("users.validationTitle"), t("users.invalidEmail"));
    return;
  }
  if (form.phone.trim() && !/^[0-9+()\-\s]{7,20}$/.test(form.phone.trim())) {
    showNotice("warning", t("users.validationTitle"), t("users.invalidPhone"));
    return;
  }
  if (!roleOptions.value.some((option) => option.value === form.role)) {
    showNotice("warning", t("users.validationTitle"), t("users.invalidRole"));
    return;
  }
  if (stationRequired.value && !form.station_id) {
    showNotice("warning", t("users.validationTitle"), t("users.stationRequired"));
    return;
  }
  if (!editingUser.value && (!passwordLengthValid.value || !passwordsMatch.value)) {
    showNotice("warning", t("users.validationTitle"), t("users.passwordInvalid"));
    return;
  }
  if (selectedStationHasAnotherAdmin.value && !replacementAcknowledged.value) {
    confirm.action = "replace-admin";
    confirm.title = t("users.replaceAdminTitle");
    confirm.description = t("users.replaceAdminHelp", {
      station: selectedStation.value?.name || t("users.station"),
      name: selectedStation.value?.municipal_admin?.name || "—",
    });
    confirm.variant = "warning";
    confirm.confirmText = t("users.replaceAdmin");
    confirm.loading = false;
    confirm.open = true;
    return;
  }
  persistAccount();
}

async function persistAccount() {
  saving.value = true;
  modalError.value = "";
  const submittedRole = String(form.role || "");
  try {
    const payload = {
      name: form.name.trim(),
      phone: form.phone.trim() || null,
      address: form.address.trim() || null,
      department: form.department.trim() || null,
      position: form.position.trim() || null,
      rank: form.rank.trim() || null,
      station_id: stationRequired.value ? Number(form.station_id) : null,
      role: submittedRole,
      is_active: Boolean(form.is_active),
    };
    if (form.role === ROLES.BFP_PERSONNEL) payload.availability_status = form.availability_status;

    let result;
    const wasEditing = Boolean(editingUser.value);
    if (wasEditing) {
      result = await updateUser(editingUser.value.id, payload);
    } else {
      result = await createUser({
        ...payload,
        email: form.email.trim(),
        password: form.password,
        password_confirmation: form.password_confirmation,
      });
    }

    if (result.user?.role && result.user.role !== submittedRole) {
      showNotice("error", t("users.saveFailed"), t("users.roleMismatch"));
      return;
    }

    if (result.user) upsertLocalUser(result.user, { created: !wasEditing });
    closeModal();
    showNotice(
      "success",
      t("users.accountSaved"),
      wasEditing ? t("users.accountUpdatedHelp") : t("users.accountCreatedHelp"),
    );
  } catch (error) {
    const message = apiError(error, t("users.saveFailed"));
    modalError.value = message;
    showNotice("error", t("users.saveFailed"), message);
  } finally {
    saving.value = false;
  }
}

function upsertLocalUser(record, { created = false } = {}) {
  if (!record?.id) return;
  const index = users.value.findIndex((item) => Number(item.id) === Number(record.id));
  const matches = matchesAppliedFilters(record);

  if (index >= 0) {
    if (matches) {
      users.value.splice(index, 1, { ...users.value[index], ...record });
    } else {
      users.value.splice(index, 1);
      meta.total = Math.max(0, Number(meta.total || 0) - 1);
    }
  } else if (created && matches) {
    meta.total = Number(meta.total || 0) + 1;
    meta.last_page = Math.max(1, Math.ceil(meta.total / Number(meta.per_page || appliedFilters.per_page || 25)));
    if (meta.current_page === 1) {
      users.value = [record, ...users.value].slice(0, Number(meta.per_page || appliedFilters.per_page || 25));
    }
  }

  if (users.value.length === 0 && meta.current_page > 1) {
    appliedFilters.page = meta.current_page - 1;
    loadUsers();
  }
}

function matchesAppliedFilters(account) {
  if (appliedFilters.role && account.role !== appliedFilters.role) return false;
  if (appliedFilters.status === "active" && !account.is_active) return false;
  if (appliedFilters.status === "inactive" && account.is_active) return false;
  const term = appliedFilters.search.trim().toLowerCase();
  if (!term) return true;
  return [account.name, account.email, account.phone, account.department, account.position]
    .some((value) => String(value || "").toLowerCase().includes(term));
}

function openToggleConfirmation(account) {
  if (Number(account.id) === currentUserId.value) return;
  pendingAccount.value = account;
  confirm.action = "toggle";
  confirm.title = account.is_active ? t("users.deactivateTitle") : t("users.activateTitle");
  confirm.description = account.is_active
    ? t("users.deactivateHelp", { email: account.email })
    : t("users.activateHelp", { email: account.email });
  confirm.variant = account.is_active ? "danger" : "warning";
  confirm.confirmText = account.is_active ? t("users.deactivate") : t("users.activate");
  confirm.loading = false;
  confirm.open = true;
}

async function handleConfirmation({ close }) {
  if (confirm.action === "discard") {
    close();
    closeModal();
    return;
  }
  if (confirm.action === "replace-admin") {
    replacementAcknowledged.value = true;
    close();
    await persistAccount();
    return;
  }
  if (confirm.action !== "toggle" || !pendingAccount.value) return;

  const account = pendingAccount.value;
  confirm.loading = true;
  setUpdating(account.id, true);
  try {
    const result = await toggleUserActive(account.id);
    if (result.user) upsertLocalUser(result.user);
    close();
    showNotice("success", t("users.statusUpdated"), result.message || t("users.statusUpdated"));
  } catch (error) {
    showNotice("error", t("users.statusUpdateFailed"), apiError(error, t("users.statusUpdateFailed")));
  } finally {
    confirm.loading = false;
    setUpdating(account.id, false);
    pendingAccount.value = null;
  }
}

function changePage(page) {
  if (page < 1 || page > meta.last_page || page === meta.current_page) return;
  appliedFilters.page = page;
  loadUsers();
}

function setUpdating(id, value) {
  const next = new Set(updatingIds.value);
  if (value) next.add(Number(id));
  else next.delete(Number(id));
  updatingIds.value = next;
}
function isUpdating(id) {
  return updatingIds.value.has(Number(id));
}

function accountRoleLabel(account) {
  return account.role_label || roleOptions.value.find((option) => option.value === account.role)?.label || humanize(account.role);
}
function roleClass(role) {
  return String(role || "unknown").replace(/[^a-z0-9_-]/gi, "_");
}
function stationName(account) {
  if (account?.station?.name) return account.station.name;
  const found = stationOptions.value.find((item) => Number(item.station.id) === Number(account?.station_id));
  return found?.station?.name || (account?.station_id ? `Station #${account.station_id}` : t("users.notAssigned"));
}
function stationOptionLabel(item) {
  const station = item.station;
  return `${station.name}${station.municipality_city ? ` · ${station.municipality_city}` : ""}`;
}
function initials(name) {
  return String(name || "U").split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]?.toUpperCase()).join("") || "U";
}
function humanize(value) {
  return String(value || "").replace(/_/g, " ").replace(/\b\w/g, (char) => char.toUpperCase());
}
function number(value) {
  return new Intl.NumberFormat(locale.value).format(Number(value || 0));
}
function formatDate(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return new Intl.DateTimeFormat(locale.value, { year: "numeric", month: "long", day: "numeric" }).format(date);
}
function formatDateTime(value) {
  if (!value) return t("users.never");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("users.never");
  const datePart = new Intl.DateTimeFormat(locale.value, { year: "numeric", month: "long", day: "numeric" }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, { hour: "numeric", minute: "2-digit" }).format(date);
  return `${datePart}, ${timePart}`;
}
function showNotice(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}
function apiError(error, fallback) {
  const errors = error?.response?.data?.errors;
  if (errors) return Object.values(errors).flat().filter(Boolean)[0] || fallback;
  return error?.response?.data?.message || fallback;
}

function handleEscape(event) {
  if (event.key === "Escape" && modalOpen.value && !saving.value) requestCloseModal();
}

watch(modalOpen, (open) => {
  document.body.style.overflow = open ? "hidden" : "";
});

onMounted(() => {
  loadUsers();
  window.addEventListener("keydown", handleEscape);
});

onBeforeUnmount(() => {
  document.body.style.overflow = "";
  window.removeEventListener("keydown", handleEscape);
});
</script>

<style scoped>
.page {
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
}
.content {
  width: min(1500px, 100%);
  margin: 0 auto;
  padding: 1rem;
}
.eyebrow {
  display: block;
  color: var(--text-tertiary);
  font-size: var(--bfp-font-caption, .62rem);
  font-weight: 800;
  letter-spacing: .06em;
  text-transform: uppercase;
}
.scope-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: .7rem;
  align-items: center;
  padding: .8rem;
  border: 1px solid var(--border-light);
  border-left: 4px solid #dc2626;
  border-radius: .72rem;
  background: var(--bg-secondary);
}
.scope-icon,
.stat-icon,
.section-icon,
.state-icon,
.form-section-icon,
.modal-icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
}
.scope-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: .62rem;
  background: rgba(220, 38, 38, .09);
  color: #dc2626;
}
.scope-copy h1 {
  margin: .05rem 0 0;
  font-size: var(--bfp-font-subtitle, 1.05rem);
}
.scope-copy p {
  max-width: 900px;
  margin: .12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small, .74rem);
  line-height: 1.45;
}
.scope-meta {
  min-width: 120px;
  padding: .48rem .58rem;
  border: 1px solid var(--border-light);
  border-radius: .56rem;
  background: var(--bg-primary);
  text-align: right;
}
.scope-meta span,
.scope-meta strong { display: block; }
.scope-meta span { color: var(--text-tertiary); font-size: .57rem; }
.scope-meta strong { margin-top: .05rem; font-size: 1rem; }

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: .55rem;
  margin-top: .6rem;
}
.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: .5rem;
  align-items: center;
  min-width: 0;
  padding: .62rem;
  border: 1px solid var(--border-light);
  border-radius: .68rem;
  background: var(--bg-secondary);
}
.stat-icon { width: 2rem; height: 2rem; border-radius: .55rem; }
.stat-card span,.stat-card strong,.stat-card small { display: block; }
.stat-card > div > span { color: var(--text-secondary); font-size: .58rem; font-weight: 720; }
.stat-card strong { margin-top: .04rem; font-size: 1.08rem; line-height: 1; }
.stat-card small { margin-top: .07rem; color: var(--text-tertiary); font-size: .5rem; }
.tone-red { background: rgba(220,38,38,.09); color:#dc2626; }
.tone-green { background: rgba(22,163,74,.09); color:#16a34a; }
.tone-blue { background: rgba(37,99,235,.09); color:#2563eb; }
.tone-orange { background: rgba(234,88,12,.09); color:#ea580c; }
.tone-slate { background: rgba(100,116,139,.1); color:#64748b; }

.filter-card {
  display: grid;
  grid-template-columns: minmax(240px, 1.35fr) minmax(160px, .6fr) minmax(140px, .5fr) 92px auto auto;
  gap: .42rem;
  align-items: center;
  margin-top: .6rem;
  padding: .52rem;
  border: 1px solid var(--border-light);
  border-radius: .68rem;
  background: var(--bg-secondary);
}
.search-control,
.select-control {
  display: flex;
  min-width: 0;
  min-height: 2.2rem;
  align-items: center;
  gap: .3rem;
  padding: 0 .5rem;
  border: 1px solid var(--border-light);
  border-radius: .5rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}
.search-control:focus-within,
.select-control:focus-within,
.input-shell:focus-within {
  border-color: rgba(220,38,38,.55);
  box-shadow: 0 0 0 3px rgba(220,38,38,.08);
}
.search-control input,
.select-control select {
  width: 100%;
  min-width: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small, .72rem);
}
.select-control select option,
.input-shell select option { color: var(--text-primary); background: var(--bg-secondary); }
.clear-search,
.password-toggle {
  display: grid;
  width: 1.6rem;
  height: 1.6rem;
  place-items: center;
  flex: 0 0 auto;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}
.filter-button,
.header-action,
.primary-button,
.secondary-button,
.page-button,
.icon-button,
.modal-close,
.reset-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: .28rem;
  border: 1px solid var(--border-light);
  border-radius: .5rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small, .7rem);
  font-weight: 730;
  cursor: pointer;
  transition: transform .18s ease, background .18s ease, border-color .18s ease, color .18s ease;
}
.filter-button { min-height: 2.2rem; padding: .38rem .58rem; }
.filter-button.icon-only { width: 2.2rem; padding: 0; }
.header-action { min-height: 2rem; padding: .32rem .62rem; }
.primary-action,
.primary-button {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
}
.primary-action:hover,
.primary-button:hover { background: #b91c1c; border-color:#b91c1c; }
.filter-button:hover,
.secondary-button:hover,
.page-button:hover,
.icon-button:hover { background: var(--bg-primary); }
button:disabled { opacity: .5; cursor: not-allowed; transform: none !important; }
.filter-footer {
  display: flex;
  grid-column: 1 / -1;
  align-items: center;
  justify-content: space-between;
  min-height: 1.2rem;
}
.pending-note {
  display: inline-flex;
  align-items: center;
  gap: .2rem;
  color: #d97706;
  font-size: .54rem;
}
.reset-link {
  min-height: auto;
  padding: .12rem .25rem;
  border: 0;
  background: transparent;
  color: #dc2626;
  font-size: .54rem;
}

.directory-card {
  position: relative;
  overflow: hidden;
  margin-top: .6rem;
  border: 1px solid var(--border-light);
  border-radius: .72rem;
  background: var(--bg-secondary);
}
.directory-card.refreshing::before {
  content: "";
  position: absolute;
  z-index: 4;
  top: 0;
  left: -30%;
  width: 30%;
  height: 2px;
  background: #dc2626;
  animation: loading-bar 1s linear infinite;
}
.directory-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .65rem;
  padding: .62rem .7rem;
  border-bottom: 1px solid var(--border-light);
}
.directory-title { display: flex; align-items: center; gap: .45rem; min-width: 0; }
.section-icon { width: 2rem; height: 2rem; border-radius: .56rem; }
.directory-title h2 { margin: .03rem 0 0; font-size: var(--bfp-font-section, .9rem); }
.directory-title p { margin: .05rem 0 0; color: var(--text-secondary); font-size: .55rem; }
.directory-meta { display: flex; align-items: center; gap: .3rem; }
.refresh-chip,
.count-chip {
  display: inline-flex;
  min-height: 1.55rem;
  align-items: center;
  gap: .2rem;
  padding: .15rem .4rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: .52rem;
  font-weight: 700;
}
.data-table { width: 100%; border-collapse: collapse; }
.data-table th,
.data-table td { padding: .58rem .62rem; border-bottom: 1px solid var(--border-light); text-align: left; vertical-align: middle; }
.data-table th {
  background: var(--bg-primary);
  color: var(--text-tertiary);
  font-size: .52rem;
  font-weight: 800;
  letter-spacing: .04em;
  text-transform: uppercase;
}
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table tbody tr:hover { background: rgba(220,38,38,.025); }
.identity-cell { display: grid; grid-template-columns: auto minmax(0,1fr); gap: .42rem; align-items: center; min-width: 0; }
.avatar {
  display: grid;
  width: 2.15rem;
  height: 2.15rem;
  place-items: center;
  border-radius: .6rem;
  background: rgba(220,38,38,.09);
  color: #dc2626;
  font-size: .57rem;
  font-weight: 850;
}
.identity-cell strong,
.identity-cell small,
.profile-main,
.activity-line { display: flex; align-items: center; gap: .18rem; }
.identity-cell strong { color: var(--text-primary); font-size: .62rem; }
.identity-cell small { margin-top: .05rem; color: var(--text-tertiary); font-size: .51rem; }
.profile-main { font-size: .58rem; }
.data-table td > small { display: block; margin-top: .08rem; color: var(--text-tertiary); font-size: .5rem; }
.role-badge,
.status-badge,
.self-tag {
  display: inline-flex;
  align-items: center;
  gap: .18rem;
  min-height: 1.35rem;
  padding: .08rem .34rem;
  border-radius: 999px;
  font-size: .49rem;
  font-weight: 800;
  white-space: nowrap;
}
.role-badge.bfp_personnel { background:rgba(234,88,12,.1); color:#ea580c; }
.role-badge.municipal_bfp_administrator,
.role-badge.bfp_administrator,
.role-badge.provincial_bfp_administrator { background:rgba(220,38,38,.1); color:#dc2626; }
.role-badge.provincial_operations_admin { background:rgba(37,99,235,.1); color:#2563eb; }
.role-badge.system_administrator { background:rgba(124,58,237,.1); color:#7c3aed; }
.status-badge.active { background:rgba(22,163,74,.1); color:#15803d; }
.status-badge.inactive { background:rgba(100,116,139,.12); color:#64748b; }
.status-dot { width:.38rem; height:.38rem; border-radius:50%; background:currentColor; }
.self-tag { margin-top: .15rem; background:rgba(37,99,235,.08); color:#2563eb; }
.assignment-line,
.activity-line { display:flex !important; align-items:center; gap:.16rem; }
.row-actions { display: flex; gap: .28rem; justify-content: flex-end; }
.icon-button { width: 1.9rem; height: 1.9rem; padding: 0; }
.icon-button.danger,.secondary-button.danger { color:#dc2626; }
.icon-button.success,.secondary-button.success { color:#16a34a; }
.actions-column { text-align: right !important; }
.mobile-directory { display:none; }

.pagination-row {
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:.5rem;
  padding:.5rem .65rem;
  border-top:1px solid var(--border-light);
  color:var(--text-secondary);
  font-size:.55rem;
}
.pagination-row > div { display:flex; gap:.3rem; }
.page-button { min-height:1.85rem; padding:.28rem .45rem; }

.state-panel {
  display:grid;
  min-height:260px;
  place-items:center;
  align-content:center;
  padding:1rem;
  text-align:center;
}
.state-icon { width:2.7rem; height:2.7rem; border-radius:.72rem; }
.state-panel h3 { margin:.4rem 0 0; font-size:var(--bfp-font-section,.9rem); }
.state-panel p { max-width:520px; margin:.12rem 0 .5rem; color:var(--text-secondary); font-size:.6rem; }
.secondary-button { min-height:2rem; padding:.32rem .55rem; }

.skeleton-list { display:grid; }
.skeleton-row { display:grid; grid-template-columns:auto minmax(180px,1fr) minmax(150px,.7fr) minmax(150px,.7fr) 80px 100px; gap:.5rem; align-items:center; padding:.65rem; border-bottom:1px solid var(--border-light); }
.skeleton { position:relative; display:block; overflow:hidden; border-radius:.32rem; background:var(--bg-tertiary); }
.skeleton::after { content:""; position:absolute; inset:0; transform:translateX(-100%); background:linear-gradient(90deg,transparent,rgba(148,163,184,.16),transparent); animation:shimmer 1.15s infinite; }
.avatar-skeleton { width:2.15rem; height:2.15rem; border-radius:.6rem; }
.line { height:.48rem; }
.line.wide { width:72%; }
.line.short { width:48%; margin-top:.22rem; }
.line.medium { width:68%; }
.pill-skeleton { width:4.5rem; height:1.25rem; border-radius:999px; }

.modal-backdrop {
  position:fixed;
  inset:0;
  z-index:1300;
  display:grid;
  place-items:center;
  padding:1rem;
  background:rgba(2,6,23,.62);
  backdrop-filter:blur(3px);
}
.account-modal {
  display:flex;
  width:min(860px,100%);
  max-height:min(92dvh,920px);
  flex-direction:column;
  overflow:hidden;
  border:1px solid var(--border-light);
  border-radius:.85rem;
  background:var(--bg-secondary);
  box-shadow:0 28px 80px rgba(0,0,0,.3);
}
.modal-header {
  display:flex;
  flex:0 0 auto;
  align-items:center;
  justify-content:space-between;
  gap:.7rem;
  padding:.72rem .8rem;
  border-bottom:1px solid var(--border-light);
  background:linear-gradient(180deg,rgba(220,38,38,.05),transparent),var(--bg-secondary);
}
.modal-title-wrap { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.48rem; align-items:center; min-width:0; }
.modal-icon { width:2.2rem; height:2.2rem; border-radius:.62rem; background:rgba(220,38,38,.1); color:#dc2626; }
.modal-header h2 { margin:.03rem 0 0; font-size:var(--bfp-font-subtitle,1rem); }
.modal-header p { margin:.06rem 0 0; color:var(--text-secondary); font-size:.56rem; }
.modal-close { width:2rem; height:2rem; padding:0; }
.modal-body { min-height:0; overflow-y:auto; overscroll-behavior:contain; padding:.65rem; }
.modal-error { display:flex; gap:.3rem; align-items:flex-start; margin-bottom:.5rem; padding:.45rem .5rem; border:1px solid rgba(220,38,38,.18); border-radius:.52rem; background:rgba(220,38,38,.07); color:#dc2626; font-size:.57rem; }
.form-section { margin-bottom:.55rem; overflow:hidden; border:1px solid var(--border-light); border-radius:.68rem; background:var(--bg-primary); }
.form-section > header { display:flex; align-items:center; gap:.38rem; padding:.5rem .56rem; border-bottom:1px solid var(--border-light); background:var(--bg-secondary); }
.form-section-icon { width:1.9rem; height:1.9rem; border-radius:.52rem; }
.form-section h3 { margin:0; font-size:var(--bfp-font-section,.82rem); }
.form-section header p { margin:.04rem 0 0; color:var(--text-secondary); font-size:.52rem; }
.form-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; padding:.55rem; }
.form-grid label { min-width:0; color:var(--text-primary); font-size:.57rem; font-weight:720; }
.form-grid label > span { display:block; margin-bottom:.23rem; }
.form-grid label > span b { color:#dc2626; }
.input-shell {
  display:flex;
  min-height:2.15rem;
  align-items:center;
  gap:.3rem;
  padding:0 .48rem;
  border:1px solid var(--border-light);
  border-radius:.5rem;
  background:var(--bg-secondary);
  color:var(--text-tertiary);
}
.input-shell.readonly { background:var(--bg-tertiary); }
.input-shell input,
.input-shell select,
.input-shell textarea {
  width:100%;
  min-width:0;
  border:0;
  outline:0;
  background:transparent;
  color:var(--text-primary);
  font:inherit;
  font-size:var(--bfp-font-small,.7rem);
}
.input-shell input:read-only { color:var(--text-secondary); }
.textarea-shell { align-items:flex-start; padding-top:.45rem; }
.textarea-shell textarea { min-height:3.2rem; resize:vertical; }
.form-grid label > small { display:block; margin-top:.2rem; color:var(--text-tertiary); font-size:.5rem; font-weight:500; }
.full-width { grid-column:1/-1; }
.error-text { color:#dc2626 !important; }
.replacement-warning {
  display:grid;
  grid-template-columns:auto minmax(0,1fr);
  gap:.35rem;
  padding:.48rem;
  border:1px solid rgba(217,119,6,.22);
  border-radius:.52rem;
  background:rgba(217,119,6,.07);
  color:#b45309;
}
.replacement-warning strong,.replacement-warning span { display:block; }
.replacement-warning strong { font-size:.58rem; }
.replacement-warning span { margin-top:.05rem; font-size:.52rem; line-height:1.4; }
.password-rules { display:flex; flex-wrap:wrap; gap:.3rem; }
.password-rules span { display:inline-flex; align-items:center; gap:.16rem; padding:.18rem .32rem; border-radius:999px; background:var(--bg-secondary); color:var(--text-tertiary); font-size:.5rem; }
.password-rules span.valid { background:rgba(22,163,74,.08); color:#15803d; }
.status-section { padding-bottom:.52rem; }
.status-toggle {
  display:grid;
  width:calc(100% - 1.1rem);
  grid-template-columns:auto minmax(0,1fr);
  gap:.48rem;
  align-items:center;
  margin:.55rem;
  padding:.5rem;
  border:1px solid var(--border-light);
  border-radius:.56rem;
  background:var(--bg-secondary);
  color:var(--text-primary);
  font:inherit;
  text-align:left;
  cursor:pointer;
}
.toggle-track { position:relative; width:2.15rem; height:1.2rem; border-radius:999px; background:#94a3b8; transition:background .2s ease; }
.toggle-track i { position:absolute; top:.16rem; left:.17rem; width:.88rem; height:.88rem; border-radius:50%; background:#fff; box-shadow:0 1px 4px rgba(0,0,0,.2); transition:transform .2s ease; }
.status-toggle.on .toggle-track { background:#16a34a; }
.status-toggle.on .toggle-track i { transform:translateX(.92rem); }
.status-toggle strong,.status-toggle small { display:block; }
.status-toggle strong { font-size:.59rem; }
.status-toggle small { margin-top:.05rem; color:var(--text-tertiary); font-size:.5rem; }
.self-protection { display:flex; align-items:center; gap:.2rem; margin:0 .55rem; color:#2563eb; font-size:.51rem; }
.modal-footer {
  display:flex;
  flex:0 0 auto;
  align-items:center;
  justify-content:space-between;
  gap:.6rem;
  padding:.58rem .7rem;
  border-top:1px solid var(--border-light);
  background:var(--bg-secondary);
}
.modal-footer > div { display:flex; gap:.35rem; }
.primary-button { min-height:2rem; padding:.32rem .62rem; }
.no-change-note { color:var(--text-tertiary); font-size:.52rem; }

.compact-ui .content { padding-top:.7rem; }
.compact-ui .scope-card,
.compact-ui .stat-card,
.compact-ui .filter-card,
.compact-ui .directory-head,
.compact-ui .data-table th,
.compact-ui .data-table td { padding-top:.42rem; padding-bottom:.42rem; }
.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after { animation-duration:.001ms !important; animation-iteration-count:1 !important; transition-duration:.001ms !important; scroll-behavior:auto !important; }
.spinning { animation:spin .8s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }
@keyframes shimmer { to { transform:translateX(100%); } }
@keyframes loading-bar { 0% { left:-30%; } 100% { left:100%; } }

@media (max-width:1180px) {
  .filter-card { grid-template-columns:minmax(220px,1.25fr) repeat(2,minmax(140px,.55fr)) 90px auto auto; }
  .data-table th:nth-child(3),.data-table td:nth-child(3) { display:none; }
}
@media (max-width:900px) {
  .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .filter-card { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .search-control { grid-column:1/-1; }
  .per-page-control { display:none; }
  .filter-footer { grid-column:1/-1; }
  .desktop-directory { display:none; }
  .mobile-directory { display:grid; gap:.45rem; padding:.5rem; }
  .user-card { overflow:hidden; border:1px solid var(--border-light); border-radius:.62rem; background:var(--bg-primary); }
  .user-card-head { display:flex; align-items:center; justify-content:space-between; gap:.4rem; padding:.5rem; border-bottom:1px solid var(--border-light); }
  .mobile-role-row { display:flex; flex-wrap:wrap; align-items:center; gap:.28rem; padding:.4rem .5rem 0; }
  .mobile-info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.3rem; padding:.45rem .5rem; }
  .mobile-info-grid > div { min-width:0; padding:.36rem; border-radius:.48rem; background:var(--bg-secondary); }
  .mobile-info-grid span,.mobile-info-grid strong { display:block; }
  .mobile-info-grid span { display:flex; align-items:center; gap:.15rem; color:var(--text-tertiary); font-size:.49rem; text-transform:uppercase; }
  .mobile-info-grid strong { overflow-wrap:anywhere; margin-top:.07rem; font-size:.55rem; }
  .user-card-actions { display:flex; justify-content:flex-end; gap:.3rem; padding:.42rem .5rem; border-top:1px solid var(--border-light); }
  .scope-card { grid-template-columns:auto minmax(0,1fr); }
  .scope-meta { grid-column:1/-1; text-align:left; }
}
@media (max-width:640px) {
  .content { padding:.52rem; }
  .header-action { width:36px; min-width:36px; height:36px; min-height:36px; padding:0; }
  .header-action span { display:none; }
  .scope-card { padding:.56rem; }
  .scope-copy p { display:none; }
  .stats-grid { gap:.32rem; margin-top:.42rem; }
  .stat-card { padding:.4rem; }
  .stat-icon { width:1.82rem; height:1.82rem; }
  .filter-card { grid-template-columns:1fr; margin-top:.42rem; padding:.4rem; }
  .search-control,.filter-card > * { grid-column:1; }
  .filter-button:not(.icon-only) { width:100%; }
  .filter-button.icon-only { display:none; }
  .directory-card { margin-top:.42rem; }
  .directory-head { align-items:flex-start; padding:.5rem; }
  .directory-title p { display:none; }
  .directory-meta .refresh-chip { display:none; }
  .mobile-directory { padding:.4rem; }
  .pagination-row { align-items:flex-start; flex-direction:column; }
  .pagination-row > div { width:100%; justify-content:space-between; }
  .modal-backdrop { display:block; padding:0; background:var(--bg-secondary); backdrop-filter:none; }
  .account-modal { width:100%; height:100dvh; max-height:none; border:0; border-radius:0; box-shadow:none; }
  .modal-header { padding-top:max(.68rem,env(safe-area-inset-top)); padding-left:max(.58rem,env(safe-area-inset-left)); padding-right:max(.58rem,env(safe-area-inset-right)); }
  .modal-header p { display:none; }
  .modal-body { padding:.48rem; }
  .form-grid { grid-template-columns:1fr; padding:.45rem; }
  .full-width { grid-column:auto; }
  .modal-footer { padding-bottom:max(.6rem,env(safe-area-inset-bottom)); }
  .no-change-note { display:none; }
  .modal-footer > div { width:100%; }
  .modal-footer .secondary-button,.modal-footer .primary-button { flex:1 1 0; }
}
@media (max-width:430px) {
  .mobile-info-grid { grid-template-columns:1fr 1fr; }
  .user-card-head { align-items:flex-start; }
  .identity-cell { gap:.32rem; }
  .avatar { width:2rem; height:2rem; }
  .page-button span { display:none; }
}
</style>
