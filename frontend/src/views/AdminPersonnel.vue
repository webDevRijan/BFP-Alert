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
        :title="t('personnel.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            v-if="canPotentiallyManage"
            class="action-btn header-action primary-action"
            type="button"
            :disabled="!canManage"
            :title="
              canManage
                ? t('personnel.addPersonnel')
                : t('personnel.selectStationFirst')
            "
            @click="openCreate"
          >
            <UserPlus :size="16" />
            <span>{{ t("personnel.addPersonnel") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <span class="intro-icon">
            <UsersRound :size="22" />
          </span>

          <div class="intro-copy">
            <span class="eyebrow">{{ t("personnel.eyebrow") }}</span>
            <h1>{{ t("personnel.title") }}</h1>
            <p>{{ t("personnel.help") }}</p>
          </div>

          <div class="station-context">
            <MapPin :size="15" />
            <div>
              <span>{{ t("personnel.currentStation") }}</span>
              <strong>
                {{
                  selectedStation?.station.name ||
                  t("personnel.noStationSelected")
                }}
              </strong>
            </div>
          </div>
        </section>

        <section class="controls-card">
          <label class="select-control station-select">
            <Building2 :size="15" />
            <select
              v-model.number="stationId"
              :disabled="isStationLocked"
              :aria-label="t('personnel.stationFilterAria')"
              @change="handleStationChange"
            >
              <option :value="0">
                {{ t("personnel.selectStation") }}
              </option>
              <option
                v-for="item in stations"
                :key="item.station.id"
                :value="item.station.id"
              >
                {{ item.station.name }}
              </option>
            </select>
          </label>

          <label class="search-control">
            <Search :size="15" />
            <input
              v-model.trim="search"
              type="search"
              :placeholder="t('personnel.searchPlaceholder')"
              :aria-label="t('personnel.searchAria')"
            />
            <button
              v-if="search"
              class="clear-search"
              type="button"
              :aria-label="t('common.clear')"
              @click="search = ''"
            >
              <X :size="13" />
            </button>
          </label>

          <label class="select-control">
            <Activity :size="15" />
            <select
              v-model="availability"
              :aria-label="t('personnel.availabilityFilterAria')"
            >
              <option value="">
                {{ t("personnel.allAvailability") }}
              </option>
              <option value="available">
                {{ t("availability.available") }}
              </option>
              <option value="assigned">
                {{ t("availability.assigned") }}
              </option>
              <option value="off_duty">
                {{ t("availability.off_duty") }}
              </option>
              <option value="leave">
                {{ t("availability.leave") }}
              </option>
              <option value="unavailable">
                {{ t("availability.unavailable") }}
              </option>
            </select>
          </label>

          <label class="select-control">
            <ShieldCheck :size="15" />
            <select
              v-model="accountFilter"
              :aria-label="t('personnel.accountFilterAria')"
            >
              <option value="">
                {{ t("personnel.allAccounts") }}
              </option>
              <option value="active">
                {{ t("account.active") }}
              </option>
              <option value="inactive">
                {{ t("account.inactive") }}
              </option>
            </select>
          </label>

          <button
            class="ghost refresh-control"
            type="button"
            :disabled="!stationId || loading"
            @click="loadPersonnel({ force: true })"
          >
            <RefreshCw
              :size="15"
              :class="{ spinning: loading }"
            />
            <span>
              {{
                loading
                  ? t("personnel.refreshing")
                  : t("personnel.refresh")
              }}
            </span>
          </button>
        </section>

        <section
          class="stats-grid"
          :aria-label="t('personnel.statsAria')"
        >
          <article class="stat-card">
            <span class="stat-icon tone-blue">
              <UsersRound :size="18" />
            </span>
            <div>
              <span>{{ t("personnel.totalPersonnel") }}</span>
              <strong>{{ stats.total }}</strong>
              <small>{{ t("personnel.totalHelp") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-green">
              <UserCheck :size="18" />
            </span>
            <div>
              <span>{{ t("personnel.available") }}</span>
              <strong>{{ stats.available }}</strong>
              <small>{{ t("personnel.availableHelp") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-orange">
              <Siren :size="18" />
            </span>
            <div>
              <span>{{ t("personnel.assigned") }}</span>
              <strong>{{ stats.assigned }}</strong>
              <small>{{ t("personnel.assignedHelp") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-red">
              <UserX :size="18" />
            </span>
            <div>
              <span>{{ t("personnel.inactive") }}</span>
              <strong>{{ stats.inactive }}</strong>
              <small>{{ t("personnel.inactiveHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="roster-card">
          <header class="roster-head">
            <div class="roster-title">
              <span class="section-icon tone-purple">
                <ClipboardList :size="17" />
              </span>

              <div>
                <span class="eyebrow">
                  {{ t("personnel.rosterEyebrow") }}
                </span>
                <h2>
                  {{
                    selectedStation?.station.name ||
                    t("personnel.chooseStation")
                  }}
                </h2>
                <p>
                  {{
                    selectedStation
                      ? stationSubtitle
                      : t("personnel.chooseStationHelp")
                  }}
                </p>
              </div>
            </div>

            <span v-if="stationId" class="count-chip">
              {{
                t(
                  filteredPersonnel.length === 1
                    ? "personnel.resultOne"
                    : "personnel.results",
                  { count: filteredPersonnel.length },
                )
              }}
            </span>
          </header>

          <div
            v-if="!stationId && !stationsLoading"
            class="state-panel"
          >
            <span class="state-icon tone-blue">
              <Building2 :size="28" />
            </span>
            <h3>{{ t("personnel.selectStationTitle") }}</h3>
            <p>{{ t("personnel.selectStationHelp") }}</p>
          </div>

          <div
            v-else-if="stationsLoading || loading"
            class="loading-list"
          >
            <article
              v-for="n in 7"
              :key="`personnel-loading-${n}`"
              class="loading-row"
            >
              <span class="skeleton avatar-skeleton"></span>
              <div class="loading-copy">
                <span class="skeleton line name-skeleton"></span>
                <span class="skeleton line meta-skeleton"></span>
              </div>
              <span class="skeleton pill-skeleton"></span>
              <span class="skeleton pill-skeleton"></span>
            </article>
          </div>

          <template v-else-if="filteredPersonnel.length">
            <div class="desktop-roster">
              <table>
                <thead>
                  <tr>
                    <th>{{ t("personnel.personnel") }}</th>
                    <th>{{ t("personnel.rankPosition") }}</th>
                    <th>{{ t("personnel.contact") }}</th>
                    <th>{{ t("personnel.operationalStatus") }}</th>
                    <th>{{ t("personnel.account") }}</th>
                    <th class="actions-column">
                      {{ t("personnel.actions") }}
                    </th>
                  </tr>
                </thead>

                <tbody>
                  <tr
                    v-for="person in filteredPersonnel"
                    :key="person.id"
                  >
                    <td>
                      <div class="person-cell">
                        <span class="avatar">
                          {{ initials(person.name) }}
                        </span>
                        <div>
                          <strong>{{ person.name }}</strong>
                          <small>{{ personnelRoleLabel(person.role) }}</small>
                        </div>
                      </div>
                    </td>

                    <td>
                      <strong>{{ person.rank || "—" }}</strong>
                      <small>
                        {{
                          person.position ||
                          t("personnel.noPosition")
                        }}
                      </small>
                    </td>

                    <td>
                      <span class="contact-line">
                        <Mail :size="12" />
                        {{ person.email || t("common.notAvailable") }}
                      </span>
                      <span class="contact-line">
                        <Phone :size="12" />
                        {{ person.phone || t("common.notAvailable") }}
                      </span>
                    </td>

                    <td>
                      <select
                        v-if="canManage"
                        class="status-select"
                        :value="person.availability_status"
                        :disabled="isUpdating(person.id)"
                        @change="
                          changeAvailability(
                            person,
                            $event.target.value,
                            $event,
                          )
                        "
                      >
                        <option value="available">
                          {{ t("availability.available") }}
                        </option>
                        <option value="assigned">
                          {{ t("availability.assigned") }}
                        </option>
                        <option value="off_duty">
                          {{ t("availability.off_duty") }}
                        </option>
                        <option value="leave">
                          {{ t("availability.leave") }}
                        </option>
                        <option value="unavailable">
                          {{ t("availability.unavailable") }}
                        </option>
                      </select>

                      <span
                        v-else
                        class="status-pill"
                        :class="`availability-${person.availability_status}`"
                      >
                        {{
                          availabilityLabel(
                            person.availability_status,
                          )
                        }}
                      </span>
                    </td>

                    <td>
                      <span
                        class="status-pill"
                        :class="
                          person.is_active
                            ? 'account-active'
                            : 'account-inactive'
                        "
                      >
                        {{
                          person.is_active
                            ? t("account.active")
                            : t("account.inactive")
                        }}
                      </span>
                    </td>

                    <td class="actions-column">
                      <button
                        v-if="canManage"
                        class="icon-button"
                        type="button"
                        :title="t('personnel.editPersonnel')"
                        :aria-label="t('personnel.editPersonnel')"
                        @click="edit(person)"
                      >
                        <Pencil :size="15" />
                      </button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mobile-roster">
              <article
                v-for="person in filteredPersonnel"
                :key="`mobile-${person.id}`"
                class="person-card"
              >
                <header>
                  <span class="avatar">
                    {{ initials(person.name) }}
                  </span>

                  <div class="person-card-title">
                    <strong>{{ person.name }}</strong>
                    <span>
                      {{
                        [person.rank, person.position]
                          .filter(Boolean)
                          .join(" · ") ||
                        t("personnel.noRankPosition")
                      }}
                    </span>
                  </div>

                  <button
                    v-if="canManage"
                    class="icon-button"
                    type="button"
                    :title="t('personnel.editPersonnel')"
                    :aria-label="t('personnel.editPersonnel')"
                    @click="edit(person)"
                  >
                    <Pencil :size="15" />
                  </button>
                </header>

                <div class="person-card-meta">
                  <span>
                    <Mail :size="12" />
                    {{ person.email || t("common.notAvailable") }}
                  </span>
                  <span>
                    <Phone :size="12" />
                    {{ person.phone || t("common.notAvailable") }}
                  </span>
                </div>

                <footer>
                  <label
                    v-if="canManage"
                    class="mobile-status-control"
                  >
                    <Activity :size="13" />
                    <select
                      :value="person.availability_status"
                      :disabled="isUpdating(person.id)"
                      @change="
                        changeAvailability(
                          person,
                          $event.target.value,
                          $event,
                        )
                      "
                    >
                      <option value="available">
                        {{ t("availability.available") }}
                      </option>
                      <option value="assigned">
                        {{ t("availability.assigned") }}
                      </option>
                      <option value="off_duty">
                        {{ t("availability.off_duty") }}
                      </option>
                      <option value="leave">
                        {{ t("availability.leave") }}
                      </option>
                      <option value="unavailable">
                        {{ t("availability.unavailable") }}
                      </option>
                    </select>
                  </label>

                  <span
                    v-else
                    class="status-pill"
                    :class="`availability-${person.availability_status}`"
                  >
                    {{
                      availabilityLabel(
                        person.availability_status,
                      )
                    }}
                  </span>

                  <span
                    class="status-pill"
                    :class="
                      person.is_active
                        ? 'account-active'
                        : 'account-inactive'
                    "
                  >
                    {{
                      person.is_active
                        ? t("account.active")
                        : t("account.inactive")
                    }}
                  </span>
                </footer>
              </article>
            </div>
          </template>

          <div v-else class="state-panel">
            <span class="state-icon tone-purple">
              <UsersRound :size="28" />
            </span>
            <h3>
              {{
                hasRosterFilters
                  ? t("personnel.noFilteredTitle")
                  : t("personnel.noPersonnelTitle")
              }}
            </h3>
            <p>
              {{
                hasRosterFilters
                  ? t("personnel.noFilteredHelp")
                  : t("personnel.noPersonnelHelp")
              }}
            </p>

            <button
              v-if="hasRosterFilters"
              class="ghost"
              type="button"
              @click="clearRosterFilters"
            >
              <RotateCcw :size="14" />
              {{ t("personnel.clearFilters") }}
            </button>
          </div>
        </section>
      </main>

      <Teleport to="body">
        <div
          v-if="showEditor"
          class="editor-backdrop"
          role="presentation"
          @click.self="closeEditor"
        >
          <section
            class="editor-modal"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="'personnel-editor-title'"
          >
            <header class="editor-head">
              <div class="editor-title">
                <span class="editor-icon tone-red">
                  <Pencil v-if="editing?.id" :size="17" />
                  <UserPlus v-else :size="17" />
                </span>

                <div>
                  <span class="eyebrow">
                    {{ t("personnel.editorEyebrow") }}
                  </span>
                  <h2 id="personnel-editor-title">
                    {{
                      editing?.id
                        ? t("personnel.editPersonnel")
                        : t("personnel.createPersonnel")
                    }}
                  </h2>
                  <p>{{ selectedStationName }}</p>
                </div>
              </div>

              <button
                class="icon-button"
                type="button"
                :disabled="saving"
                :aria-label="t('common.close')"
                @click="closeEditor"
              >
                <X :size="17" />
              </button>
            </header>

            <form
              class="editor-form"
              @submit.prevent="save"
            >
              <div class="editor-fields">
                <label class="wide">
                  <span>{{ t("personnel.fullName") }}</span>
                  <input
                    v-model.trim="form.name"
                    required
                    maxlength="255"
                  />
                </label>

                <label v-if="!editing">
                  <span>{{ t("personnel.email") }}</span>
                  <input
                    v-model.trim="form.email"
                    type="email"
                    required
                    maxlength="255"
                  />
                </label>

                <label v-if="!editing">
                  <span>{{ t("personnel.temporaryPassword") }}</span>
                  <input
                    v-model="form.password"
                    type="password"
                    required
                    minlength="8"
                  />
                  <small>
                    {{ t("personnel.passwordHelp") }}
                  </small>
                </label>

                <label>
                  <span>{{ t("personnel.phone") }}</span>
                  <input
                    v-model.trim="form.phone"
                    maxlength="40"
                  />
                </label>

                <label>
                  <span>{{ t("personnel.rank") }}</span>
                  <input
                    v-model.trim="form.rank"
                    maxlength="80"
                    :placeholder="t('personnel.rankPlaceholder')"
                  />
                </label>

                <label class="wide">
                  <span>{{ t("personnel.position") }}</span>
                  <input
                    v-model.trim="form.position"
                    maxlength="120"
                    :placeholder="t('personnel.positionPlaceholder')"
                  />
                </label>

                <label>
                  <span>{{ t("personnel.availability") }}</span>
                  <select v-model="form.availability_status">
                    <option value="available">
                      {{ t("availability.available") }}
                    </option>
                    <option value="assigned">
                      {{ t("availability.assigned") }}
                    </option>
                    <option value="off_duty">
                      {{ t("availability.off_duty") }}
                    </option>
                    <option value="leave">
                      {{ t("availability.leave") }}
                    </option>
                    <option value="unavailable">
                      {{ t("availability.unavailable") }}
                    </option>
                  </select>
                </label>

                <label
                  v-if="editing"
                  class="account-toggle"
                >
                  <span>{{ t("personnel.accountStatus") }}</span>
                  <button
                    class="toggle-control"
                    type="button"
                    :class="{ on: form.is_active }"
                    :aria-pressed="form.is_active"
                    @click="form.is_active = !form.is_active"
                  >
                    <span class="toggle-track">
                      <i></i>
                    </span>
                    <strong>
                      {{
                        form.is_active
                          ? t("account.active")
                          : t("account.inactive")
                      }}
                    </strong>
                  </button>
                </label>
              </div>

              <footer class="editor-actions">
                <button
                  class="ghost"
                  type="button"
                  :disabled="saving"
                  @click="closeEditor"
                >
                  <X :size="15" />
                  {{ t("common.cancel") }}
                </button>

                <button
                  class="primary"
                  type="submit"
                  :disabled="saving"
                >
                  <LoaderCircle
                    v-if="saving"
                    class="spinning"
                    :size="16"
                  />
                  <Save v-else :size="16" />
                  {{
                    saving
                      ? t("personnel.saving")
                      : t("personnel.savePersonnel")
                  }}
                </button>
              </footer>
            </form>
          </section>
        </div>
      </Teleport>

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
  Building2,
  ClipboardList,
  LoaderCircle,
  Mail,
  MapPin,
  Pencil,
  Phone,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  ShieldCheck,
  Siren,
  UserCheck,
  UserPlus,
  UsersRound,
  UserX,
  X,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import {
  createStationPersonnel,
  fetchStationPersonnel,
  fetchStationReadiness,
  updateStationPersonnel,
} from "../services/operations";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "personnel.pageTitle": "Station Personnel",
    "personnel.eyebrow": "Operational staffing",
    "personnel.title": "Station personnel roster",
    "personnel.help":
      "Review station staffing, availability, account status, and contact information from actual BFP personnel records.",
    "personnel.currentStation": "Current station",
    "personnel.noStationSelected": "No station selected",
    "personnel.selectStation": "Select station",
    "personnel.selectStationFirst": "Select a station first",
    "personnel.stationFilterAria": "Select station",
    "personnel.searchPlaceholder":
      "Search name, rank, position, email, or phone...",
    "personnel.searchAria": "Search station personnel",
    "personnel.availabilityFilterAria":
      "Filter personnel by availability",
    "personnel.allAvailability": "All availability",
    "personnel.accountFilterAria":
      "Filter personnel by account status",
    "personnel.allAccounts": "All accounts",
    "personnel.refresh": "Refresh",
    "personnel.refreshing": "Refreshing...",
    "personnel.statsAria": "Personnel summary",
    "personnel.totalPersonnel": "Total personnel",
    "personnel.totalHelp": "Personnel records in this station",
    "personnel.available": "Available",
    "personnel.availableHelp": "Ready for operational assignment",
    "personnel.assigned": "Assigned",
    "personnel.assignedHelp": "Currently assigned to operations",
    "personnel.inactive": "Inactive",
    "personnel.inactiveHelp": "Deactivated personnel accounts",
    "personnel.rosterEyebrow": "Database-backed roster",
    "personnel.chooseStation": "Choose a station",
    "personnel.chooseStationHelp":
      "Select a station to load its personnel roster.",
    "personnel.resultOne": "{count} result",
    "personnel.results": "{count} results",
    "personnel.selectStationTitle": "Select a fire station",
    "personnel.selectStationHelp":
      "Choose a station above to review its personnel and operational availability.",
    "personnel.personnel": "Personnel",
    "personnel.rankPosition": "Rank / Position",
    "personnel.contact": "Contact",
    "personnel.operationalStatus": "Operational status",
    "personnel.account": "Account",
    "personnel.actions": "Actions",
    "personnel.noPosition": "No position recorded",
    "personnel.noRankPosition": "No rank or position recorded",
    "personnel.noPersonnelTitle": "No personnel records",
    "personnel.noPersonnelHelp":
      "No operational personnel are currently registered for this station.",
    "personnel.noFilteredTitle": "No matching personnel",
    "personnel.noFilteredHelp":
      "No personnel matches the current search and filters.",
    "personnel.clearFilters": "Clear filters",
    "personnel.addPersonnel": "Add Personnel",
    "personnel.editPersonnel": "Edit personnel",
    "personnel.createPersonnel": "Create personnel account",
    "personnel.editorEyebrow": "Station personnel",
    "personnel.fullName": "Full name",
    "personnel.email": "Email",
    "personnel.temporaryPassword": "Temporary password",
    "personnel.passwordHelp":
      "Use at least 8 characters. The password is only required when creating the account.",
    "personnel.phone": "Phone",
    "personnel.rank": "Rank",
    "personnel.rankPlaceholder": "e.g., FO2",
    "personnel.position": "Position",
    "personnel.positionPlaceholder": "e.g., Fire Truck Operator",
    "personnel.availability": "Availability",
    "personnel.accountStatus": "Account status",
    "personnel.savePersonnel": "Save personnel",
    "personnel.saving": "Saving...",
    "personnel.loadStationsError": "Unable to load stations",
    "personnel.loadStationsErrorHelp": "Station list unavailable.",
    "personnel.loadPersonnelError": "Unable to load personnel",
    "personnel.loadPersonnelErrorHelp": "Personnel records unavailable.",
    "personnel.createdTitle": "Personnel created",
    "personnel.createdHelp": "The BFP personnel account was created successfully.",
    "personnel.updatedTitle": "Personnel updated",
    "personnel.updatedHelp": "The personnel record was updated successfully.",
    "personnel.saveError": "Personnel not saved",
    "personnel.saveErrorHelp": "Review the fields and try again.",
    "personnel.availabilityUpdated": "Availability updated",
    "personnel.availabilityUpdatedHelp":
      "{name} is now {status}.",
    "personnel.updateFailed": "Update failed",
    "personnel.updateFailedHelp":
      "Availability could not be changed.",
    "role.bfpPersonnel": "BFP Personnel",

    "availability.available": "Available",
    "availability.assigned": "Assigned",
    "availability.off_duty": "Off duty",
    "availability.leave": "On leave",
    "availability.unavailable": "Unavailable",
    "account.active": "Active",
    "account.inactive": "Inactive",

    "common.cancel": "Cancel",
    "common.close": "Close",
    "common.clear": "Clear",
    "common.notAvailable": "Not available",
  },

  fil: {
    "personnel.pageTitle": "Personnel ng Estasyon",
    "personnel.eyebrow": "Operational staffing",
    "personnel.title": "Roster ng personnel ng estasyon",
    "personnel.help":
      "Suriin ang staffing, availability, account status, at contact information gamit ang aktuwal na BFP personnel records.",
    "personnel.currentStation": "Kasalukuyang estasyon",
    "personnel.noStationSelected": "Walang napiling estasyon",
    "personnel.selectStation": "Pumili ng estasyon",
    "personnel.selectStationFirst": "Pumili muna ng estasyon",
    "personnel.stationFilterAria": "Pumili ng estasyon",
    "personnel.searchPlaceholder":
      "Hanapin ang pangalan, rank, position, email, o phone...",
    "personnel.searchAria": "Maghanap ng station personnel",
    "personnel.availabilityFilterAria":
      "I-filter ayon sa availability",
    "personnel.allAvailability": "Lahat ng availability",
    "personnel.accountFilterAria":
      "I-filter ayon sa account status",
    "personnel.allAccounts": "Lahat ng account",
    "personnel.refresh": "I-refresh",
    "personnel.refreshing": "Nagre-refresh...",
    "personnel.statsAria": "Buod ng personnel",
    "personnel.totalPersonnel": "Kabuuang personnel",
    "personnel.totalHelp": "Personnel records sa estasyong ito",
    "personnel.available": "Available",
    "personnel.availableHelp": "Handa para sa operational assignment",
    "personnel.assigned": "Naitalaga",
    "personnel.assignedHelp": "Kasalukuyang nakatalaga sa operations",
    "personnel.inactive": "Inactive",
    "personnel.inactiveHelp": "Mga naka-deactivate na personnel account",
    "personnel.rosterEyebrow": "Database-backed roster",
    "personnel.chooseStation": "Pumili ng estasyon",
    "personnel.chooseStationHelp":
      "Pumili ng estasyon para i-load ang personnel roster nito.",
    "personnel.resultOne": "{count} resulta",
    "personnel.results": "{count} resulta",
    "personnel.selectStationTitle": "Pumili ng fire station",
    "personnel.selectStationHelp":
      "Pumili ng estasyon sa itaas para makita ang personnel at operational availability nito.",
    "personnel.personnel": "Personnel",
    "personnel.rankPosition": "Rank / Position",
    "personnel.contact": "Contact",
    "personnel.operationalStatus": "Operational status",
    "personnel.account": "Account",
    "personnel.actions": "Actions",
    "personnel.noPosition": "Walang naitalang position",
    "personnel.noRankPosition": "Walang naitalang rank o position",
    "personnel.noPersonnelTitle": "Walang personnel records",
    "personnel.noPersonnelHelp":
      "Walang operational personnel na kasalukuyang nakarehistro sa estasyong ito.",
    "personnel.noFilteredTitle": "Walang tumutugmang personnel",
    "personnel.noFilteredHelp":
      "Walang personnel na tumutugma sa kasalukuyang search at filters.",
    "personnel.clearFilters": "I-clear ang filters",
    "personnel.addPersonnel": "Magdagdag ng Personnel",
    "personnel.editPersonnel": "I-edit ang personnel",
    "personnel.createPersonnel": "Gumawa ng personnel account",
    "personnel.editorEyebrow": "Station personnel",
    "personnel.fullName": "Buong pangalan",
    "personnel.email": "Email",
    "personnel.temporaryPassword": "Temporary password",
    "personnel.passwordHelp":
      "Gumamit ng hindi bababa sa 8 character. Kailangan lang ang password kapag gumagawa ng account.",
    "personnel.phone": "Phone",
    "personnel.rank": "Rank",
    "personnel.rankPlaceholder": "hal. FO2",
    "personnel.position": "Position",
    "personnel.positionPlaceholder": "hal. Fire Truck Operator",
    "personnel.availability": "Availability",
    "personnel.accountStatus": "Account status",
    "personnel.savePersonnel": "I-save ang personnel",
    "personnel.saving": "Sine-save...",
    "personnel.loadStationsError": "Hindi ma-load ang mga estasyon",
    "personnel.loadStationsErrorHelp": "Hindi available ang station list.",
    "personnel.loadPersonnelError": "Hindi ma-load ang personnel",
    "personnel.loadPersonnelErrorHelp": "Hindi available ang personnel records.",
    "personnel.createdTitle": "Nagawa ang personnel",
    "personnel.createdHelp": "Matagumpay na nagawa ang BFP personnel account.",
    "personnel.updatedTitle": "Na-update ang personnel",
    "personnel.updatedHelp": "Matagumpay na na-update ang personnel record.",
    "personnel.saveError": "Hindi na-save ang personnel",
    "personnel.saveErrorHelp": "Suriin ang fields at subukan muli.",
    "personnel.availabilityUpdated": "Na-update ang availability",
    "personnel.availabilityUpdatedHelp":
      "Si {name} ay {status} na.",
    "personnel.updateFailed": "Hindi na-update",
    "personnel.updateFailedHelp":
      "Hindi mabago ang availability.",
    "role.bfpPersonnel": "BFP Personnel",

    "availability.available": "Available",
    "availability.assigned": "Naitalaga",
    "availability.off_duty": "Off duty",
    "availability.leave": "Naka-leave",
    "availability.unavailable": "Hindi available",
    "account.active": "Active",
    "account.inactive": "Inactive",

    "common.cancel": "Kanselahin",
    "common.close": "Isara",
    "common.clear": "Burahin",
    "common.notAvailable": "Hindi available",
  },
};

const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();

const { user, userRole } = useAuth();
const { t } = useI18n(messages);

const stations = ref([]);
const personnel = ref([]);
const stationId = ref(0);

const search = ref("");
const availability = ref("");
const accountFilter = ref("");

const stationsLoading = ref(true);
const loading = ref(false);
const saving = ref(false);
const showEditor = ref(false);
const editing = ref(null);
const updatingIds = ref(new Set());

let loadRequestId = 0;
let previousBodyOverflow = "";

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const form = reactive({
  name: "",
  email: "",
  password: "",
  phone: "",
  rank: "",
  position: "",
  availability_status: "available",
  is_active: true,
});

const canPotentiallyManage = computed(
  () =>
    userRole.value ===
      ROLES.PROVINCIAL_BFP_ADMINISTRATOR ||
    userRole.value ===
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR,
);

const canManage = computed(() => {
  if (!stationId.value) return false;

  if (
    userRole.value ===
    ROLES.PROVINCIAL_BFP_ADMINISTRATOR
  ) {
    return true;
  }

  return (
    userRole.value ===
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR &&
    Number(user.value?.station_id) ===
      Number(stationId.value)
  );
});

const isStationLocked = computed(
  () =>
    userRole.value ===
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR &&
    Boolean(user.value?.station_id),
);

const selectedStation = computed(() =>
  stations.value.find(
    (item) =>
      Number(item.station.id) ===
      Number(stationId.value),
  ),
);

const selectedStationName = computed(
  () => selectedStation.value?.station.name || "",
);

const stationSubtitle = computed(() => {
  const station = selectedStation.value?.station;
  if (!station) return "";

  return [
    station.code,
    station.municipality_city,
  ]
    .filter(Boolean)
    .join(" · ");
});

const stats = computed(() => ({
  total: personnel.value.length,
  available: personnel.value.filter(
    (person) =>
      person.is_active &&
      person.availability_status === "available",
  ).length,
  assigned: personnel.value.filter(
    (person) =>
      person.is_active &&
      person.availability_status === "assigned",
  ).length,
  inactive: personnel.value.filter(
    (person) => !person.is_active,
  ).length,
}));

const hasRosterFilters = computed(
  () =>
    Boolean(search.value) ||
    Boolean(availability.value) ||
    Boolean(accountFilter.value),
);

const filteredPersonnel = computed(() => {
  const query = search.value.trim().toLowerCase();

  return personnel.value.filter((person) => {
    if (
      availability.value &&
      person.availability_status !== availability.value
    ) {
      return false;
    }

    if (
      accountFilter.value === "active" &&
      !person.is_active
    ) {
      return false;
    }

    if (
      accountFilter.value === "inactive" &&
      person.is_active
    ) {
      return false;
    }

    if (!query) return true;

    return [
      person.name,
      person.rank,
      person.position,
      person.email,
      person.phone,
    ]
      .filter(Boolean)
      .join(" ")
      .toLowerCase()
      .includes(query);
  });
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function initials(name) {
  return String(name || "BFP")
    .trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join("")
    .toUpperCase();
}

function availabilityLabel(value) {
  return t(`availability.${value || "unavailable"}`);
}

function personnelRoleLabel() {
  return t("role.bfpPersonnel");
}

function isUpdating(id) {
  return updatingIds.value.has(Number(id));
}

function setUpdating(id, updating) {
  const next = new Set(updatingIds.value);
  const key = Number(id);

  if (updating) {
    next.add(key);
  } else {
    next.delete(key);
  }

  updatingIds.value = next;
}

function clearRosterFilters() {
  search.value = "";
  availability.value = "";
  accountFilter.value = "";
}

function replacePersonnelRecord(record) {
  if (!record?.id) return;

  const index = personnel.value.findIndex(
    (person) =>
      Number(person.id) === Number(record.id),
  );

  if (index >= 0) {
    personnel.value.splice(index, 1, {
      ...personnel.value[index],
      ...record,
    });
    return;
  }

  personnel.value = [...personnel.value, record].sort(
    (left, right) =>
      String(left.name || "").localeCompare(
        String(right.name || ""),
      ),
  );
}

async function loadStations() {
  stationsLoading.value = true;

  try {
    const data = await fetchStationReadiness();
    stations.value = data.stations || [];

    if (user.value?.station_id) {
      stationId.value = Number(user.value.station_id);
      await loadPersonnel();
    }
  } catch (error) {
    notify(
      "error",
      t("personnel.loadStationsError"),
      firstApiError(
        error,
        t("personnel.loadStationsErrorHelp"),
      ),
    );
  } finally {
    stationsLoading.value = false;
  }
}

async function handleStationChange() {
  clearRosterFilters();
  await loadPersonnel();
}

async function loadPersonnel() {
  const requestedStationId = Number(stationId.value);
  const requestId = ++loadRequestId;

  if (!requestedStationId) {
    personnel.value = [];
    loading.value = false;
    return;
  }

  loading.value = true;

  try {
    const data = await fetchStationPersonnel(
      requestedStationId,
    );

    if (
      requestId !== loadRequestId ||
      Number(stationId.value) !== requestedStationId
    ) {
      return;
    }

    personnel.value = data.personnel || [];
  } catch (error) {
    if (requestId !== loadRequestId) return;

    notify(
      "error",
      t("personnel.loadPersonnelError"),
      firstApiError(
        error,
        t("personnel.loadPersonnelErrorHelp"),
      ),
    );
  } finally {
    if (requestId === loadRequestId) {
      loading.value = false;
    }
  }
}

function resetForm() {
  Object.assign(form, {
    name: "",
    email: "",
    password: "",
    phone: "",
    rank: "",
    position: "",
    availability_status: "available",
    is_active: true,
  });

  editing.value = null;
}

function openCreate() {
  if (!canManage.value) {
    notify(
      "warning",
      t("personnel.selectStationTitle"),
      t("personnel.selectStationFirst"),
    );
    return;
  }

  resetForm();
  showEditor.value = true;
}

function edit(person) {
  if (!canManage.value) return;

  editing.value = person;

  Object.assign(form, {
    name: person.name || "",
    email: person.email || "",
    password: "",
    phone: person.phone || "",
    rank: person.rank || "",
    position: person.position || "",
    availability_status:
      person.availability_status || "available",
    is_active: person.is_active !== false,
  });

  showEditor.value = true;
}

function closeEditor() {
  if (saving.value) return;
  showEditor.value = false;
  resetForm();
}

async function save() {
  if (!stationId.value || !canManage.value) return;

  saving.value = true;

  try {
    if (editing.value) {
      const payload = {
        name: form.name,
        phone: form.phone || null,
        rank: form.rank || null,
        position: form.position || null,
        availability_status: form.availability_status,
        is_active: form.is_active,
      };

      const data = await updateStationPersonnel(
        stationId.value,
        editing.value.id,
        payload,
      );

      replacePersonnelRecord(
        data.personnel || {
          ...editing.value,
          ...payload,
        },
      );

      notify(
        "success",
        t("personnel.updatedTitle"),
        data.message || t("personnel.updatedHelp"),
      );
    } else {
      const payload = {
        name: form.name,
        email: form.email,
        password: form.password,
        phone: form.phone || null,
        rank: form.rank || null,
        position: form.position || null,
        availability_status: form.availability_status,
      };

      const data = await createStationPersonnel(
        stationId.value,
        payload,
      );

      replacePersonnelRecord(data.personnel);

      notify(
        "success",
        t("personnel.createdTitle"),
        data.message || t("personnel.createdHelp"),
      );
    }

    showEditor.value = false;
    resetForm();
  } catch (error) {
    notify(
      "error",
      t("personnel.saveError"),
      firstApiError(
        error,
        t("personnel.saveErrorHelp"),
      ),
    );
  } finally {
    saving.value = false;
  }
}

async function changeAvailability(
  person,
  status,
  event,
) {
  const previous = person.availability_status;

  if (
    status === previous ||
    isUpdating(person.id)
  ) {
    return;
  }

  setUpdating(person.id, true);

  try {
    const data = await updateStationPersonnel(
      stationId.value,
      person.id,
      {
        availability_status: status,
      },
    );

    replacePersonnelRecord(
      data.personnel || {
        ...person,
        availability_status: status,
      },
    );

    notify(
      "success",
      t("personnel.availabilityUpdated"),
      t("personnel.availabilityUpdatedHelp", {
        name: person.name,
        status: availabilityLabel(status),
      }),
    );
  } catch (error) {
    if (event?.target) {
      event.target.value = previous;
    }

    notify(
      "error",
      t("personnel.updateFailed"),
      firstApiError(
        error,
        t("personnel.updateFailedHelp"),
      ),
    );
  } finally {
    setUpdating(person.id, false);
  }
}

watch(showEditor, (open) => {
  if (typeof document === "undefined") return;

  if (open) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
  } else {
    document.body.style.overflow = previousBodyOverflow;
  }
});

function handleKeydown(event) {
  if (
    event.key === "Escape" &&
    showEditor.value &&
    !saving.value
  ) {
    closeEditor();
  }
}

onMounted(() => {
  window.addEventListener("keydown", handleKeydown);
  loadStations();
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeydown);

  if (typeof document !== "undefined") {
    document.body.style.overflow = previousBodyOverflow;
  }
});
</script>

<style scoped>
.page {
  width: 100%;
  min-width: 0;
  min-height: 100%;
  overflow-x: clip;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1450px, 100%);
  max-width: 100%;
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.primary,
.ghost,
.icon-button,
.header-action {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  box-sizing: border-box;
  padding: 0.4rem 0.58rem;
  border-radius: 0.55rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.primary,
.primary-action {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.primary:hover:not(:disabled),
.primary-action:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
}

.ghost,
.icon-button {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.primary:disabled,
.ghost:disabled,
.icon-button:disabled,
.header-action:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.icon-button {
  width: 2.05rem;
  min-width: 2.05rem;
  padding: 0;
}

.intro-card,
.controls-card,
.stat-card,
.roster-card {
  box-sizing: border-box;
  min-width: 0;
  max-width: 100%;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}

.intro-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.72rem;
  border-radius: 0.78rem;
}

.intro-icon,
.stat-icon,
.section-icon,
.editor-icon,
.state-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.intro-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.65rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.intro-copy {
  min-width: 0;
}

.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}

.intro-copy h1,
.roster-title h2,
.editor-head h2 {
  margin: 0.04rem 0 0;
  line-height: 1.22;
}

.intro-copy h1 {
  font-size: var(--bfp-font-subtitle);
}

.intro-copy p,
.roster-title p,
.editor-head p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.station-context {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.35rem;
  align-items: center;
  min-width: 175px;
  padding: 0.45rem 0.52rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
  color: #2563eb;
}

.station-context span,
.station-context strong {
  display: block;
}

.station-context span {
  color: var(--text-tertiary);
  font-size: 0.57rem;
}

.station-context strong {
  overflow: hidden;
  margin-top: 0.03rem;
  color: var(--text-primary);
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.controls-card {
  display: grid;
  grid-template-columns:
    minmax(180px, 0.65fr)
    minmax(240px, 1.15fr)
    minmax(150px, 0.48fr)
    minmax(140px, 0.44fr)
    auto;
  gap: 0.42rem;
  margin-top: 0.6rem;
  padding: 0.5rem;
  border-radius: 0.65rem;
}

.controls-card > * {
  min-width: 0;
}

.search-control,
.select-control {
  display: flex;
  min-height: 2.25rem;
  align-items: center;
  gap: 0.32rem;
  padding: 0 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.5rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}

.search-control:focus-within,
.select-control:focus-within {
  border-color: rgba(220, 38, 38, 0.38);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.045);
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
  font-size: var(--bfp-font-meta);
}

.search-control input {
  padding: 0.42rem 0;
}

.select-control select {
  min-height: 2.1rem;
  text-overflow: ellipsis;
}

.clear-search {
  display: grid;
  width: 1.5rem;
  height: 1.5rem;
  place-items: center;
  flex-shrink: 0;
  padding: 0;
  border: 0;
  border-radius: 0.38rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}

.select-control select option,
.status-select option,
.mobile-status-control select option,
.editor-fields select option {
  background: #fff;
  color: #111827;
}

:global(html[data-theme="dark"]) .select-control select,
:global(html[data-theme="dark"]) .status-select,
:global(html[data-theme="dark"]) .mobile-status-control select,
:global(html[data-theme="dark"]) .editor-fields select {
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .select-control select option,
:global(html[data-theme="dark"]) .status-select option,
:global(html[data-theme="dark"]) .mobile-status-control select option,
:global(html[data-theme="dark"]) .editor-fields select option {
  background: #0b0b0b;
  color: #fff;
}

.refresh-control {
  white-space: nowrap;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.46rem;
  margin-top: 0.6rem;
}

.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  padding: 0.5rem;
  border-radius: 0.62rem;
}

.stat-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.stat-card span,
.stat-card strong,
.stat-card small {
  display: block;
}

.stat-card div > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.stat-card strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-stat);
  line-height: 1;
}

.stat-card small {
  overflow: hidden;
  margin-top: 0.04rem;
  color: var(--text-tertiary);
  font-size: 0.58rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.roster-card {
  overflow: hidden;
  margin-top: 0.6rem;
  border-radius: 0.8rem;
}

.roster-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  padding: 0.62rem 0.68rem;
  border-bottom: 1px solid var(--border-light);
}

.roster-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.section-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.roster-title > div {
  min-width: 0;
}

.roster-title h2 {
  font-size: var(--bfp-font-section);
}

.roster-title p {
  font-size: var(--bfp-font-small);
}

.count-chip {
  display: inline-flex;
  min-height: 1.55rem;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 0.17rem 0.36rem;
  border: 1px solid var(--border-light);
  border-radius: 999px;
  background: var(--bg-primary);
  color: var(--text-secondary);
  font-size: 0.6rem;
  font-weight: 780;
}

.desktop-roster {
  width: 100%;
  overflow-x: auto;
}

table {
  width: 100%;
  min-width: 900px;
  border-collapse: collapse;
}

th,
td {
  padding: 0.66rem;
  border-bottom: 1px solid var(--border-light);
  text-align: left;
  vertical-align: middle;
}

th {
  color: var(--text-tertiary);
  font-size: 0.61rem;
  font-weight: 820;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

td {
  font-size: var(--bfp-font-small);
}

td > strong,
td > small {
  display: block;
}

td > small {
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
}

.person-cell {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.45rem;
}

.avatar {
  display: grid;
  width: 2.1rem;
  height: 2.1rem;
  place-items: center;
  flex: 0 0 2.1rem;
  border-radius: 0.55rem;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
  font-size: 0.58rem;
  font-weight: 850;
}

.person-cell > div {
  min-width: 0;
}

.person-cell strong,
.person-cell small {
  display: block;
}

.person-cell strong {
  overflow: hidden;
  max-width: 230px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.person-cell small {
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.55rem;
}

.contact-line {
  display: flex;
  max-width: 220px;
  align-items: center;
  gap: 0.18rem;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: 0.56rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.contact-line + .contact-line {
  margin-top: 0.12rem;
}

.status-select,
.mobile-status-control select {
  min-height: 1.9rem;
  padding: 0.28rem 0.34rem;
  border: 1px solid var(--border-light);
  border-radius: 0.45rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: 0.58rem;
  font-weight: 720;
}

.status-select:disabled,
.mobile-status-control select:disabled {
  opacity: 0.55;
  cursor: wait;
}

.status-pill {
  display: inline-flex;
  min-height: 1.25rem;
  align-items: center;
  justify-content: center;
  padding: 0.1rem 0.3rem;
  border-radius: 999px;
  font-size: 0.54rem;
  font-weight: 830;
  white-space: nowrap;
}

.actions-column {
  width: 58px;
  text-align: center;
}

.mobile-roster {
  display: none;
}

.state-panel {
  display: grid;
  min-height: 280px;
  place-items: center;
  align-content: center;
  padding: 1rem;
  text-align: center;
}

.state-icon {
  width: 2.8rem;
  height: 2.8rem;
  border-radius: 0.7rem;
}

.state-panel h3 {
  margin: 0.42rem 0 0;
  font-size: var(--bfp-font-section);
}

.state-panel p {
  max-width: 520px;
  margin: 0.12rem 0 0.45rem;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.loading-list {
  display: grid;
}

.loading-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto auto;
  gap: 0.46rem;
  align-items: center;
  padding: 0.66rem;
  border-bottom: 1px solid var(--border-light);
}

.skeleton {
  position: relative;
  display: block;
  overflow: hidden;
  border-radius: 0.34rem;
  background: var(--bg-tertiary);
}

.skeleton::after {
  content: "";
  position: absolute;
  inset: 0;
  transform: translateX(-100%);
  background: linear-gradient(
    90deg,
    transparent,
    rgba(148, 163, 184, 0.16),
    transparent
  );
  animation: shimmer 1.15s infinite;
}

.avatar-skeleton {
  width: 2.1rem;
  height: 2.1rem;
}

.loading-copy {
  min-width: 0;
}

.line {
  height: 0.45rem;
}

.name-skeleton {
  width: min(220px, 72%);
  height: 0.55rem;
}

.meta-skeleton {
  width: min(165px, 55%);
  margin-top: 0.24rem;
}

.pill-skeleton {
  width: 4.7rem;
  height: 1.25rem;
  border-radius: 999px;
}

.editor-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  padding: 0.75rem;
  background: rgba(2, 6, 23, 0.62);
  backdrop-filter: blur(3px);
}

.editor-modal {
  display: flex;
  box-sizing: border-box;
  width: min(620px, 100%);
  max-width: 100%;
  max-height: min(78dvh, 650px);
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.85rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: 0 22px 70px rgba(0, 0, 0, 0.28);
}

.editor-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  flex: 0 0 auto;
  padding: 0.7rem 0.75rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.editor-title {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.editor-title > div {
  min-width: 0;
}

.editor-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.editor-head h2 {
  font-size: var(--bfp-font-section);
}

.editor-head p {
  overflow: hidden;
  max-width: 420px;
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.editor-form {
  display: flex;
  min-height: 0;
  flex: 1 1 auto;
  flex-direction: column;
}

.editor-fields {
  display: grid;
  min-height: 0;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.42rem;
  flex: 1 1 auto;
  padding: 0.62rem;
  overflow-y: auto;
  overscroll-behavior: contain;
  scrollbar-width: thin;
}

.editor-fields label {
  display: grid;
  min-width: 0;
  gap: 0.2rem;
}

.editor-fields label > span {
  color: var(--text-secondary);
  font-size: 0.59rem;
  font-weight: 760;
}

.editor-fields input,
.editor-fields select {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  padding: 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  outline: 0;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
}

.editor-fields input:focus,
.editor-fields select:focus {
  border-color: rgba(220, 38, 38, 0.4);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.045);
}

.editor-fields small {
  color: var(--text-tertiary);
  font-size: 0.54rem;
  line-height: 1.35;
}

.wide {
  grid-column: 1 / -1;
}

.account-toggle {
  align-content: start;
}

.toggle-control {
  display: inline-flex;
  min-height: 2.15rem;
  align-items: center;
  gap: 0.42rem;
  padding: 0.35rem 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-small);
  cursor: pointer;
}

.toggle-track {
  position: relative;
  width: 2rem;
  height: 1.05rem;
  flex: 0 0 2rem;
  border-radius: 999px;
  background: #94a3b8;
  transition: background-color 0.16s ease;
}

.toggle-track i {
  position: absolute;
  top: 0.14rem;
  left: 0.14rem;
  width: 0.77rem;
  height: 0.77rem;
  border-radius: 50%;
  background: white;
  transition: transform 0.16s ease;
}

.toggle-control.on .toggle-track {
  background: #16a34a;
}

.toggle-control.on .toggle-track i {
  transform: translateX(0.95rem);
}

.editor-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.4rem;
  flex: 0 0 auto;
  padding:
    0.58rem
    max(0.62rem, env(safe-area-inset-right))
    max(0.58rem, env(safe-area-inset-bottom))
    max(0.62rem, env(safe-area-inset-left));
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: 0 -8px 18px rgba(15, 23, 42, 0.035);
}

.tone-red {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.tone-blue {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.tone-green {
  background: rgba(22, 163, 74, 0.08);
  color: #16a34a;
}

.tone-orange {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.tone-purple {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.availability-available,
.account-active {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.availability-assigned {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.availability-off_duty,
.availability-leave {
  background: rgba(202, 138, 4, 0.08);
  color: #a16207;
}

.availability-unavailable,
.account-inactive {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .intro-card,
.compact-ui .controls-card,
.compact-ui .roster-head,
.compact-ui .loading-row,
.compact-ui th,
.compact-ui td {
  padding-top: 0.45rem;
  padding-bottom: 0.45rem;
}

.compact-ui .controls-card,
.compact-ui .stats-grid,
.compact-ui .roster-card {
  margin-top: 0.42rem;
}

.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after {
  scroll-behavior: auto !important;
  animation-duration: 0.001ms !important;
  animation-iteration-count: 1 !important;
  transition-duration: 0.001ms !important;
}

@keyframes shimmer {
  to {
    transform: translateX(100%);
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1080px) {
  .controls-card {
    grid-template-columns:
      minmax(180px, 0.75fr)
      minmax(240px, 1.25fr)
      minmax(150px, 0.55fr);
  }

  .refresh-control {
    width: 100%;
  }
}

@media (max-width: 820px) {
  .intro-card {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .station-context {
    grid-column: 1 / -1;
    min-width: 0;
  }

  .controls-card {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .search-control {
    grid-column: 1 / -1;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .desktop-roster {
    display: none;
  }

  .mobile-roster {
    display: grid;
    gap: 0.34rem;
    padding: 0.44rem;
  }

  .person-card {
    display: grid;
    gap: 0.42rem;
    min-width: 0;
    padding: 0.5rem;
    border: 1px solid var(--border-light);
    border-radius: 0.58rem;
    background: var(--bg-primary);
  }

  .person-card header {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 0.4rem;
    align-items: center;
  }

  .person-card-title {
    min-width: 0;
  }

  .person-card-title strong,
  .person-card-title span {
    display: block;
  }

  .person-card-title strong {
    overflow: hidden;
    font-size: var(--bfp-font-small);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .person-card-title span {
    overflow: hidden;
    margin-top: 0.03rem;
    color: var(--text-secondary);
    font-size: 0.56rem;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .person-card-meta {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.28rem;
  }

  .person-card-meta span {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.16rem;
    overflow: hidden;
    color: var(--text-secondary);
    font-size: 0.55rem;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .person-card footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.34rem;
    padding-top: 0.38rem;
    border-top: 1px solid var(--border-light);
  }

  .mobile-status-control {
    display: flex;
    min-width: 0;
    align-items: center;
    gap: 0.18rem;
    color: var(--text-tertiary);
  }

  .mobile-status-control select {
    min-width: 0;
    max-width: 8.5rem;
  }
}

@media (max-width: 640px) {
  .header-action {
    width: 36px;
    min-width: 36px;
    height: 36px;
    min-height: 36px;
    padding: 0;
    flex: 0 0 36px;
  }

  .header-action > span {
    display: none;
  }

  .content {
    padding: 0.7rem;
  }

  .editor-backdrop {
    display: block;
    padding: 0;
    background: var(--bg-secondary);
    backdrop-filter: none;
  }

  .editor-modal {
    width: 100%;
    height: 100dvh;
    max-width: none;
    max-height: none;
    border: 0;
    border-radius: 0;
    box-shadow: none;
  }

  .editor-head {
    padding-top: max(0.72rem, env(safe-area-inset-top));
    padding-left: max(0.68rem, env(safe-area-inset-left));
    padding-right: max(0.68rem, env(safe-area-inset-right));
  }

  .editor-fields {
    grid-template-columns: 1fr;
    padding-left: max(0.62rem, env(safe-area-inset-left));
    padding-right: max(0.62rem, env(safe-area-inset-right));
  }

  .editor-fields .wide {
    grid-column: 1;
  }

  .editor-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .editor-actions > button {
    width: 100%;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.54rem;
  }

  .intro-card {
    padding: 0.55rem;
  }

  .intro-copy p {
    display: none;
  }

  .controls-card {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.32rem;
    padding: 0.4rem;
  }

  .station-select,
  .search-control,
  .refresh-control {
    grid-column: 1 / -1;
  }

  .stats-grid {
    gap: 0.34rem;
    margin-top: 0.42rem;
  }

  .stat-card {
    padding: 0.4rem;
  }

  .stat-icon {
    width: 1.82rem;
    height: 1.82rem;
  }

  .stat-card strong {
    font-size: 1.08rem;
  }

  .stat-card small {
    white-space: normal;
  }

  .roster-card {
    margin-top: 0.42rem;
    border-radius: 0.68rem;
  }

  .roster-head {
    padding: 0.5rem;
  }

  .roster-title p {
    display: none;
  }

  .mobile-roster {
    padding: 0.36rem;
  }

  .person-card-meta {
    grid-template-columns: 1fr;
  }

  .person-card footer {
    align-items: flex-start;
  }
}

@media (max-width: 380px) {
  .controls-card {
    grid-template-columns: 1fr;
  }

  .station-select,
  .search-control,
  .refresh-control {
    grid-column: 1;
  }

  .person-card footer {
    display: grid;
    grid-template-columns: 1fr;
  }

  .mobile-status-control select {
    max-width: none;
    width: 100%;
  }

  .status-pill {
    justify-self: start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .page *,
  .page *::before,
  .page *::after {
    animation-duration: 0.001ms !important;
    transition-duration: 0.001ms !important;
  }
}
</style>
