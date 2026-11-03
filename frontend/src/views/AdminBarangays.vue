<template>
  <AdminLayout v-slot="{ toggleSidebar }">
    <div
      class="admin-page"
      :class="{
        'compact-ui': compactLayout,
        'reduce-motion-ui': reducedMotion,
      }"
    >
      <PageHeaderBar
        :title="t('barangays.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="refresh-btn header-action-btn"
            type="button"
            :aria-label="refreshing ? t('barangays.refreshing') : t('barangays.refresh')"
            :title="refreshing ? t('barangays.refreshing') : t('barangays.refresh')"
            :disabled="refreshing"
            @click="refreshPage"
          >
            <RefreshCw :size="16" :class="{ spinning: refreshing }" />
            <span>{{ refreshing ? t('barangays.refreshing') : t('barangays.refresh') }}</span>
          </button>

          <button
            class="primary-btn header-action-btn"
            type="button"
            :aria-label="t('barangays.newBarangay')"
            :title="t('barangays.newBarangay')"
            @click="openCreate"
          >
            <Plus :size="16" />
            <span>{{ t('barangays.newBarangay') }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="page-content">
        <section class="intro-card">
          <div class="intro-icon">
            <MapPinned :size="22" />
          </div>
          <div class="intro-copy">
            <span class="eyebrow">{{ t('barangays.eyebrow') }}</span>
            <h1>{{ t('barangays.title') }}</h1>
            <p>{{ t('barangays.help') }}</p>
          </div>
          <div class="intro-note">
            <ShieldCheck :size="16" />
            <span>{{ t('barangays.dispatchNote') }}</span>
          </div>
        </section>

        <section class="summary-grid" :aria-label="t('barangays.summaryAria')">
          <article class="summary-card">
            <span class="summary-icon green"><MapPin :size="18" /></span>
            <div>
              <span class="summary-label">{{ t('barangays.active') }}</span>
              <span v-if="initialLoading" class="skeleton summary-number-skeleton"></span>
              <strong v-else>{{ summary.active }}</strong>
              <small>{{ t('barangays.activeHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon blue"><Building2 :size="18" /></span>
            <div>
              <span class="summary-label">{{ t('barangays.assigned') }}</span>
              <span v-if="initialLoading" class="skeleton summary-number-skeleton"></span>
              <strong v-else>{{ summary.assigned }}</strong>
              <small>{{ t('barangays.assignedHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon amber"><CircleAlert :size="18" /></span>
            <div>
              <span class="summary-label">{{ t('barangays.unassigned') }}</span>
              <span v-if="initialLoading" class="skeleton summary-number-skeleton"></span>
              <strong v-else>{{ summary.unassigned }}</strong>
              <small>{{ t('barangays.unassignedHelp') }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon red"><Flame :size="18" /></span>
            <div>
              <span class="summary-label">{{ t('barangays.linkedIncidents') }}</span>
              <span v-if="initialLoading" class="skeleton summary-number-skeleton"></span>
              <strong v-else>{{ summary.linked_incidents }}</strong>
              <small>{{ t('barangays.linkedIncidentsHelp') }}</small>
            </div>
          </article>
        </section>

        <section class="filters-card">
          <div class="filters-heading">
            <div>
              <span class="eyebrow">{{ t('barangays.directoryEyebrow') }}</span>
              <h2>{{ t('barangays.directoryTitle') }}</h2>
            </div>
            <span v-if="hasDraftChanges" class="pending-filter">
              <SlidersHorizontal :size="13" />
              {{ t('barangays.filtersChanged') }}
            </span>
          </div>

          <div class="filter-grid">
            <label class="field search-field">
              <span>{{ t('barangays.searchLabel') }}</span>
              <div class="input-icon-wrap">
                <Search :size="15" />
                <input
                  v-model="draft.search"
                  type="search"
                  :placeholder="t('barangays.searchPlaceholder')"
                  @keyup.enter="applyFilters"
                />
              </div>
            </label>

            <label class="field">
              <span>{{ t('barangays.municipality') }}</span>
              <select v-model="draft.municipality">
                <option value="">{{ t('barangays.allMunicipalities') }}</option>
                <option v-for="item in filterOptions.municipalities" :key="item" :value="item">
                  {{ item }}
                </option>
              </select>
            </label>

            <label class="field">
              <span>{{ t('barangays.primaryStation') }}</span>
              <select v-model="draft.station_id">
                <option value="">{{ t('barangays.allStations') }}</option>
                <option v-for="station in filterOptions.stations" :key="station.id" :value="String(station.id)">
                  {{ stationLabel(station) }}
                </option>
              </select>
            </label>

            <label class="field">
              <span>{{ t('barangays.status') }}</span>
              <select v-model="draft.status">
                <option value="">{{ t('barangays.allStatuses') }}</option>
                <option value="active">{{ t('barangays.active') }}</option>
                <option value="inactive">{{ t('barangays.inactive') }}</option>
                <option value="assigned">{{ t('barangays.assigned') }}</option>
                <option value="unassigned">{{ t('barangays.unassigned') }}</option>
              </select>
            </label>

            <label class="field">
              <span>{{ t('barangays.sort') }}</span>
              <select v-model="draft.sort">
                <option value="name_asc">{{ t('barangays.sortNameAsc') }}</option>
                <option value="name_desc">{{ t('barangays.sortNameDesc') }}</option>
                <option value="incidents_desc">{{ t('barangays.sortIncidents') }}</option>
                <option value="recent_incident">{{ t('barangays.sortRecent') }}</option>
              </select>
            </label>

            <label class="field per-page-field">
              <span>{{ t('barangays.rows') }}</span>
              <select v-model.number="draft.per_page">
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>
            </label>
          </div>

          <div class="filter-actions">
            <button type="button" class="secondary-btn" :disabled="loading" @click="resetFilters">
              <RotateCcw :size="15" />
              {{ t('barangays.reset') }}
            </button>
            <button type="button" class="apply-btn" :disabled="loading || !hasDraftChanges" @click="applyFilters">
              <LoaderCircle v-if="loading && !initialLoading" :size="15" class="spinning" />
              <Filter v-else :size="15" />
              {{ t('barangays.apply') }}
            </button>
          </div>
        </section>

        <section class="directory-card">
          <div class="directory-heading">
            <div>
              <span class="eyebrow">{{ t('barangays.coverageEyebrow') }}</span>
              <h2>{{ t('barangays.coverageTitle') }}</h2>
              <p>{{ t('barangays.coverageHelp') }}</p>
            </div>
            <span class="result-pill">
              {{ resultRange }}
            </span>
          </div>

          <div v-if="loadError" class="load-error">
            <span class="load-error-icon"><TriangleAlert :size="18" /></span>
            <div>
              <strong>{{ t('barangays.loadError') }}</strong>
              <p>{{ loadError }}</p>
            </div>
            <button type="button" class="secondary-btn" @click="refreshPage">
              <RefreshCw :size="15" />
              {{ t('barangays.retry') }}
            </button>
          </div>

          <div v-if="initialLoading" class="table-skeleton" aria-hidden="true">
            <div v-for="index in 6" :key="index" class="skeleton-row">
              <span class="skeleton skeleton-avatar"></span>
              <span class="skeleton skeleton-line wide"></span>
              <span class="skeleton skeleton-line"></span>
              <span class="skeleton skeleton-line short"></span>
            </div>
          </div>

          <template v-else-if="barangays.length">
            <div class="desktop-table-wrap">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>{{ t('barangays.barangay') }}</th>
                    <th>{{ t('barangays.municipality') }}</th>
                    <th>{{ t('barangays.primaryStation') }}</th>
                    <th>{{ t('barangays.incidents') }}</th>
                    <th>{{ t('barangays.lastIncident') }}</th>
                    <th>{{ t('barangays.status') }}</th>
                    <th class="actions-head">{{ t('barangays.actions') }}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="barangay in barangays" :key="barangay.id">
                    <td>
                      <div class="barangay-cell">
                        <span class="row-icon"><MapPin :size="16" /></span>
                        <div>
                          <strong>{{ barangay.name }}</strong>
                          <small>{{ barangay.psgc_code }}</small>
                        </div>
                      </div>
                    </td>
                    <td>
                      <strong class="cell-primary">{{ barangay.municipality_city }}</strong>
                      <small class="cell-secondary">{{ barangay.province }}</small>
                    </td>
                    <td>
                      <div v-if="barangay.primary_station" class="station-cell">
                        <Building2 :size="15" />
                        <div>
                          <strong>{{ barangay.primary_station.name }}</strong>
                          <small>{{ barangay.primary_station.code || barangay.primary_station.municipality_city }}</small>
                        </div>
                      </div>
                      <span v-else class="unassigned-badge">
                        <CircleAlert :size="13" />
                        {{ t('barangays.notAssigned') }}
                      </span>
                    </td>
                    <td>
                      <span class="incident-count"><Flame :size="14" />{{ barangay.statistics?.incidents ?? 0 }}</span>
                    </td>
                    <td>{{ formatDate(barangay.statistics?.last_incident_at) }}</td>
                    <td>
                      <span class="status-badge" :class="barangay.is_active ? 'active' : 'inactive'">
                        <CheckCircle2 v-if="barangay.is_active" :size="13" />
                        <CircleOff v-else :size="13" />
                        {{ barangay.is_active ? t('barangays.active') : t('barangays.inactive') }}
                      </span>
                    </td>
                    <td>
                      <div class="row-actions">
                        <button type="button" class="icon-action edit" :title="t('barangays.edit')" @click="openEdit(barangay)">
                          <Pencil :size="15" />
                        </button>
                        <button
                          type="button"
                          class="icon-action"
                          :class="barangay.is_active ? 'deactivate' : 'activate'"
                          :title="barangay.is_active ? t('barangays.deactivate') : t('barangays.activate')"
                          @click="askToggle(barangay)"
                        >
                          <Archive v-if="barangay.is_active" :size="15" />
                          <ArchiveRestore v-else :size="15" />
                        </button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <div class="mobile-cards">
              <article v-for="barangay in barangays" :key="barangay.id" class="barangay-card">
                <div class="mobile-card-head">
                  <span class="row-icon"><MapPin :size="17" /></span>
                  <div>
                    <strong>{{ barangay.name }}</strong>
                    <small>{{ barangay.psgc_code }} · {{ barangay.municipality_city }}</small>
                  </div>
                  <span class="status-dot" :class="barangay.is_active ? 'active' : 'inactive'"></span>
                </div>

                <div class="mobile-card-grid">
                  <div>
                    <span>{{ t('barangays.primaryStation') }}</span>
                    <strong>{{ barangay.primary_station?.name || t('barangays.notAssigned') }}</strong>
                  </div>
                  <div>
                    <span>{{ t('barangays.incidents') }}</span>
                    <strong>{{ barangay.statistics?.incidents ?? 0 }}</strong>
                  </div>
                  <div>
                    <span>{{ t('barangays.lastIncident') }}</span>
                    <strong>{{ formatDate(barangay.statistics?.last_incident_at) }}</strong>
                  </div>
                  <div>
                    <span>{{ t('barangays.status') }}</span>
                    <strong>{{ barangay.is_active ? t('barangays.active') : t('barangays.inactive') }}</strong>
                  </div>
                </div>

                <div class="mobile-actions">
                  <button type="button" class="mobile-action edit" @click="openEdit(barangay)">
                    <Pencil :size="15" /> {{ t('barangays.edit') }}
                  </button>
                  <button
                    type="button"
                    class="mobile-action"
                    :class="barangay.is_active ? 'deactivate' : 'activate'"
                    @click="askToggle(barangay)"
                  >
                    <Archive v-if="barangay.is_active" :size="15" />
                    <ArchiveRestore v-else :size="15" />
                    {{ barangay.is_active ? t('barangays.deactivate') : t('barangays.activate') }}
                  </button>
                </div>
              </article>
            </div>
          </template>

          <div v-else class="empty-state">
            <span class="empty-icon"><MapPinned :size="23" /></span>
            <h3>{{ appliedHasFilters ? t('barangays.noMatches') : t('barangays.noBarangays') }}</h3>
            <p>{{ appliedHasFilters ? t('barangays.noMatchesHelp') : t('barangays.noBarangaysHelp') }}</p>
            <button v-if="appliedHasFilters" type="button" class="secondary-btn" @click="resetFilters">
              <RotateCcw :size="15" />
              {{ t('barangays.clearFilters') }}
            </button>
            <button v-else type="button" class="primary-btn" @click="openCreate">
              <Plus :size="15" />
              {{ t('barangays.newBarangay') }}
            </button>
          </div>

          <div v-if="meta.total > 0" class="pagination-bar">
            <span>{{ resultRange }}</span>
            <div class="pagination-actions">
              <button type="button" :disabled="meta.current_page <= 1 || loading" @click="goPage(meta.current_page - 1)">
                <ChevronLeft :size="16" />
              </button>
              <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
              <button type="button" :disabled="meta.current_page >= meta.last_page || loading" @click="goPage(meta.current_page + 1)">
                <ChevronRight :size="16" />
              </button>
            </div>
          </div>
        </section>
      </main>

      <Transition name="modal-fade">
        <div v-if="editorOpen" class="modal-backdrop" @click.self="closeEditor">
          <section class="editor-modal" role="dialog" aria-modal="true" :aria-label="editorTitle">
            <header class="modal-header">
              <div class="modal-heading">
                <span class="modal-heading-icon"><MapPinned :size="20" /></span>
                <div>
                  <span class="modal-eyebrow">{{ t('barangays.coverageRecord') }}</span>
                  <h2>{{ editorTitle }}</h2>
                  <p>{{ t('barangays.formHelp') }}</p>
                </div>
              </div>
              <button type="button" class="modal-close" :aria-label="t('barangays.close')" :disabled="saving" @click="closeEditor">
                <span aria-hidden="true"></span>
              </button>
            </header>

            <form class="modal-form" @submit.prevent="saveBarangay">
              <div class="modal-scroll">
              <section class="form-section">
                <div class="section-title-row">
                  <span class="section-icon blue"><BadgeCheck :size="17" /></span>
                  <div>
                    <strong>{{ t('barangays.identity') }}</strong>
                    <small>{{ t('barangays.identityHelp') }}</small>
                  </div>
                </div>

                <div class="form-grid">
                  <label class="field">
                    <span>{{ t('barangays.psgcCode') }} *</span>
                    <input v-model.trim="form.psgc_code" type="text" maxlength="10" required :placeholder="t('barangays.psgcPlaceholder')" />
                  </label>
                  <label class="field">
                    <span>{{ t('barangays.name') }} *</span>
                    <input v-model.trim="form.name" type="text" maxlength="160" required />
                  </label>
                  <label class="field">
                    <span>{{ t('barangays.municipality') }} *</span>
                    <input v-model.trim="form.municipality_city" type="text" maxlength="160" required />
                  </label>
                  <label class="field">
                    <span>{{ t('barangays.municipalityPsgc') }}</span>
                    <input v-model.trim="form.municipality_psgc_code" type="text" maxlength="10" :placeholder="t('barangays.optional')" />
                  </label>
                  <label class="field full-span">
                    <span>{{ t('barangays.province') }} *</span>
                    <input v-model.trim="form.province" type="text" maxlength="100" required :readonly="Boolean(filterOptions.province)" />
                  </label>
                </div>
              </section>

              <section class="form-section">
                <div class="section-title-row">
                  <span class="section-icon red"><Building2 :size="17" /></span>
                  <div>
                    <strong>{{ t('barangays.coverageAssignment') }}</strong>
                    <small>{{ t('barangays.coverageAssignmentHelp') }}</small>
                  </div>
                </div>

                <label class="field">
                  <span>{{ t('barangays.primaryStation') }}</span>
                  <select v-model="form.primary_station_id">
                    <option value="">{{ t('barangays.notAssigned') }}</option>
                    <option v-for="station in filterOptions.stations" :key="station.id" :value="String(station.id)">
                      {{ stationLabel(station) }}
                    </option>
                  </select>
                </label>

                <div class="coverage-note">
                  <ShieldCheck :size="16" />
                  <span>{{ t('barangays.assignmentSafety') }}</span>
                </div>
              </section>

              <section class="form-section">
                <div class="section-title-row">
                  <span class="section-icon purple"><Crosshair :size="17" /></span>
                  <div>
                    <strong>{{ t('barangays.centroid') }}</strong>
                    <small>{{ t('barangays.centroidHelp') }}</small>
                  </div>
                </div>

                <div class="form-grid">
                  <label class="field">
                    <span>{{ t('barangays.latitude') }}</span>
                    <input v-model="form.centroid_latitude" type="number" min="-90" max="90" step="0.0000001" />
                  </label>
                  <label class="field">
                    <span>{{ t('barangays.longitude') }}</span>
                    <input v-model="form.centroid_longitude" type="number" min="-180" max="180" step="0.0000001" />
                  </label>
                </div>
              </section>

              <section class="status-toggle-card">
                <div>
                  <strong>{{ t('barangays.activeRecord') }}</strong>
                  <small>{{ t('barangays.activeRecordHelp') }}</small>
                </div>
                <label class="switch">
                  <input v-model="form.is_active" type="checkbox" />
                  <span></span>
                </label>
              </section>
              </div>

              <footer class="modal-footer">
                <button type="button" class="secondary-btn" :disabled="saving" @click="closeEditor">
                  {{ t('barangays.cancel') }}
                </button>
                <button type="submit" class="primary-btn" :disabled="saving">
                  <LoaderCircle v-if="saving" :size="16" class="spinning" />
                  <Save v-else :size="16" />
                  {{ saving ? t('barangays.saving') : t('barangays.save') }}
                </button>
              </footer>
            </form>
          </section>
        </div>
      </Transition>

      <ConfirmationModal
        v-model="confirm.open"
        :variant="confirm.variant"
        :title="confirm.title"
        :description="confirm.description"
        :confirm-text="confirm.confirmText"
        :loading="confirm.loading"
        :close-on-confirm="false"
        @confirm="runConfirm"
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
  Archive,
  ArchiveRestore,
  BadgeCheck,
  Building2,
  CheckCircle2,
  ChevronLeft,
  ChevronRight,
  CircleAlert,
  CircleOff,
  Crosshair,
  Filter,
  Flame,
  LoaderCircle,
  MapPin,
  MapPinned,
  Pencil,
  Plus,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  ShieldCheck,
  SlidersHorizontal,
  TriangleAlert,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import ConfirmationModal from "../components/ConfirmationModal.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import {
  createBarangay,
  fetchBarangays,
  toggleBarangayActive,
  updateBarangay,
} from "../services/barangays";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "barangays.pageTitle": "Barangays & Coverage",
    "barangays.refresh": "Refresh",
    "barangays.refreshing": "Refreshing...",
    "barangays.newBarangay": "New Barangay",
    "barangays.eyebrow": "Provincial jurisdiction master data",
    "barangays.title": "Barangay coverage directory",
    "barangays.help": "Maintain real barangay records used for structured incident locations, station coverage, and province-wide operational analytics.",
    "barangays.dispatchNote": "Primary station is coverage metadata only. Actual dispatch still requires BFP approval.",
    "barangays.summaryAria": "Barangay coverage summary",
    "barangays.active": "Active",
    "barangays.activeHelp": "Available for current operational use",
    "barangays.assigned": "With primary station",
    "barangays.assignedHelp": "Coverage responsibility recorded",
    "barangays.unassigned": "Unassigned",
    "barangays.unassignedHelp": "Needs a primary coverage station",
    "barangays.linkedIncidents": "Linked incidents",
    "barangays.linkedIncidentsHelp": "Distinct official incidents linked by PSGC",
    "barangays.directoryEyebrow": "Directory controls",
    "barangays.directoryTitle": "Find and organize barangays",
    "barangays.filtersChanged": "Filters changed",
    "barangays.searchLabel": "Search",
    "barangays.searchPlaceholder": "PSGC, barangay, or municipality...",
    "barangays.municipality": "Municipality / City",
    "barangays.allMunicipalities": "All municipalities / cities",
    "barangays.primaryStation": "Primary station",
    "barangays.allStations": "All stations",
    "barangays.status": "Status",
    "barangays.allStatuses": "All statuses",
    "barangays.inactive": "Inactive",
    "barangays.sort": "Sort",
    "barangays.sortNameAsc": "Barangay A–Z",
    "barangays.sortNameDesc": "Barangay Z–A",
    "barangays.sortIncidents": "Most incidents",
    "barangays.sortRecent": "Most recent incident",
    "barangays.rows": "Rows",
    "barangays.reset": "Reset",
    "barangays.apply": "Apply",
    "barangays.coverageEyebrow": "Operational coverage",
    "barangays.coverageTitle": "Barangay directory",
    "barangays.coverageHelp": "Incident totals are derived from real reports linked to official incidents using barangay PSGC codes.",
    "barangays.loadError": "Unable to load barangays",
    "barangays.retry": "Retry",
    "barangays.barangay": "Barangay",
    "barangays.incidents": "Incidents",
    "barangays.lastIncident": "Last incident",
    "barangays.actions": "Actions",
    "barangays.notAssigned": "Not assigned",
    "barangays.edit": "Edit",
    "barangays.deactivate": "Deactivate",
    "barangays.activate": "Activate",
    "barangays.noMatches": "No barangays match these filters",
    "barangays.noMatchesHelp": "Adjust or clear the current search and coverage filters.",
    "barangays.noBarangays": "No barangay records yet",
    "barangays.noBarangaysHelp": "Create the first barangay master record for this province.",
    "barangays.clearFilters": "Clear filters",
    "barangays.coverageRecord": "Coverage record",
    "barangays.createTitle": "Create barangay",
    "barangays.editTitle": "Edit barangay",
    "barangays.formHelp": "Use official administrative-area information. Avoid population or area estimates unless sourced and maintained elsewhere.",
    "barangays.close": "Close barangay editor",
    "barangays.identity": "Administrative identity",
    "barangays.identityHelp": "PSGC identity keeps report locations consistent even when names are similar.",
    "barangays.psgcCode": "Barangay PSGC code",
    "barangays.psgcPlaceholder": "10-digit PSGC code",
    "barangays.name": "Barangay name",
    "barangays.municipalityPsgc": "Municipality PSGC code",
    "barangays.optional": "Optional",
    "barangays.province": "Province",
    "barangays.coverageAssignment": "Coverage assignment",
    "barangays.coverageAssignmentHelp": "Choose the station normally responsible for initial coverage coordination.",
    "barangays.assignmentSafety": "This assignment is a directory recommendation and does not automatically dispatch a station to an incident.",
    "barangays.centroid": "Map reference point",
    "barangays.centroidHelp": "Optional centroid coordinates can support future barangay map and alert features.",
    "barangays.latitude": "Latitude",
    "barangays.longitude": "Longitude",
    "barangays.activeRecord": "Active barangay record",
    "barangays.activeRecordHelp": "Inactive records remain preserved for historical references.",
    "barangays.cancel": "Cancel",
    "barangays.save": "Save Barangay",
    "barangays.saving": "Saving...",
    "barangays.saveSuccess": "Barangay saved",
    "barangays.createdHelp": "The barangay is now available in the provincial coverage directory.",
    "barangays.updatedHelp": "The barangay coverage record was updated.",
    "barangays.saveError": "Unable to save barangay",
    "barangays.deactivateTitle": "Deactivate this barangay?",
    "barangays.deactivateHelp": "The record will stay in history but will no longer be treated as active operational master data.",
    "barangays.deactivateConfirm": "Deactivate",
    "barangays.activateTitle": "Activate this barangay?",
    "barangays.activateHelp": "The record will return to active operational use.",
    "barangays.activateConfirm": "Activate",
    "barangays.statusUpdated": "Barangay status updated",
    "barangays.statusUpdatedHelp": "The barangay lifecycle status was updated successfully.",
    "barangays.statusError": "Unable to update barangay status",
    "barangays.noDate": "No recorded incident",
    "barangays.results": "{from}–{to} of {total}",
    "barangays.zeroResults": "0 results",
  },
  fil: {
    "barangays.pageTitle": "Mga Barangay at Coverage",
    "barangays.refresh": "I-refresh",
    "barangays.refreshing": "Nagre-refresh...",
    "barangays.newBarangay": "Bagong Barangay",
    "barangays.eyebrow": "Provincial jurisdiction master data",
    "barangays.title": "Directory ng barangay coverage",
    "barangays.help": "Pamahalaan ang totoong barangay records para sa structured incident locations, station coverage, at province-wide operational analytics.",
    "barangays.dispatchNote": "Coverage metadata lamang ang primary station. Kailangan pa rin ng BFP approval ang aktuwal na dispatch.",
    "barangays.summaryAria": "Buod ng barangay coverage",
    "barangays.active": "Aktibo",
    "barangays.activeHelp": "Magagamit sa kasalukuyang operations",
    "barangays.assigned": "May primary station",
    "barangays.assignedHelp": "May naka-record na coverage responsibility",
    "barangays.unassigned": "Walang assignment",
    "barangays.unassignedHelp": "Kailangan ng primary coverage station",
    "barangays.linkedIncidents": "Naka-link na incidents",
    "barangays.linkedIncidentsHelp": "Distinct official incidents na naka-link sa PSGC",
    "barangays.directoryEyebrow": "Directory controls",
    "barangays.directoryTitle": "Hanapin at ayusin ang mga barangay",
    "barangays.filtersChanged": "May binagong filters",
    "barangays.searchLabel": "Hanapin",
    "barangays.searchPlaceholder": "PSGC, barangay, o munisipalidad...",
    "barangays.municipality": "Munisipalidad / Lungsod",
    "barangays.allMunicipalities": "Lahat ng munisipalidad / lungsod",
    "barangays.primaryStation": "Primary station",
    "barangays.allStations": "Lahat ng stations",
    "barangays.status": "Status",
    "barangays.allStatuses": "Lahat ng status",
    "barangays.inactive": "Hindi aktibo",
    "barangays.sort": "Ayos",
    "barangays.sortNameAsc": "Barangay A–Z",
    "barangays.sortNameDesc": "Barangay Z–A",
    "barangays.sortIncidents": "Pinakamaraming incidents",
    "barangays.sortRecent": "Pinakabagong incident",
    "barangays.rows": "Rows",
    "barangays.reset": "I-reset",
    "barangays.apply": "Ilapat",
    "barangays.coverageEyebrow": "Operational coverage",
    "barangays.coverageTitle": "Barangay directory",
    "barangays.coverageHelp": "Ang incident totals ay mula sa totoong reports na naka-link sa official incidents gamit ang barangay PSGC codes.",
    "barangays.loadError": "Hindi ma-load ang mga barangay",
    "barangays.retry": "Subukan muli",
    "barangays.barangay": "Barangay",
    "barangays.incidents": "Incidents",
    "barangays.lastIncident": "Huling incident",
    "barangays.actions": "Actions",
    "barangays.notAssigned": "Walang assignment",
    "barangays.edit": "I-edit",
    "barangays.deactivate": "I-deactivate",
    "barangays.activate": "I-activate",
    "barangays.noMatches": "Walang barangay na tugma sa filters",
    "barangays.noMatchesHelp": "Baguhin o i-clear ang kasalukuyang search at coverage filters.",
    "barangays.noBarangays": "Wala pang barangay records",
    "barangays.noBarangaysHelp": "Gumawa ng unang barangay master record para sa probinsya.",
    "barangays.clearFilters": "I-clear ang filters",
    "barangays.coverageRecord": "Coverage record",
    "barangays.createTitle": "Gumawa ng barangay",
    "barangays.editTitle": "I-edit ang barangay",
    "barangays.formHelp": "Gamitin ang opisyal na administrative-area information. Huwag maglagay ng population o area estimate kung walang maaasahang source.",
    "barangays.close": "Isara ang barangay editor",
    "barangays.identity": "Administrative identity",
    "barangays.identityHelp": "Pinapanatili ng PSGC ang consistent na report locations kahit magkahawig ang mga pangalan.",
    "barangays.psgcCode": "Barangay PSGC code",
    "barangays.psgcPlaceholder": "10-digit PSGC code",
    "barangays.name": "Pangalan ng barangay",
    "barangays.municipalityPsgc": "Municipality PSGC code",
    "barangays.optional": "Opsyonal",
    "barangays.province": "Probinsya",
    "barangays.coverageAssignment": "Coverage assignment",
    "barangays.coverageAssignmentHelp": "Piliin ang station na karaniwang responsable sa unang coverage coordination.",
    "barangays.assignmentSafety": "Directory recommendation lamang ang assignment na ito at hindi nito awtomatikong dini-dispatch ang station.",
    "barangays.centroid": "Map reference point",
    "barangays.centroidHelp": "Maaaring gamitin ang optional centroid coordinates sa future barangay map at alert features.",
    "barangays.latitude": "Latitude",
    "barangays.longitude": "Longitude",
    "barangays.activeRecord": "Aktibong barangay record",
    "barangays.activeRecordHelp": "Mananatili sa history ang inactive records para sa historical references.",
    "barangays.cancel": "Kanselahin",
    "barangays.save": "I-save ang Barangay",
    "barangays.saving": "Sine-save...",
    "barangays.saveSuccess": "Na-save ang barangay",
    "barangays.createdHelp": "Available na ang barangay sa provincial coverage directory.",
    "barangays.updatedHelp": "Na-update ang barangay coverage record.",
    "barangays.saveError": "Hindi ma-save ang barangay",
    "barangays.deactivateTitle": "I-deactivate ang barangay na ito?",
    "barangays.deactivateHelp": "Mananatili ang record sa history pero hindi na ito ituturing na active operational master data.",
    "barangays.deactivateConfirm": "I-deactivate",
    "barangays.activateTitle": "I-activate ang barangay na ito?",
    "barangays.activateHelp": "Babalik ang record sa active operational use.",
    "barangays.activateConfirm": "I-activate",
    "barangays.statusUpdated": "Na-update ang barangay status",
    "barangays.statusUpdatedHelp": "Matagumpay na na-update ang lifecycle status ng barangay.",
    "barangays.statusError": "Hindi ma-update ang barangay status",
    "barangays.noDate": "Walang recorded incident",
    "barangays.results": "{from}–{to} sa {total}",
    "barangays.zeroResults": "0 resulta",
  },
};

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

const barangays = ref([]);
const summary = reactive({
  total: 0,
  active: 0,
  assigned: 0,
  unassigned: 0,
  linked_incidents: 0,
});
const filterOptions = reactive({
  municipalities: [],
  stations: [],
  province: "",
});
const meta = reactive({
  current_page: 1,
  last_page: 1,
  per_page: 20,
  total: 0,
  from: null,
  to: null,
});

const defaultFilters = () => ({
  search: "",
  municipality: "",
  station_id: "",
  status: "",
  sort: "name_asc",
  per_page: 20,
});

const draft = reactive(defaultFilters());
const applied = reactive(defaultFilters());
const initialLoading = ref(true);
const loading = ref(false);
const refreshing = ref(false);
const loadError = ref("");
let loadRequestId = 0;

const editorOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const form = reactive({
  psgc_code: "",
  name: "",
  municipality_city: "",
  municipality_psgc_code: "",
  province: "",
  primary_station_id: "",
  centroid_latitude: "",
  centroid_longitude: "",
  is_active: true,
});

const confirm = reactive({
  open: false,
  variant: "warning",
  title: "",
  description: "",
  confirmText: "",
  loading: false,
  action: null,
});

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const hasDraftChanges = computed(() =>
  JSON.stringify({ ...draft }) !== JSON.stringify({ ...applied }),
);
const appliedHasFilters = computed(() =>
  Boolean(
    applied.search ||
      applied.municipality ||
      applied.station_id ||
      applied.status ||
      applied.sort !== "name_asc" ||
      applied.per_page !== 20,
  ),
);
const editorTitle = computed(() =>
  editingId.value ? t("barangays.editTitle") : t("barangays.createTitle"),
);
const resultRange = computed(() => {
  if (!meta.total) return t("barangays.zeroResults");
  return t("barangays.results", {
    from: meta.from ?? 0,
    to: meta.to ?? 0,
    total: meta.total,
  });
});

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}

function firstMessage(error, fallback) {
  return firstApiError(error, fallback);
}

function stationLabel(station) {
  const suffix = station.municipality_city ? ` · ${station.municipality_city}` : "";
  return `${station.code ? `${station.code} — ` : ""}${station.name}${suffix}`;
}

function formatDate(value) {
  if (!value) return t("barangays.noDate");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("barangays.noDate");
  return new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "short",
    day: "numeric",
  }).format(date);
}

function queryParams(page = meta.current_page || 1) {
  return {
    page,
    per_page: applied.per_page,
    ...(applied.search ? { search: applied.search } : {}),
    ...(applied.municipality ? { municipality: applied.municipality } : {}),
    ...(applied.station_id ? { station_id: applied.station_id } : {}),
    ...(applied.status ? { status: applied.status } : {}),
    ...(applied.sort ? { sort: applied.sort } : {}),
  };
}

async function loadBarangays({ page = 1, silent = false } = {}) {
  const requestId = ++loadRequestId;
  if (!silent) {
    loading.value = true;
    loadError.value = "";
  }

  try {
    const data = await fetchBarangays(queryParams(page));
    if (requestId !== loadRequestId) return;

    barangays.value = data.barangays || [];
    Object.assign(summary, data.summary || {});
    filterOptions.municipalities = data.filter_options?.municipalities || [];
    filterOptions.stations = data.filter_options?.stations || [];
    filterOptions.province = data.filter_options?.province || "";
    Object.assign(meta, data.meta || {});

    if (!form.province && filterOptions.province) {
      form.province = filterOptions.province;
    }
  } catch (error) {
    if (requestId !== loadRequestId) return;
    if (!silent) {
      loadError.value = firstMessage(error, t("barangays.loadError"));
    }
  } finally {
    if (requestId === loadRequestId) {
      loading.value = false;
      initialLoading.value = false;
    }
  }
}

async function refreshPage() {
  if (refreshing.value) return;
  refreshing.value = true;
  try {
    await loadBarangays({ page: meta.current_page || 1, silent: false });
  } finally {
    refreshing.value = false;
  }
}

function applyFilters() {
  Object.assign(applied, { ...draft });
  loadBarangays({ page: 1 });
}

function resetFilters() {
  const reset = defaultFilters();
  Object.assign(draft, reset);
  Object.assign(applied, reset);
  loadBarangays({ page: 1 });
}

function goPage(page) {
  const target = Math.max(1, Math.min(meta.last_page || 1, page));
  if (target === meta.current_page || loading.value) return;
  loadBarangays({ page: target });
}

function resetForm() {
  Object.assign(form, {
    psgc_code: "",
    name: "",
    municipality_city: "",
    municipality_psgc_code: "",
    province: filterOptions.province || "",
    primary_station_id: "",
    centroid_latitude: "",
    centroid_longitude: "",
    is_active: true,
  });
}

function openCreate() {
  editingId.value = null;
  resetForm();
  editorOpen.value = true;
}

function openEdit(barangay) {
  editingId.value = barangay.id;
  Object.assign(form, {
    psgc_code: barangay.psgc_code || "",
    name: barangay.name || "",
    municipality_city: barangay.municipality_city || "",
    municipality_psgc_code: barangay.municipality_psgc_code || "",
    province: barangay.province || filterOptions.province || "",
    primary_station_id: barangay.primary_station?.id ? String(barangay.primary_station.id) : "",
    centroid_latitude: barangay.centroid?.latitude ?? "",
    centroid_longitude: barangay.centroid?.longitude ?? "",
    is_active: barangay.is_active !== false,
  });
  editorOpen.value = true;
}

function closeEditor() {
  if (saving.value) return;
  editorOpen.value = false;
  editingId.value = null;
}

function formPayload() {
  return {
    psgc_code: form.psgc_code,
    name: form.name,
    municipality_city: form.municipality_city,
    municipality_psgc_code: form.municipality_psgc_code || null,
    province: form.province,
    primary_station_id: form.primary_station_id ? Number(form.primary_station_id) : null,
    centroid_latitude: form.centroid_latitude === "" ? null : Number(form.centroid_latitude),
    centroid_longitude: form.centroid_longitude === "" ? null : Number(form.centroid_longitude),
    is_active: Boolean(form.is_active),
  };
}

async function saveBarangay() {
  if (saving.value) return;
  saving.value = true;
  const wasEditing = Boolean(editingId.value);

  try {
    if (editingId.value) {
      await updateBarangay(editingId.value, formPayload());
    } else {
      await createBarangay(formPayload());
    }

    editorOpen.value = false;
    editingId.value = null;
    notify(
      "success",
      t("barangays.saveSuccess"),
      wasEditing ? t("barangays.updatedHelp") : t("barangays.createdHelp"),
    );
    await loadBarangays({ page: wasEditing ? meta.current_page : 1, silent: true });
  } catch (error) {
    notify("error", t("barangays.saveError"), firstMessage(error, t("barangays.saveError")));
  } finally {
    saving.value = false;
  }
}

function askToggle(barangay) {
  confirm.open = true;
  confirm.variant = barangay.is_active ? "warning" : "primary";
  confirm.title = barangay.is_active
    ? t("barangays.deactivateTitle")
    : t("barangays.activateTitle");
  confirm.description = barangay.is_active
    ? t("barangays.deactivateHelp")
    : t("barangays.activateHelp");
  confirm.confirmText = barangay.is_active
    ? t("barangays.deactivateConfirm")
    : t("barangays.activateConfirm");
  confirm.action = { type: "toggle", barangay };
}

async function runConfirm() {
  if (!confirm.action || confirm.loading) return;
  confirm.loading = true;
  try {
    if (confirm.action.type === "toggle") {
      const data = await toggleBarangayActive(confirm.action.barangay.id);
      const index = barangays.value.findIndex((item) => item.id === data.barangay?.id);
      if (index >= 0 && data.barangay) barangays.value[index] = data.barangay;
      confirm.open = false;
      confirm.action = null;
      notify("success", t("barangays.statusUpdated"), t("barangays.statusUpdatedHelp"));
      await loadBarangays({ page: meta.current_page, silent: true });
    }
  } catch (error) {
    notify("error", t("barangays.statusError"), firstMessage(error, t("barangays.statusError")));
  } finally {
    confirm.loading = false;
  }
}

let previousOverflow = "";
watch(editorOpen, (open) => {
  if (typeof document === "undefined") return;
  if (open) {
    previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
  } else {
    document.body.style.overflow = previousOverflow;
  }
});

function handleKeydown(event) {
  if (event.key === "Escape" && editorOpen.value && !saving.value) closeEditor();
}

onMounted(() => {
  window.addEventListener("keydown", handleKeydown);
  loadBarangays({ page: 1 });
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeydown);
  if (typeof document !== "undefined") document.body.style.overflow = previousOverflow;
});
</script>

<style scoped>
.admin-page {
  min-height: 100%;
  background: var(--bg-primary);
  color: var(--text-primary);
}

.page-content {
  width: min(100%, 1500px);
  margin: 0 auto;
  padding: 1.25rem clamp(1rem, 2.4vw, 1.6rem) 2rem;
}

.refresh-btn,
.secondary-btn,
.primary-btn,
.apply-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.38rem;
  min-height: 2.35rem;
  padding: 0.5rem 0.68rem;
  border-radius: 0.62rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.refresh-btn,
.secondary-btn {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.refresh-btn:hover:not(:disabled),
.secondary-btn:hover:not(:disabled) {
  border-color: rgba(220, 38, 38, 0.28);
  background: var(--bg-primary);
}

.primary-btn,
.apply-btn {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.primary-btn:hover:not(:disabled),
.apply-btn:hover:not(:disabled) {
  background: #b91c1c;
  border-color: #b91c1c;
}

button:disabled {
  opacity: 0.52;
  cursor: not-allowed;
}

.intro-card,
.filters-card,
.directory-card {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  border-radius: 0.95rem;
  box-shadow: 0 8px 22px rgba(15, 23, 42, 0.035);
}

.intro-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) minmax(220px, 320px);
  gap: 0.8rem;
  align-items: center;
  padding: 0.9rem;
}

.intro-icon,
.empty-icon {
  display: grid;
  place-items: center;
  width: 2.8rem;
  height: 2.8rem;
  border-radius: 0.8rem;
  background: rgba(220, 38, 38, 0.09);
  color: #dc2626;
}

.eyebrow,
.modal-eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-overline);
  font-weight: 850;
  letter-spacing: 0.075em;
  text-transform: uppercase;
}

.intro-copy h1,
.filters-heading h2,
.directory-heading h2,
.modal-header h2 {
  margin: 0.1rem 0 0;
  font-size: var(--bfp-font-section-title);
  letter-spacing: -0.025em;
}

.intro-copy p,
.directory-heading p,
.modal-header p {
  margin: 0.25rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-body);
  line-height: 1.45;
}

.intro-note {
  display: flex;
  gap: 0.45rem;
  align-items: flex-start;
  padding: 0.65rem 0.7rem;
  border: 1px solid rgba(59, 130, 246, 0.16);
  border-radius: 0.75rem;
  background: rgba(59, 130, 246, 0.055);
  color: var(--text-secondary);
  font-size: var(--bfp-font-caption);
  line-height: 1.4;
}

.intro-note svg { color: #2563eb; flex: 0 0 auto; }

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.75rem;
  margin: 0.8rem 0;
}

.summary-card {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  min-width: 0;
  padding: 0.78rem;
  border: 1px solid var(--border-light);
  border-radius: 0.82rem;
  background: var(--bg-secondary);
}

.summary-card > div { min-width: 0; }
.summary-icon,
.section-icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  border-radius: 0.72rem;
}
.summary-icon { width: 2.55rem; height: 2.55rem; }
.summary-icon.green { background: rgba(22, 163, 74, 0.1); color: #16a34a; }
.summary-icon.blue { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
.summary-icon.amber { background: rgba(217, 119, 6, 0.1); color: #d97706; }
.summary-icon.red { background: rgba(220, 38, 38, 0.1); color: #dc2626; }
.summary-label { display: block; color: var(--text-secondary); font-size: var(--bfp-font-caption); font-weight: 720; }
.summary-card strong { display: block; margin-top: 0.05rem; font-size: 1.32rem; line-height: 1.1; }
.summary-card small { display: block; margin-top: 0.14rem; color: var(--text-tertiary); font-size: var(--bfp-font-micro); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

.filters-card,
.directory-card { padding: 0.9rem; }
.filters-card { margin-bottom: 0.8rem; }
.filters-heading,
.directory-heading,
.pagination-bar,
.filter-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.7rem;
}

.pending-filter,
.result-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.3rem 0.52rem;
  border-radius: 999px;
  background: rgba(217, 119, 6, 0.09);
  color: #b45309;
  font-size: var(--bfp-font-micro);
  font-weight: 800;
}

.result-pill { background: var(--bg-primary); color: var(--text-secondary); border: 1px solid var(--border-light); }

.filter-grid {
  display: grid;
  grid-template-columns: minmax(220px, 1.5fr) repeat(3, minmax(150px, 0.9fr)) minmax(150px, 0.85fr) 86px;
  gap: 0.62rem;
  margin-top: 0.75rem;
}

.field { display: grid; gap: 0.28rem; min-width: 0; }
.field > span { color: var(--text-secondary); font-size: var(--bfp-font-caption); font-weight: 760; }
.field input,
.field select {
  width: 100%;
  min-height: 2.35rem;
  padding: 0.5rem 0.62rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  outline: none;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-body);
}
.field input:focus,
.field select:focus { border-color: rgba(220, 38, 38, 0.48); box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.07); }
.input-icon-wrap { position: relative; }
.input-icon-wrap svg { position: absolute; left: 0.65rem; top: 50%; transform: translateY(-50%); color: var(--text-tertiary); pointer-events: none; }
.input-icon-wrap input { padding-left: 2rem; }
.filter-actions { justify-content: flex-end; margin-top: 0.68rem; }

.directory-heading { align-items: flex-start; margin-bottom: 0.65rem; }
.directory-heading > div { min-width: 0; }

.load-error {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  margin: 0.7rem 0;
  padding: 0.72rem 0.8rem;
  border: 1px solid rgba(220, 38, 38, 0.22);
  border-radius: 0.8rem;
  background: rgba(220, 38, 38, 0.045);
}
.load-error-icon { display: grid; width: 2.3rem; height: 2.3rem; place-items: center; border-radius: 0.7rem; background: rgba(220, 38, 38, 0.09); color: #dc2626; }
.load-error strong { display: block; }
.load-error p { margin: 0.12rem 0 0; color: var(--text-secondary); font-size: var(--bfp-font-caption); }

.desktop-table-wrap { overflow-x: auto; border: 1px solid var(--border-light); border-radius: 0.78rem; }
.data-table { width: 100%; min-width: 1040px; border-collapse: collapse; background: var(--bg-secondary); }
.data-table thead { background: var(--bg-primary); }
.data-table th,
.data-table td { padding: 0.68rem 0.72rem; text-align: left; border-bottom: 1px solid var(--border-light); vertical-align: middle; }
.data-table th { color: var(--text-secondary); font-size: var(--bfp-font-micro); font-weight: 850; letter-spacing: 0.04em; text-transform: uppercase; }
.data-table td { font-size: var(--bfp-font-body); }
.data-table tbody tr:last-child td { border-bottom: 0; }
.data-table tbody tr:hover { background: color-mix(in srgb, var(--bg-primary) 70%, transparent); }
.barangay-cell,
.station-cell { display: flex; align-items: center; gap: 0.52rem; }
.row-icon { display: grid; place-items: center; width: 2rem; height: 2rem; flex: 0 0 auto; border-radius: 0.6rem; background: rgba(220, 38, 38, 0.08); color: #dc2626; }
.barangay-cell strong,
.station-cell strong,
.cell-primary { display: block; color: var(--text-primary); font-size: var(--bfp-font-label); }
.barangay-cell small,
.station-cell small,
.cell-secondary { display: block; margin-top: 0.1rem; color: var(--text-tertiary); font-size: var(--bfp-font-micro); }
.station-cell svg { color: #2563eb; }
.unassigned-badge,
.status-badge,
.incident-count { display: inline-flex; align-items: center; gap: 0.28rem; border-radius: 999px; font-size: var(--bfp-font-micro); font-weight: 800; }
.unassigned-badge { padding: 0.28rem 0.46rem; background: rgba(217, 119, 6, 0.09); color: #b45309; }
.incident-count { color: #dc2626; }
.status-badge { padding: 0.28rem 0.48rem; }
.status-badge.active { background: rgba(22, 163, 74, 0.09); color: #15803d; }
.status-badge.inactive { background: rgba(100, 116, 139, 0.11); color: #64748b; }
.actions-head { width: 92px; }
.row-actions { display: flex; gap: 0.35rem; }
.icon-action { display: grid; place-items: center; width: 2rem; height: 2rem; border: 1px solid var(--border-light); border-radius: 0.58rem; background: var(--bg-primary); cursor: pointer; }
.icon-action.edit { color: #2563eb; }
.icon-action.deactivate { color: #d97706; }
.icon-action.activate { color: #16a34a; }
.icon-action:hover { border-color: currentColor; }

.mobile-cards { display: none; }
.barangay-card { padding: 0.72rem; border: 1px solid var(--border-light); border-radius: 0.78rem; background: var(--bg-secondary); }
.mobile-card-head { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 0.52rem; align-items: center; }
.mobile-card-head strong { display: block; font-size: var(--bfp-font-label); }
.mobile-card-head small { display: block; margin-top: 0.08rem; color: var(--text-tertiary); font-size: var(--bfp-font-micro); }
.status-dot { width: 0.55rem; height: 0.55rem; border-radius: 999px; }
.status-dot.active { background: #16a34a; }
.status-dot.inactive { background: #94a3b8; }
.mobile-card-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.55rem; margin-top: 0.65rem; padding-top: 0.65rem; border-top: 1px solid var(--border-light); }
.mobile-card-grid span { display: block; color: var(--text-tertiary); font-size: var(--bfp-font-micro); }
.mobile-card-grid strong { display: block; margin-top: 0.1rem; font-size: var(--bfp-font-caption); }
.mobile-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.45rem; margin-top: 0.65rem; }
.mobile-action { display: inline-flex; align-items: center; justify-content: center; gap: 0.3rem; min-height: 2.2rem; border: 1px solid var(--border-light); border-radius: 0.58rem; background: var(--bg-primary); font: inherit; font-size: var(--bfp-font-caption); font-weight: 800; cursor: pointer; }
.mobile-action.edit { color: #2563eb; }
.mobile-action.deactivate { color: #d97706; }
.mobile-action.activate { color: #16a34a; }

.empty-state { display: grid; justify-items: center; padding: 2.7rem 1rem; text-align: center; }
.empty-state h3 { margin: 0.65rem 0 0; font-size: var(--bfp-font-section-title); }
.empty-state p { max-width: 50ch; margin: 0.28rem 0 0.75rem; color: var(--text-secondary); font-size: var(--bfp-font-body); }
.pagination-bar { margin-top: 0.72rem; color: var(--text-secondary); font-size: var(--bfp-font-caption); }
.pagination-actions { display: flex; align-items: center; gap: 0.4rem; }
.pagination-actions button { display: grid; place-items: center; width: 2rem; height: 2rem; border: 1px solid var(--border-light); border-radius: 0.55rem; background: var(--bg-primary); color: var(--text-primary); cursor: pointer; }
.pagination-actions span { min-width: 3.8rem; text-align: center; font-weight: 760; }

.skeleton { position: relative; display: block; overflow: hidden; background: var(--bg-tertiary); }
.skeleton::after { content: ""; position: absolute; inset: 0; transform: translateX(-100%); background: linear-gradient(90deg, transparent, rgba(148,163,184,.18), transparent); animation: shimmer 1.2s infinite; }
.summary-number-skeleton { width: 2.6rem; height: 1.35rem; margin-top: 0.12rem; border-radius: 0.35rem; }
.table-skeleton { border: 1px solid var(--border-light); border-radius: 0.78rem; overflow: hidden; }
.skeleton-row { display: grid; grid-template-columns: auto 1.2fr 1fr 0.6fr; gap: 0.65rem; align-items: center; padding: 0.75rem; border-bottom: 1px solid var(--border-light); }
.skeleton-row:last-child { border-bottom: 0; }
.skeleton-avatar { width: 2rem; height: 2rem; border-radius: 0.55rem; }
.skeleton-line { height: 0.7rem; border-radius: 999px; }
.skeleton-line.wide { width: 75%; }
.skeleton-line.short { width: 55%; }
@keyframes shimmer { to { transform: translateX(100%); } }
@keyframes spin { to { transform: rotate(360deg); } }
.spinning { animation: spin 0.8s linear infinite; }

.modal-backdrop { position: fixed; inset: 0; z-index: 1600; display: grid; place-items: center; padding: 1rem; background: rgba(2, 6, 23, 0.62); backdrop-filter: blur(4px); }
.editor-modal { display: flex; flex-direction: column; width: min(720px, 100%); max-height: min(calc(100dvh - 2rem), 820px); overflow: hidden; border: 1px solid var(--border-light); border-radius: 1rem; background: var(--bg-secondary); box-shadow: 0 28px 70px rgba(2, 6, 23, 0.34); }
.modal-header { display: flex; flex: 0 0 auto; justify-content: space-between; gap: 0.8rem; padding: 0.85rem 0.95rem; background: linear-gradient(135deg, #dc2626, #b91c1c); color: #fff; }
.modal-heading { display: flex; gap: 0.62rem; align-items: flex-start; min-width: 0; }
.modal-heading-icon { display: grid; place-items: center; width: 2.35rem; height: 2.35rem; flex: 0 0 auto; border-radius: 0.7rem; background: rgba(255,255,255,0.13); border: 1px solid rgba(255,255,255,0.18); }
.modal-header .modal-eyebrow,
.modal-header h2,
.modal-header p { color: #fff; }
.modal-header p { opacity: 0.82; }
.modal-close { position: relative; z-index: 2; width: 2.25rem; height: 2.25rem; flex: 0 0 auto; border: 1px solid rgba(255,255,255,.32); border-radius: 0.65rem; background: rgba(255,255,255,.13); cursor: pointer; }
.modal-close::before,
.modal-close::after { content: ""; position: absolute; top: 50%; left: 50%; width: 1rem; height: 2px; border-radius: 999px; background: #fff; box-shadow: 0 0 1px rgba(0,0,0,.2); }
.modal-close::before { transform: translate(-50%, -50%) rotate(45deg); }
.modal-close::after { transform: translate(-50%, -50%) rotate(-45deg); }
.modal-close:hover:not(:disabled) { background: rgba(255,255,255,.22); }
.modal-form { display: flex; flex: 1 1 auto; min-height: 0; flex-direction: column; overflow: hidden; }
.modal-scroll { flex: 1 1 auto; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: 0.8rem; scrollbar-gutter: stable; }
.form-section { padding: 0.72rem; border: 1px solid var(--border-light); border-radius: 0.8rem; background: var(--bg-primary); }
.form-section + .form-section,
.status-toggle-card { margin-top: 0.65rem; }
.section-title-row { display: flex; align-items: center; gap: 0.52rem; margin-bottom: 0.62rem; }
.section-icon { width: 2.15rem; height: 2.15rem; }
.section-icon.blue { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
.section-icon.red { background: rgba(220, 38, 38, 0.1); color: #dc2626; }
.section-icon.purple { background: rgba(124, 58, 237, 0.1); color: #7c3aed; }
.section-title-row strong { display: block; font-size: var(--bfp-font-label); }
.section-title-row small { display: block; margin-top: 0.05rem; color: var(--text-secondary); font-size: var(--bfp-font-micro); }
.form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.55rem; }
.full-span { grid-column: 1 / -1; }
.coverage-note { display: flex; gap: 0.4rem; margin-top: 0.55rem; padding: 0.55rem; border-radius: 0.62rem; background: rgba(59, 130, 246, 0.06); color: var(--text-secondary); font-size: var(--bfp-font-micro); line-height: 1.4; }
.coverage-note svg { flex: 0 0 auto; color: #2563eb; }
.status-toggle-card { display: flex; align-items: center; justify-content: space-between; gap: 0.7rem; padding: 0.72rem; border: 1px solid var(--border-light); border-radius: 0.8rem; background: var(--bg-primary); }
.status-toggle-card strong { display: block; font-size: var(--bfp-font-label); }
.status-toggle-card small { display: block; margin-top: 0.08rem; color: var(--text-secondary); font-size: var(--bfp-font-micro); }
.switch { position: relative; width: 2.7rem; height: 1.5rem; flex: 0 0 auto; }
.switch input { position: absolute; opacity: 0; pointer-events: none; }
.switch span { position: absolute; inset: 0; border-radius: 999px; background: #94a3b8; cursor: pointer; transition: background .16s ease; }
.switch span::after { content: ""; position: absolute; top: 0.18rem; left: 0.18rem; width: 1.14rem; height: 1.14rem; border-radius: 50%; background: #fff; transition: transform .16s ease; box-shadow: 0 1px 3px rgba(0,0,0,.2); }
.switch input:checked + span { background: #16a34a; }
.switch input:checked + span::after { transform: translateX(1.18rem); }
.modal-footer { display: flex; flex: 0 0 auto; justify-content: flex-end; gap: 0.5rem; padding: 0.72rem 0.8rem; border-top: 1px solid var(--border-light); background: var(--bg-secondary); box-shadow: 0 -8px 18px rgba(15, 23, 42, 0.035); }
.modal-fade-enter-active,
.modal-fade-leave-active { transition: opacity .16s ease; }
.modal-fade-enter-active .editor-modal,
.modal-fade-leave-active .editor-modal { transition: transform .16s ease; }
.modal-fade-enter-from,
.modal-fade-leave-to { opacity: 0; }
.modal-fade-enter-from .editor-modal,
.modal-fade-leave-to .editor-modal { transform: translateY(8px) scale(.985); }

.compact-ui .page-content { padding-top: 0.9rem; }
.compact-ui .intro-card,
.compact-ui .filters-card,
.compact-ui .directory-card { padding: 0.68rem; }
.compact-ui .summary-card { padding: 0.62rem; }
.compact-ui .data-table th,
.compact-ui .data-table td { padding: 0.52rem 0.58rem; }
.reduce-motion-ui *,
.reduce-motion-ui *::before,
.reduce-motion-ui *::after { animation-duration: .001ms !important; animation-iteration-count: 1 !important; transition-duration: .001ms !important; }

@media (max-width: 1180px) {
  .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .search-field { grid-column: span 2; }
}

@media (max-width: 760px) {
  .header-action-btn {
    min-height: 2.08rem;
    padding: 0.34rem 0.5rem;
    gap: 0.3rem;
    border-radius: 0.55rem;
    font-size: 0.72rem;
  }
  .header-action-btn svg { width: 14px; height: 14px; }
  .page-content { padding-inline: 0.72rem; }
  .intro-card { grid-template-columns: auto minmax(0, 1fr); }
  .intro-note { grid-column: 1 / -1; }
  .summary-grid { gap: 0.5rem; }
  .summary-card { padding: 0.62rem; gap: 0.5rem; }
  .summary-icon { width: 2.25rem; height: 2.25rem; }
  .summary-card small { white-space: normal; }
  .filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.45rem; }
  .search-field { grid-column: 1 / -1; }
  .field > span { font-size: 0.68rem; }
  .field input,
  .field select { padding-inline: 0.45rem; font-size: 0.76rem; }
  .input-icon-wrap input { padding-left: 1.85rem; }
  .per-page-field { display: none; }
  .filters-heading,
  .directory-heading { align-items: flex-start; }
  .desktop-table-wrap { display: none; }
  .mobile-cards { display: grid; gap: 0.55rem; }
  .pagination-bar { align-items: center; }
  .modal-backdrop { display: block; padding: 0; background: var(--bg-secondary); backdrop-filter: none; }
  .editor-modal { width: 100%; height: 100dvh; max-height: none; border: 0; border-radius: 0; box-shadow: none; }
  .modal-header { padding-top: max(0.72rem, env(safe-area-inset-top)); }
  .modal-scroll { padding: 0.72rem; }
  .modal-footer { padding: 0.68rem 0.72rem max(0.68rem, env(safe-area-inset-bottom)); }
}

@media (max-width: 500px) {
  .header-action-btn {
    width: 2.08rem;
    min-width: 2.08rem;
    height: 2.08rem;
    min-height: 2.08rem;
    padding: 0;
    gap: 0;
  }
  .header-action-btn > span { display: none; }
  .header-action-btn svg { width: 15px; height: 15px; }
  .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .summary-card strong { font-size: 1.14rem; }
  .summary-label { font-size: 0.7rem; }
  .intro-copy h1,
  .filters-heading h2,
  .directory-heading h2 { font-size: 1rem; }
  .intro-copy p,
  .directory-heading p { font-size: 0.78rem; }
  .filter-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .field select { text-overflow: ellipsis; }
  .filter-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .filter-actions button { width: 100%; }
  .directory-heading { display: grid; }
  .result-pill { width: fit-content; }
  .form-grid { grid-template-columns: 1fr; }
  .full-span { grid-column: auto; }
  .modal-header { padding-inline: 0.72rem; }
  .modal-header p { display: none; }
  .modal-close { width: 2.35rem; height: 2.35rem; }
  .modal-footer { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .modal-footer button { width: 100%; min-height: 2.55rem; }
}

@media (prefers-reduced-motion: reduce) {
  .admin-page *,
  .admin-page *::before,
  .admin-page *::after { animation-duration: .001ms !important; transition-duration: .001ms !important; }
}
</style>
