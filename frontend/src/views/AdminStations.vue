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
        :title="t('stations.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="loading || refreshing"
            @click="refreshBoard"
          >
            <RefreshCw
              :size="16"
              :class="{ spinning: refreshing }"
            />
            <span>
              {{
                refreshing
                  ? t("stations.refreshing")
                  : t("stations.refresh")
              }}
            </span>
          </button>

          <button
            v-if="canCreateStation"
            class="action-btn header-action primary-action header-create"
            type="button"
            @click="newStation"
          >
            <Plus :size="16" />
            <span>{{ t("stations.newStation") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="intro-card">
          <span class="intro-icon">
            <Building2 :size="23" />
          </span>

          <div class="intro-copy">
            <span class="eyebrow">{{ t("stations.eyebrow") }}</span>
            <h1>{{ t("stations.title") }}</h1>
            <p>{{ t("stations.help") }}</p>
          </div>

          <div class="live-chip">
            <span class="live-dot"></span>
            <div>
              <span>{{ t("stations.operationalPicture") }}</span>
              <strong>
                {{
                  t(
                    stations.length === 1
                      ? "stations.stationOne"
                      : "stations.stationCount",
                    { count: stations.length },
                  )
                }}
              </strong>
            </div>
          </div>
        </section>

        <section
          class="summary-grid"
          :aria-label="t('stations.summaryAria')"
        >
          <article class="summary-card">
            <span class="summary-icon tone-blue">
              <Building2 :size="18" />
            </span>
            <div>
              <span>{{ t("stations.totalStations") }}</span>
              <strong v-if="!loading">{{ stations.length }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("stations.totalStationsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-green">
              <ShieldCheck :size="18" />
            </span>
            <div>
              <span>{{ t("stations.readyStations") }}</span>
              <strong v-if="!loading">{{ readyStationCount }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("stations.readyStationsHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-purple">
              <UsersRound :size="18" />
            </span>
            <div>
              <span>{{ t("stations.availablePersonnel") }}</span>
              <strong v-if="!loading">{{ availablePersonnelCount }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("stations.availablePersonnelHelp") }}</small>
            </div>
          </article>

          <article class="summary-card">
            <span class="summary-icon tone-orange">
              <Truck :size="18" />
            </span>
            <div>
              <span>{{ t("stations.availableTrucks") }}</span>
              <strong v-if="!loading">{{ availableTruckCount }}</strong>
              <i v-else class="skeleton summary-skeleton"></i>
              <small>{{ t("stations.availableTrucksHelp") }}</small>
            </div>
          </article>
        </section>

        <section class="filter-card">
          <label class="search-control">
            <Search :size="15" />
            <input
              v-model.trim="search"
              type="search"
              :placeholder="t('stations.search')"
              :aria-label="t('stations.searchAria')"
            />
            <button
              v-if="search"
              type="button"
              class="clear-search"
              :aria-label="t('stations.clearSearch')"
              @click="search = ''"
            >
              <X :size="13" />
            </button>
          </label>

          <label class="select-control">
            <Activity :size="15" />
            <select
              v-model="status"
              :aria-label="t('stations.readinessFilterAria')"
            >
              <option value="">{{ t("stations.allReadiness") }}</option>
              <option value="ready">{{ t("readiness.ready") }}</option>
              <option value="limited">{{ t("readiness.limited") }}</option>
              <option value="unavailable">{{ t("readiness.unavailable") }}</option>
              <option value="offline">{{ t("readiness.offline") }}</option>
            </select>
          </label>

          <label class="select-control">
            <MapPin :size="15" />
            <select
              v-model="municipality"
              :aria-label="t('stations.municipalityFilterAria')"
            >
              <option value="">{{ t("stations.allMunicipalities") }}</option>
              <option
                v-for="item in municipalityOptions"
                :key="item"
                :value="item"
              >
                {{ item }}
              </option>
            </select>
          </label>

          <button
            v-if="hasFilters"
            class="ghost filter-reset"
            type="button"
            @click="clearFilters"
          >
            <RotateCcw :size="14" />
            {{ t("stations.clearFilters") }}
          </button>
        </section>

        <div class="workspace">
          <section class="board-card">
            <header class="section-head">
              <div class="section-title">
                <span class="section-icon tone-red">
                  <RadioTower :size="17" />
                </span>
                <div>
                  <span class="eyebrow">{{ t("stations.boardEyebrow") }}</span>
                  <h2>{{ t("stations.boardTitle") }}</h2>
                  <p>{{ t("stations.boardHelp") }}</p>
                </div>
              </div>

              <span class="count-chip">
                {{
                  t(
                    filteredStations.length === 1
                      ? "stations.resultOne"
                      : "stations.results",
                    { count: filteredStations.length },
                  )
                }}
              </span>
            </header>

            <div class="station-board">
              <template v-if="loading">
                <article
                  v-for="n in 8"
                  :key="`station-loading-${n}`"
                  class="station-card loading-station"
                >
                  <span class="skeleton station-icon-skeleton"></span>
                  <div class="loading-station-main">
                    <span class="skeleton line ref-skeleton"></span>
                    <span class="skeleton line title-skeleton"></span>
                    <span class="skeleton line meta-skeleton"></span>
                  </div>
                  <span class="skeleton status-skeleton"></span>
                  <div class="loading-metrics">
                    <span class="skeleton metric-skeleton"></span>
                    <span class="skeleton metric-skeleton"></span>
                    <span class="skeleton metric-skeleton"></span>
                  </div>
                </article>
              </template>

              <button
                v-for="item in filteredStations"
                v-else
                :key="item.station.id"
                type="button"
                class="station-card"
                :class="{
                  selected:
                    selected?.station.id === item.station.id,
                }"
                @click="selectStation(item)"
              >
                <span
                  class="station-icon"
                  :class="`readiness-${item.readiness.status}`"
                >
                  <Building2 :size="18" />
                </span>

                <div class="station-copy">
                  <div class="station-reference">
                    <strong>{{ item.station.code }}</strong>
                    <span
                      class="readiness-pill"
                      :class="`readiness-${item.readiness.status}`"
                    >
                      {{ readinessLabel(item.readiness.status) }}
                    </span>
                  </div>

                  <h3>{{ item.station.name }}</h3>

                  <p>
                    <MapPin :size="12" />
                    {{ item.station.municipality_city }}
                  </p>
                </div>

                <ChevronRight class="station-arrow" :size="16" />

                <div class="station-metrics">
                  <span>
                    <UsersRound :size="13" />
                    <strong>
                      {{ item.readiness.personnel.available }}/{{
                        item.readiness.personnel.total
                      }}
                    </strong>
                    {{ t("stations.personnelShort") }}
                  </span>

                  <span>
                    <Truck :size="13" />
                    <strong>
                      {{ item.readiness.trucks.available }}/{{
                        item.readiness.trucks.total
                      }}
                    </strong>
                    {{ t("stations.trucksShort") }}
                  </span>

                  <span>
                    <Siren :size="13" />
                    <strong>{{ item.readiness.active_incidents }}</strong>
                    {{ t("stations.activeShort") }}
                  </span>
                </div>

                <footer class="station-footer">
                  <span>
                    <UserRound :size="12" />
                    {{ administratorLabel(item.station.municipal_admin) }}
                  </span>

                  <span
                    v-if="item.readiness.resource_shortages > 0"
                    class="shortage-chip"
                  >
                    <TriangleAlert :size="11" />
                    {{
                      t("stations.shortageCount", {
                        count: item.readiness.resource_shortages,
                      })
                    }}
                  </span>
                </footer>
              </button>

              <div
                v-if="!loading && !filteredStations.length"
                class="empty-state"
              >
                <span class="empty-icon">
                  <Building2 :size="29" />
                </span>
                <h3>{{ t("stations.noStations") }}</h3>
                <p>
                  {{
                    hasFilters
                      ? t("stations.noStationsFiltered")
                      : t("stations.noStationsDefault")
                  }}
                </p>
                <button
                  v-if="hasFilters"
                  type="button"
                  class="ghost"
                  @click="clearFilters"
                >
                  <RotateCcw :size="14" />
                  {{ t("stations.clearFilters") }}
                </button>
              </div>
            </div>
          </section>

          <aside
            ref="detailPanel"
            class="detail-panel"
            :class="{ 'empty-panel': !selected }"
          >
            <template v-if="selected">
              <header class="detail-head">
                <button
                  class="mobile-detail-back"
                  type="button"
                  :aria-label="t('stations.backToStations')"
                  :title="t('stations.backToStations')"
                  @click="closeSelected"
                >
                  <ChevronLeft :size="19" />
                </button>

                <div class="detail-heading">
                  <span
                    class="detail-icon"
                    :class="`readiness-${selected.readiness.status}`"
                  >
                    <Building2 :size="17" />
                  </span>

                  <div>
                    <div class="station-reference">
                      <span class="eyebrow">
                        {{ selected.station.code }}
                      </span>
                      <span
                        class="readiness-pill"
                        :class="`readiness-${selected.readiness.status}`"
                      >
                        {{ readinessLabel(selected.readiness.status) }}
                      </span>
                    </div>
                    <h2>{{ selected.station.name }}</h2>
                    <p>{{ selected.station.address }}</p>
                  </div>
                </div>

                <div class="detail-head-actions">
                  <button
                    v-if="canEditSelected"
                    class="icon-button"
                    type="button"
                    :title="t('stations.editStation')"
                    :aria-label="t('stations.editStation')"
                    @click="editStation"
                  >
                    <Pencil :size="16" />
                  </button>

                  <button
                    class="icon-button desktop-detail-close"
                    type="button"
                    :aria-label="t('stations.closeStation')"
                    @click="closeSelected"
                  >
                    <X :size="16" />
                  </button>
                </div>
              </header>

              <section class="readiness-banner">
                <div>
                  <span
                    class="readiness-icon"
                    :class="`readiness-${selected.readiness.status}`"
                  >
                    <Activity :size="17" />
                  </span>
                  <div>
                    <strong>
                      {{ readinessLabel(selected.readiness.status) }}
                    </strong>
                    <span>{{ t("stations.calculatedRecords") }}</span>
                  </div>
                </div>

                <p>
                  <UserRound :size="13" />
                  {{ administratorLabel(selected.station.municipal_admin) }}
                </p>
              </section>

              <nav
                class="tabs"
                :aria-label="t('stations.detailsTabsAria')"
              >
                <button
                  v-for="tab in tabs"
                  :key="tab.key"
                  type="button"
                  :class="{ active: activeTab === tab.key }"
                  @click="setTab(tab.key)"
                >
                  <component :is="tab.icon" :size="14" />
                  <span>{{ tab.label }}</span>
                </button>
              </nav>

              <section
                v-if="activeTab === 'overview'"
                class="overview-tab"
              >
                <div class="detail-grid">
                  <article>
                    <span class="metric-icon tone-purple">
                      <UsersRound :size="17" />
                    </span>
                    <strong>
                      {{ selected.readiness.personnel.available }}
                    </strong>
                    <span>{{ t("stations.availablePersonnel") }}</span>
                    <small>
                      {{
                        t("stations.ofTotal", {
                          count: selected.readiness.personnel.total,
                        })
                      }}
                    </small>
                  </article>

                  <article>
                    <span class="metric-icon tone-orange">
                      <Truck :size="17" />
                    </span>
                    <strong>
                      {{ selected.readiness.trucks.available }}
                    </strong>
                    <span>{{ t("stations.availableTrucks") }}</span>
                    <small>
                      {{
                        t("stations.ofTotal", {
                          count: selected.readiness.trucks.total,
                        })
                      }}
                    </small>
                  </article>

                  <article>
                    <span class="metric-icon tone-yellow">
                      <PackageCheck :size="17" />
                    </span>
                    <strong>
                      {{ selected.readiness.resource_shortages }}
                    </strong>
                    <span>{{ t("stations.resourceShortages") }}</span>
                    <small>{{ t("stations.shortageHelp") }}</small>
                  </article>

                  <article>
                    <span class="metric-icon tone-red">
                      <Siren :size="17" />
                    </span>
                    <strong>
                      {{ selected.readiness.active_incidents }}
                    </strong>
                    <span>{{ t("stations.activeIncidents") }}</span>
                    <small>{{ t("stations.activeIncidentHelp") }}</small>
                  </article>
                </div>

                <div class="overview-sections">
                  <article class="info-card">
                    <header>
                      <MapPinned :size="15" />
                      <strong>{{ t("stations.stationDetails") }}</strong>
                    </header>
                    <dl>
                      <div>
                        <dt>{{ t("stations.municipalityCity") }}</dt>
                        <dd>{{ selected.station.municipality_city }}</dd>
                      </div>
                      <div>
                        <dt>{{ t("stations.contactNumber") }}</dt>
                        <dd>
                          {{
                            selected.station.contact_number ||
                            t("common.notAvailable")
                          }}
                        </dd>
                      </div>
                      <div>
                        <dt>{{ t("stations.operatingStatus") }}</dt>
                        <dd>
                          {{
                            operatingStatusLabel(
                              selected.station.operating_status,
                            )
                          }}
                        </dd>
                      </div>
                      <div>
                        <dt>{{ t("stations.coordinates") }}</dt>
                        <dd>{{ coordinateLabel }}</dd>
                      </div>
                    </dl>
                  </article>

                  <article class="info-card wide-info">
                    <header>
                      <MapPinned :size="15" />
                      <strong>{{ t("stations.coverageArea") }}</strong>
                    </header>
                    <p>
                      {{
                        selected.station.coverage_area ||
                        t("stations.coverageUnavailable")
                      }}
                    </p>
                  </article>
                </div>
              </section>

              <section
                v-else
                class="records-tab"
              >
                <div
                  v-if="detailLoading === activeTab"
                  class="record-loading"
                >
                  <article
                    v-for="n in 5"
                    :key="`detail-loading-${n}`"
                  >
                    <span class="skeleton record-icon-skeleton"></span>
                    <div>
                      <span class="skeleton line record-title-skeleton"></span>
                      <span class="skeleton line record-meta-skeleton"></span>
                    </div>
                    <span class="skeleton record-status-skeleton"></span>
                  </article>
                </div>

                <div
                  v-else-if="detailError"
                  class="detail-state"
                >
                  <span class="empty-icon error-tone">
                    <TriangleAlert :size="25" />
                  </span>
                  <h3>{{ t("stations.detailErrorTitle") }}</h3>
                  <p>{{ detailError }}</p>
                  <button
                    class="ghost"
                    type="button"
                    @click="loadTabData(activeTab, { force: true })"
                  >
                    <RefreshCw :size="14" />
                    {{ t("common.retry") }}
                  </button>
                </div>

                <template v-else-if="activeTab === 'personnel'">
                  <header class="records-head">
                    <div>
                      <span class="eyebrow">{{ t("stations.stationTeam") }}</span>
                      <h3>{{ t("stations.personnelRecords") }}</h3>
                    </div>
                    <span class="count-chip">
                      {{
                        t(
                          personnel.length === 1
                            ? "stations.personOne"
                            : "stations.people",
                          { count: personnel.length },
                        )
                      }}
                    </span>
                  </header>

                  <div v-if="personnel.length" class="record-list">
                    <article
                      v-for="person in personnel"
                      :key="person.id"
                      class="record-row"
                    >
                      <span class="avatar">
                        {{ initials(person.name) }}
                      </span>

                      <div class="record-copy">
                        <strong>
                          {{
                            [person.rank, person.name]
                              .filter(Boolean)
                              .join(" ")
                          }}
                        </strong>
                        <small>
                          {{
                            person.position ||
                            personnelRoleLabel(person.role)
                          }}
                        </small>
                      </div>

                      <span
                        class="record-pill"
                        :class="`availability-${person.availability_status}`"
                      >
                        {{
                          availabilityLabel(
                            person.availability_status,
                          )
                        }}
                      </span>
                    </article>
                  </div>

                  <div v-else class="mini-empty">
                    <UsersRound :size="23" />
                    <strong>{{ t("stations.noPersonnel") }}</strong>
                    <span>{{ t("stations.noPersonnelHelp") }}</span>
                  </div>
                </template>

                <template v-else-if="activeTab === 'trucks'">
                  <header class="records-head">
                    <div>
                      <span class="eyebrow">{{ t("stations.apparatus") }}</span>
                      <h3>{{ t("stations.truckRecords") }}</h3>
                    </div>
                    <span class="count-chip">
                      {{
                        t(
                          trucks.length === 1
                            ? "stations.truckOne"
                            : "stations.truckCount",
                          { count: trucks.length },
                        )
                      }}
                    </span>
                  </header>

                  <form
                    v-if="canManageResources"
                    class="resource-form"
                    @submit.prevent="addTruck"
                  >
                    <div class="form-section-title">
                      <span class="metric-icon tone-orange">
                        <Plus :size="15" />
                      </span>
                      <div>
                        <strong>{{ t("stations.addTruck") }}</strong>
                        <small>{{ t("stations.addTruckHelp") }}</small>
                      </div>
                    </div>

                    <label>
                      <span>{{ t("stations.unitCode") }}</span>
                      <input
                        v-model.trim="truckForm.unit_code"
                        required
                        maxlength="80"
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.truckName") }}</span>
                      <input
                        v-model.trim="truckForm.name"
                        required
                        maxlength="255"
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.truckType") }}</span>
                      <select v-model="truckForm.type">
                        <option value="fire_engine">
                          {{ t("truckType.fire_engine") }}
                        </option>
                        <option value="tanker">
                          {{ t("truckType.tanker") }}
                        </option>
                        <option value="rescue">
                          {{ t("truckType.rescue") }}
                        </option>
                        <option value="ladder">
                          {{ t("truckType.ladder") }}
                        </option>
                        <option value="ambulance">
                          {{ t("truckType.ambulance") }}
                        </option>
                        <option value="support">
                          {{ t("truckType.support") }}
                        </option>
                      </select>
                    </label>

                    <label>
                      <span>{{ t("stations.waterCapacity") }}</span>
                      <input
                        v-model.number="truckForm.water_capacity_liters"
                        type="number"
                        min="0"
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.truckStatus") }}</span>
                      <select v-model="truckForm.status">
                        <option value="available">
                          {{ t("truckStatus.available") }}
                        </option>
                        <option value="assigned">
                          {{ t("truckStatus.assigned") }}
                        </option>
                        <option value="responding">
                          {{ t("truckStatus.responding") }}
                        </option>
                        <option value="maintenance">
                          {{ t("truckStatus.maintenance") }}
                        </option>
                        <option value="out_of_service">
                          {{ t("truckStatus.out_of_service") }}
                        </option>
                      </select>
                    </label>

                    <label>
                      <span>{{ t("stations.lastInspected") }}</span>
                      <input
                        v-model="truckForm.last_inspected_at"
                        type="date"
                      />
                    </label>

                    <label class="wide">
                      <span>{{ t("stations.notes") }}</span>
                      <textarea
                        v-model.trim="truckForm.notes"
                        rows="2"
                        maxlength="2000"
                      ></textarea>
                    </label>

                    <button
                      class="primary wide"
                      type="submit"
                      :disabled="savingResource"
                    >
                      <LoaderCircle
                        v-if="savingResource"
                        class="spinning"
                        :size="15"
                      />
                      <Plus v-else :size="15" />
                      {{
                        savingResource
                          ? t("stations.saving")
                          : t("stations.addTruck")
                      }}
                    </button>
                  </form>

                  <div v-if="trucks.length" class="record-list">
                    <article
                      v-for="truck in trucks"
                      :key="truck.id"
                      class="record-row truck-row"
                    >
                      <span class="record-icon tone-orange">
                        <Truck :size="16" />
                      </span>

                      <div class="record-copy">
                        <strong>
                          {{ truck.unit_code }} · {{ truck.name }}
                        </strong>
                        <small>
                          {{ truckTypeLabel(truck.type) }}
                          ·
                          {{
                            truck.water_capacity_liters != null
                              ? `${numberFormat(
                                  truck.water_capacity_liters,
                                )} L`
                              : t("stations.capacityUnavailable")
                          }}
                        </small>
                        <small v-if="truck.last_inspected_at">
                          {{
                            t("stations.inspected", {
                              date: formatDate(
                                truck.last_inspected_at,
                              ),
                            })
                          }}
                        </small>
                      </div>

                      <span
                        class="record-pill"
                        :class="`truck-${truck.status}`"
                      >
                        {{ truckStatusLabel(truck.status) }}
                      </span>
                    </article>
                  </div>

                  <div v-else class="mini-empty">
                    <Truck :size="23" />
                    <strong>{{ t("stations.noTrucks") }}</strong>
                    <span>{{ t("stations.noTrucksHelp") }}</span>
                  </div>
                </template>

                <template v-else>
                  <header class="records-head">
                    <div>
                      <span class="eyebrow">{{ t("stations.equipment") }}</span>
                      <h3>{{ t("stations.resourceRecords") }}</h3>
                    </div>
                    <span class="count-chip">
                      {{
                        t(
                          resources.length === 1
                            ? "stations.resourceOne"
                            : "stations.resourceCount",
                          { count: resources.length },
                        )
                      }}
                    </span>
                  </header>

                  <form
                    v-if="canManageResources"
                    class="resource-form"
                    @submit.prevent="saveResource"
                  >
                    <div class="form-section-title">
                      <span class="metric-icon tone-yellow">
                        <Plus :size="15" />
                      </span>
                      <div>
                        <strong>{{ t("stations.saveResource") }}</strong>
                        <small>{{ t("stations.saveResourceHelp") }}</small>
                      </div>
                    </div>

                    <label>
                      <span>{{ t("stations.category") }}</span>
                      <input
                        v-model.trim="resourceForm.category"
                        required
                        maxlength="80"
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.resourceName") }}</span>
                      <input
                        v-model.trim="resourceForm.name"
                        required
                        maxlength="255"
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.totalQuantity") }}</span>
                      <input
                        v-model.number="resourceForm.quantity_total"
                        type="number"
                        min="0"
                        required
                      />
                    </label>

                    <label>
                      <span>{{ t("stations.availableQuantity") }}</span>
                      <input
                        v-model.number="resourceForm.quantity_available"
                        type="number"
                        min="0"
                        :max="resourceForm.quantity_total"
                        required
                      />
                    </label>

                    <label class="wide">
                      <span>{{ t("stations.condition") }}</span>
                      <select v-model="resourceForm.condition_status">
                        <option value="serviceable">
                          {{ t("condition.serviceable") }}
                        </option>
                        <option value="limited">
                          {{ t("condition.limited") }}
                        </option>
                        <option value="maintenance">
                          {{ t("condition.maintenance") }}
                        </option>
                        <option value="unserviceable">
                          {{ t("condition.unserviceable") }}
                        </option>
                      </select>
                    </label>

                    <label class="wide">
                      <span>{{ t("stations.notes") }}</span>
                      <textarea
                        v-model.trim="resourceForm.notes"
                        rows="2"
                        maxlength="2000"
                      ></textarea>
                    </label>

                    <button
                      class="primary wide"
                      type="submit"
                      :disabled="savingResource"
                    >
                      <LoaderCircle
                        v-if="savingResource"
                        class="spinning"
                        :size="15"
                      />
                      <Save v-else :size="15" />
                      {{
                        savingResource
                          ? t("stations.saving")
                          : t("stations.saveResource")
                      }}
                    </button>
                  </form>

                  <div v-if="resources.length" class="record-list">
                    <article
                      v-for="resource in resources"
                      :key="resource.id"
                      class="record-row"
                    >
                      <span class="record-icon tone-yellow">
                        <PackageCheck :size="16" />
                      </span>

                      <div class="record-copy">
                        <strong>{{ resource.name }}</strong>
                        <small>
                          {{ resource.category }}
                          ·
                          {{
                            t("stations.availableOfTotal", {
                              available: resource.quantity_available,
                              total: resource.quantity_total,
                            })
                          }}
                        </small>
                        <small v-if="resource.notes">
                          {{ resource.notes }}
                        </small>
                      </div>

                      <span
                        class="record-pill"
                        :class="`condition-${resource.condition_status}`"
                      >
                        {{
                          conditionLabel(
                            resource.condition_status,
                          )
                        }}
                      </span>
                    </article>
                  </div>

                  <div v-else class="mini-empty">
                    <PackageCheck :size="23" />
                    <strong>{{ t("stations.noResources") }}</strong>
                    <span>{{ t("stations.noResourcesHelp") }}</span>
                  </div>
                </template>
              </section>
            </template>

            <div v-else class="detail-empty">
              <span class="empty-icon">
                <MousePointerClick :size="29" />
              </span>
              <span class="eyebrow">{{ t("stations.stationDetails") }}</span>
              <h2>{{ t("stations.selectStation") }}</h2>
              <p>{{ t("stations.selectStationHelp") }}</p>
            </div>
          </aside>
        </div>
      </main>


      <Teleport to="body">
        <div
          v-if="editing"
          class="station-modal-backdrop"
          role="presentation"
          @click.self="closeStationModal"
        >
          <section
            class="station-modal"
            role="dialog"
            aria-modal="true"
            :aria-labelledby="'station-modal-title'"
          >
            <header class="station-modal-head">
              <div class="detail-heading">
                <span class="detail-icon tone-red">
                  <Pencil v-if="form.id" :size="17" />
                  <Plus v-else :size="17" />
                </span>

                <div>
                  <span class="eyebrow">{{ t("stations.management") }}</span>
                  <h2 id="station-modal-title">
                    {{
                      form.id
                        ? t("stations.editStation")
                        : t("stations.createStation")
                    }}
                  </h2>
                  <p>{{ t("stations.formHelp") }}</p>
                </div>
              </div>

              <button
                class="icon-button modal-close"
                type="button"
                :aria-label="t('common.close')"
                :disabled="saving"
                @click="closeStationModal"
              >
                <X :size="17" />
              </button>
            </header>

            <form
              class="station-form station-modal-form"
              @submit.prevent="saveStation"
            >
              <div class="station-modal-fields">
                <label>
                <span>{{ t("stations.stationCode") }}</span>
                <input
                  v-model.trim="form.code"
                  required
                  maxlength="40"
                />
              </label>

              <label>
                <span>{{ t("stations.stationName") }}</span>
                <input
                  v-model.trim="form.name"
                  required
                  maxlength="255"
                />
              </label>

              <label>
                <span>{{ t("stations.province") }}</span>
                <input
                  :value="locationCatalog.province.name"
                  type="text"
                  disabled
                />
              </label>

              <label>
                <span>{{ t("stations.municipalityCity") }}</span>
                <select
                  v-model="form.municipality_city"
                  required
                  @change="form.province = locationCatalog.province.name"
                >
                  <option value="">
                    {{ t("stations.chooseMunicipality") }}
                  </option>
                  <option
                    v-for="item in locationCatalog.municipalities"
                    :key="item.code"
                    :value="item.name"
                  >
                    {{ item.name }}
                  </option>
                </select>
              </label>

              <label class="wide">
                <span>{{ t("stations.address") }}</span>
                <textarea
                  v-model.trim="form.address"
                  required
                  rows="2"
                  maxlength="500"
                ></textarea>
              </label>

              <label>
                <span>{{ t("stations.contactNumber") }}</span>
                <input
                  v-model.trim="form.contact_number"
                  maxlength="40"
                />
              </label>

              <label>
                <span>{{ t("stations.operatingStatus") }}</span>
                <select v-model="form.operating_status">
                  <option value="operational">
                    {{ t("operating.operational") }}
                  </option>
                  <option value="limited">
                    {{ t("operating.limited") }}
                  </option>
                  <option value="offline">
                    {{ t("operating.offline") }}
                  </option>
                </select>
              </label>

              <label>
                <span>{{ t("stations.latitude") }}</span>
                <input
                  v-model.number="form.latitude"
                  type="number"
                  step="any"
                  min="-90"
                  max="90"
                />
              </label>

              <label>
                <span>{{ t("stations.longitude") }}</span>
                <input
                  v-model.number="form.longitude"
                  type="number"
                  step="any"
                  min="-180"
                  max="180"
                />
              </label>

              <label class="wide">
                <span>{{ t("stations.coverageArea") }}</span>
                <textarea
                  v-model.trim="form.coverage_area"
                  rows="2"
                  maxlength="3000"
                  :placeholder="t('stations.coveragePlaceholder')"
                ></textarea>
              </label>

              <label class="check wide">
                <input
                  v-model="form.is_active"
                  type="checkbox"
                />
                <span>{{ t("stations.activeStation") }}</span>
              </label>

              <div
                v-if="form.id && selected?.station.municipal_admin"
                class="form-note wide"
              >
                <ShieldCheck :size="15" />
                <span>
                  {{
                    t("stations.currentAdminPreserved", {
                      name: administratorLabel(
                        selected.station.municipal_admin,
                      ),
                    })
                  }}
                </span>
              </div>

              </div>

              <footer class="station-modal-actions">
                <button
                  class="ghost modal-cancel"
                  type="button"
                  :disabled="saving"
                  @click="closeStationModal"
                >
                  <X :size="15" />
                  {{ t("common.cancel") }}
                </button>

                <button
                  class="primary modal-save"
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
                      ? t("stations.saving")
                      : t("stations.saveStation")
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
  nextTick,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  Activity,
  Building2,
  ChevronLeft,
  ChevronRight,
  LoaderCircle,
  MapPin,
  MapPinned,
  MousePointerClick,
  PackageCheck,
  Pencil,
  Plus,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Save,
  Search,
  ShieldCheck,
  Siren,
  TriangleAlert,
  Truck,
  UserRound,
  UsersRound,
  X,
} from "lucide-vue-next";

import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useAuth } from "../composables/useAuth";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import { ROLES } from "../constants/roles";
import locationCatalog from "../data/orientalMindoroLocations.json";
import {
  createStation,
  createStationTruck,
  fetchStationPersonnel,
  fetchStationReadiness,
  fetchStationResources,
  fetchStationTrucks,
  saveStationResource,
  updateStation,
} from "../services/operations";
import { firstApiError } from "../utils/incidentUi";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "stations.pageTitle": "Station Readiness",
    "stations.refresh": "Refresh",
    "stations.refreshing": "Refreshing...",
    "stations.newStation": "New Station",
    "stations.eyebrow": "Province-wide operational readiness",
    "stations.title": "Fire station readiness board",
    "stations.help":
      "Compare personnel, apparatus, resource condition, and active workload using actual station records.",
    "stations.operationalPicture": "Operational picture",
    "stations.stationOne": "{count} station",
    "stations.stationCount": "{count} stations",
    "stations.summaryAria": "Station readiness summary",
    "stations.totalStations": "Stations",
    "stations.totalStationsHelp": "Active stations in the current board",
    "stations.readyStations": "Ready",
    "stations.readyStationsHelp": "Stations meeting current readiness thresholds",
    "stations.availablePersonnel": "Available personnel",
    "stations.availablePersonnelHelp": "Ready for station response",
    "stations.availableTrucks": "Available trucks",
    "stations.availableTrucksHelp": "Active apparatus currently available",
    "stations.search": "Search station, municipality, or code...",
    "stations.searchAria": "Search fire stations",
    "stations.clearSearch": "Clear station search",
    "stations.readinessFilterAria": "Filter stations by readiness",
    "stations.allReadiness": "All readiness",
    "stations.municipalityFilterAria": "Filter stations by municipality or city",
    "stations.allMunicipalities": "All municipalities / cities",
    "stations.clearFilters": "Clear filters",
    "stations.boardEyebrow": "Operational stations",
    "stations.boardTitle": "Readiness board",
    "stations.boardHelp":
      "Select a station to review its live operational record and resources.",
    "stations.resultOne": "{count} result",
    "stations.results": "{count} results",
    "stations.personnelShort": "personnel",
    "stations.trucksShort": "trucks",
    "stations.activeShort": "active",
    "stations.noMunicipalAdmin": "No municipal administrator designated",
    "stations.shortageCount": "{count} shortage(s)",
    "stations.noStations": "No stations found",
    "stations.noStationsFiltered":
      "No station matches the current search and readiness filters.",
    "stations.noStationsDefault":
      "No active provincial station record is available.",
    "stations.management": "Station management",
    "stations.editStation": "Edit station",
    "stations.createStation": "Create station",
    "stations.formHelp":
      "Provincial station metadata controls the common operational directory.",
    "stations.stationCode": "Station code",
    "stations.stationName": "Station name",
    "stations.province": "Province",
    "stations.municipalityCity": "Municipality / City",
    "stations.chooseMunicipality": "Select municipality or city",
    "stations.address": "Address",
    "stations.contactNumber": "Contact number",
    "stations.operatingStatus": "Operating status",
    "stations.latitude": "Latitude",
    "stations.longitude": "Longitude",
    "stations.coverageArea": "Coverage area",
    "stations.coveragePlaceholder":
      "Barangays, zones, or geographic coverage notes",
    "stations.activeStation": "Active station",
    "stations.currentAdminPreserved":
      "Current municipal administrator remains assigned: {name}",
    "stations.saveStation": "Save station",
    "stations.saving": "Saving...",
    "stations.stationCreated": "Station created",
    "stations.stationCreatedHelp":
      "The provincial station record was created successfully.",
    "stations.stationUpdated": "Station updated",
    "stations.stationUpdatedHelp":
      "The provincial station record was updated successfully.",
    "stations.stationSaveError": "Station not saved",
    "stations.stationSaveErrorHelp":
      "Review the station fields and try again.",
    "stations.closeStation": "Close station details",
    "stations.backToStations": "Back to stations",
    "stations.calculatedRecords": "Calculated from actual station records",
    "stations.detailsTabsAria": "Station detail sections",
    "stations.overview": "Overview",
    "stations.personnel": "Personnel",
    "stations.trucks": "Trucks",
    "stations.resources": "Resources",
    "stations.resourceShortages": "Resource shortages",
    "stations.shortageHelp": "Unavailable or non-serviceable records",
    "stations.activeIncidents": "Active incidents",
    "stations.activeIncidentHelp": "Assigned, accepted, or deployed",
    "stations.ofTotal": "of {count} active records",
    "stations.stationDetails": "Station details",
    "stations.coordinates": "Coordinates",
    "stations.coordinatesUnavailable": "Coordinates unavailable",
    "stations.coverageUnavailable": "No coverage area has been recorded.",
    "stations.detailErrorTitle": "Unable to load station records",
    "stations.detailErrorHelp":
      "The selected station records could not be loaded.",
    "stations.stationTeam": "Station team",
    "stations.personnelRecords": "Personnel records",
    "stations.personOne": "{count} person",
    "stations.people": "{count} people",
    "stations.noPersonnel": "No personnel records",
    "stations.noPersonnelHelp":
      "No operational personnel are currently registered for this station.",
    "stations.apparatus": "Fire apparatus",
    "stations.truckRecords": "Truck records",
    "stations.truckOne": "{count} truck",
    "stations.truckCount": "{count} trucks",
    "stations.addTruck": "Add fire apparatus",
    "stations.addTruckHelp":
      "Create an operational truck record for this station.",
    "stations.unitCode": "Unit code",
    "stations.truckName": "Truck name",
    "stations.truckType": "Type",
    "stations.waterCapacity": "Water capacity (L)",
    "stations.truckStatus": "Status",
    "stations.lastInspected": "Last inspected",
    "stations.notes": "Notes",
    "stations.capacityUnavailable": "capacity unavailable",
    "stations.inspected": "Inspected {date}",
    "stations.noTrucks": "No fire trucks recorded",
    "stations.noTrucksHelp":
      "No apparatus records have been added to this station.",
    "stations.truckAdded": "Fire truck added",
    "stations.truckAddedHelp":
      "The apparatus record was added successfully.",
    "stations.truckSaveError": "Truck not saved",
    "stations.truckSaveErrorHelp":
      "Review the apparatus fields and try again.",
    "stations.equipment": "Equipment and supplies",
    "stations.resourceRecords": "Resource records",
    "stations.resourceOne": "{count} resource",
    "stations.resourceCount": "{count} resources",
    "stations.saveResource": "Save station resource",
    "stations.saveResourceHelp":
      "Create or update a resource using the same category and name.",
    "stations.category": "Category",
    "stations.resourceName": "Resource name",
    "stations.totalQuantity": "Total quantity",
    "stations.availableQuantity": "Available quantity",
    "stations.condition": "Condition",
    "stations.availableOfTotal": "{available}/{total} available",
    "stations.noResources": "No resource records",
    "stations.noResourcesHelp":
      "No equipment or supply records have been added to this station.",
    "stations.resourceSaved": "Resource saved",
    "stations.resourceSavedHelp":
      "The station resource record was saved successfully.",
    "stations.resourceSaveError": "Resource not saved",
    "stations.resourceSaveErrorHelp":
      "Review the resource fields and try again.",
    "stations.loadErrorTitle": "Unable to load stations",
    "stations.loadErrorHelp": "Station readiness could not be loaded.",
    "stations.selectStation": "Select a station",
    "stations.selectStationHelp":
      "Open a station to review readiness, personnel, apparatus, and resource information.",
    "common.close": "Close",
    "common.cancel": "Cancel",
    "common.notAvailable": "Not available",

    "readiness.ready": "Ready",
    "readiness.limited": "Limited",
    "readiness.unavailable": "Unavailable",
    "readiness.offline": "Offline",
    "operating.operational": "Operational",
    "operating.limited": "Limited",
    "operating.offline": "Offline",
    "availability.available": "Available",
    "availability.assigned": "Assigned",
    "availability.off_duty": "Off duty",
    "availability.leave": "On leave",
    "availability.unavailable": "Unavailable",
    "truckStatus.available": "Available",
    "truckStatus.assigned": "Assigned",
    "truckStatus.responding": "Responding",
    "truckStatus.maintenance": "Maintenance",
    "truckStatus.out_of_service": "Out of service",
    "truckType.fire_engine": "Fire engine",
    "truckType.tanker": "Tanker",
    "truckType.rescue": "Rescue",
    "truckType.ladder": "Ladder",
    "truckType.ambulance": "Ambulance",
    "truckType.support": "Support",
    "condition.serviceable": "Serviceable",
    "condition.limited": "Limited",
    "condition.maintenance": "Maintenance",
    "condition.unserviceable": "Unserviceable",
    "role.bfpPersonnel": "BFP Personnel",
  },

  fil: {
    "stations.pageTitle": "Kahandaan ng mga Estasyon",
    "stations.refresh": "I-refresh",
    "stations.refreshing": "Nagre-refresh...",
    "stations.newStation": "Bagong Estasyon",
    "stations.eyebrow": "Kahandaang operational sa buong lalawigan",
    "stations.title": "Readiness board ng mga fire station",
    "stations.help":
      "Ihambing ang personnel, apparatus, kondisyon ng resources, at kasalukuyang workload gamit ang aktuwal na station records.",
    "stations.operationalPicture": "Operational picture",
    "stations.stationOne": "{count} estasyon",
    "stations.stationCount": "{count} estasyon",
    "stations.summaryAria": "Buod ng station readiness",
    "stations.totalStations": "Mga estasyon",
    "stations.totalStationsHelp": "Mga aktibong estasyon sa kasalukuyang board",
    "stations.readyStations": "Handa",
    "stations.readyStationsHelp": "Mga estasyong pumapasa sa readiness thresholds",
    "stations.availablePersonnel": "Available na personnel",
    "stations.availablePersonnelHelp": "Handang tumugon mula sa estasyon",
    "stations.availableTrucks": "Available na trucks",
    "stations.availableTrucksHelp": "Aktibong apparatus na kasalukuyang available",
    "stations.search": "Hanapin ang estasyon, munisipyo, o code...",
    "stations.searchAria": "Maghanap ng fire station",
    "stations.clearSearch": "Burahin ang station search",
    "stations.readinessFilterAria": "I-filter ayon sa readiness",
    "stations.allReadiness": "Lahat ng readiness",
    "stations.municipalityFilterAria": "I-filter ayon sa munisipyo o lungsod",
    "stations.allMunicipalities": "Lahat ng munisipyo / lungsod",
    "stations.clearFilters": "I-clear ang filters",
    "stations.boardEyebrow": "Mga operational station",
    "stations.boardTitle": "Readiness board",
    "stations.boardHelp":
      "Pumili ng estasyon para suriin ang operational record at resources nito.",
    "stations.resultOne": "{count} resulta",
    "stations.results": "{count} resulta",
    "stations.personnelShort": "personnel",
    "stations.trucksShort": "trucks",
    "stations.activeShort": "active",
    "stations.noMunicipalAdmin": "Wala pang nakatalagang municipal administrator",
    "stations.shortageCount": "{count} shortage",
    "stations.noStations": "Walang nahanap na estasyon",
    "stations.noStationsFiltered":
      "Walang estasyong tumutugma sa kasalukuyang search at readiness filters.",
    "stations.noStationsDefault":
      "Walang available na aktibong provincial station record.",
    "stations.management": "Pamamahala ng estasyon",
    "stations.editStation": "I-edit ang estasyon",
    "stations.createStation": "Gumawa ng estasyon",
    "stations.formHelp":
      "Ang provincial station metadata ang ginagamit sa common operational directory.",
    "stations.stationCode": "Station code",
    "stations.stationName": "Pangalan ng estasyon",
    "stations.province": "Lalawigan",
    "stations.municipalityCity": "Munisipyo / Lungsod",
    "stations.chooseMunicipality": "Piliin ang munisipalidad o lungsod",
    "stations.address": "Address",
    "stations.contactNumber": "Contact number",
    "stations.operatingStatus": "Operating status",
    "stations.latitude": "Latitude",
    "stations.longitude": "Longitude",
    "stations.coverageArea": "Coverage area",
    "stations.coveragePlaceholder":
      "Mga barangay, zone, o geographic coverage notes",
    "stations.activeStation": "Aktibong estasyon",
    "stations.currentAdminPreserved":
      "Mananatiling nakatalaga ang kasalukuyang municipal administrator: {name}",
    "stations.saveStation": "I-save ang estasyon",
    "stations.saving": "Sine-save...",
    "stations.stationCreated": "Nagawa ang estasyon",
    "stations.stationCreatedHelp":
      "Matagumpay na nagawa ang provincial station record.",
    "stations.stationUpdated": "Na-update ang estasyon",
    "stations.stationUpdatedHelp":
      "Matagumpay na na-update ang provincial station record.",
    "stations.stationSaveError": "Hindi na-save ang estasyon",
    "stations.stationSaveErrorHelp":
      "Suriin ang station fields at subukan muli.",
    "stations.closeStation": "Isara ang station details",
    "stations.backToStations": "Bumalik sa mga estasyon",
    "stations.calculatedRecords": "Kinakalkula mula sa aktuwal na station records",
    "stations.detailsTabsAria": "Mga seksyon ng station details",
    "stations.overview": "Buod",
    "stations.personnel": "Personnel",
    "stations.trucks": "Trucks",
    "stations.resources": "Resources",
    "stations.resourceShortages": "Resource shortages",
    "stations.shortageHelp": "Unavailable o hindi serviceable na records",
    "stations.activeIncidents": "Aktibong incidents",
    "stations.activeIncidentHelp": "Assigned, accepted, o deployed",
    "stations.ofTotal": "sa {count} aktibong records",
    "stations.stationDetails": "Detalye ng estasyon",
    "stations.coordinates": "Coordinates",
    "stations.coordinatesUnavailable": "Walang coordinates",
    "stations.coverageUnavailable": "Wala pang naitalang coverage area.",
    "stations.detailErrorTitle": "Hindi ma-load ang station records",
    "stations.detailErrorHelp":
      "Hindi ma-load ang records ng napiling estasyon.",
    "stations.stationTeam": "Station team",
    "stations.personnelRecords": "Personnel records",
    "stations.personOne": "{count} tao",
    "stations.people": "{count} tao",
    "stations.noPersonnel": "Walang personnel records",
    "stations.noPersonnelHelp":
      "Walang operational personnel na kasalukuyang nakarehistro sa estasyong ito.",
    "stations.apparatus": "Fire apparatus",
    "stations.truckRecords": "Truck records",
    "stations.truckOne": "{count} truck",
    "stations.truckCount": "{count} trucks",
    "stations.addTruck": "Magdagdag ng fire apparatus",
    "stations.addTruckHelp":
      "Gumawa ng operational truck record para sa estasyong ito.",
    "stations.unitCode": "Unit code",
    "stations.truckName": "Pangalan ng truck",
    "stations.truckType": "Uri",
    "stations.waterCapacity": "Water capacity (L)",
    "stations.truckStatus": "Status",
    "stations.lastInspected": "Huling inspection",
    "stations.notes": "Notes",
    "stations.capacityUnavailable": "walang capacity information",
    "stations.inspected": "Na-inspect noong {date}",
    "stations.noTrucks": "Walang fire trucks na naitala",
    "stations.noTrucksHelp":
      "Wala pang apparatus records na idinagdag sa estasyong ito.",
    "stations.truckAdded": "Naidagdag ang fire truck",
    "stations.truckAddedHelp":
      "Matagumpay na naidagdag ang apparatus record.",
    "stations.truckSaveError": "Hindi na-save ang truck",
    "stations.truckSaveErrorHelp":
      "Suriin ang apparatus fields at subukan muli.",
    "stations.equipment": "Equipment at supplies",
    "stations.resourceRecords": "Resource records",
    "stations.resourceOne": "{count} resource",
    "stations.resourceCount": "{count} resources",
    "stations.saveResource": "I-save ang station resource",
    "stations.saveResourceHelp":
      "Gumawa o mag-update ng resource gamit ang parehong category at pangalan.",
    "stations.category": "Kategorya",
    "stations.resourceName": "Pangalan ng resource",
    "stations.totalQuantity": "Kabuuang quantity",
    "stations.availableQuantity": "Available na quantity",
    "stations.condition": "Kondisyon",
    "stations.availableOfTotal": "{available}/{total} available",
    "stations.noResources": "Walang resource records",
    "stations.noResourcesHelp":
      "Wala pang equipment o supply records na idinagdag sa estasyong ito.",
    "stations.resourceSaved": "Na-save ang resource",
    "stations.resourceSavedHelp":
      "Matagumpay na na-save ang station resource record.",
    "stations.resourceSaveError": "Hindi na-save ang resource",
    "stations.resourceSaveErrorHelp":
      "Suriin ang resource fields at subukan muli.",
    "stations.loadErrorTitle": "Hindi ma-load ang mga estasyon",
    "stations.loadErrorHelp": "Hindi ma-load ang station readiness.",
    "stations.selectStation": "Pumili ng estasyon",
    "stations.selectStationHelp":
      "Buksan ang isang estasyon para suriin ang readiness, personnel, apparatus, at resource information.",
    "common.close": "Isara",
    "common.cancel": "Kanselahin",
    "common.notAvailable": "Hindi available",

    "readiness.ready": "Handa",
    "readiness.limited": "Limitado",
    "readiness.unavailable": "Hindi available",
    "readiness.offline": "Offline",
    "operating.operational": "Operational",
    "operating.limited": "Limitado",
    "operating.offline": "Offline",
    "availability.available": "Available",
    "availability.assigned": "Naitalaga",
    "availability.off_duty": "Off duty",
    "availability.leave": "Naka-leave",
    "availability.unavailable": "Hindi available",
    "truckStatus.available": "Available",
    "truckStatus.assigned": "Naitalaga",
    "truckStatus.responding": "Tumutugon",
    "truckStatus.maintenance": "Maintenance",
    "truckStatus.out_of_service": "Out of service",
    "truckType.fire_engine": "Fire engine",
    "truckType.tanker": "Tanker",
    "truckType.rescue": "Rescue",
    "truckType.ladder": "Ladder",
    "truckType.ambulance": "Ambulance",
    "truckType.support": "Support",
    "condition.serviceable": "Serviceable",
    "condition.limited": "Limitado",
    "condition.maintenance": "Maintenance",
    "condition.unserviceable": "Unserviceable",
    "role.bfpPersonnel": "BFP Personnel",
  },
};

const {
  theme,
  compactLayout,
  reducedMotion,
  toggleTheme,
} = useTheme();

const { user, userRole } = useAuth();
const { t, locale } = useI18n(messages);

const stations = ref([]);
const selected = ref(null);
const loading = ref(true);
const refreshing = ref(false);
const saving = ref(false);
const savingResource = ref(false);
const editing = ref(false);

const search = ref("");
const status = ref("");
const municipality = ref("");
const activeTab = ref("overview");

const personnel = ref([]);
const trucks = ref([]);
const resources = ref([]);
const detailLoading = ref("");
const detailError = ref("");
const detailPanel = ref(null);
const isMobileScreen = ref(false);

const stationCache = new globalThis.Map();

const notice = reactive({
  open: false,
  variant: "info",
  title: "",
  message: "",
});

const form = reactive({
  id: null,
  code: "",
  name: "",
  province: "Oriental Mindoro",
  municipality_city: "",
  address: "",
  contact_number: "",
  operating_status: "operational",
  latitude: null,
  longitude: null,
  is_active: true,
  coverage_area: "",
  municipal_admin_id: null,
});

const truckForm = reactive({
  unit_code: "",
  name: "",
  type: "fire_engine",
  status: "available",
  water_capacity_liters: null,
  last_inspected_at: null,
  notes: "",
  is_active: true,
});

const resourceForm = reactive({
  category: "",
  name: "",
  quantity_total: 0,
  quantity_available: 0,
  condition_status: "serviceable",
  notes: "",
});

const tabs = computed(() => [
  { key: "overview", label: t("stations.overview"), icon: Activity },
  { key: "personnel", label: t("stations.personnel"), icon: UsersRound },
  { key: "trucks", label: t("stations.trucks"), icon: Truck },
  { key: "resources", label: t("stations.resources"), icon: PackageCheck },
]);

const canCreateStation = computed(
  () =>
    userRole.value ===
    ROLES.PROVINCIAL_BFP_ADMINISTRATOR,
);

const canEditSelected = computed(
  () => canCreateStation.value,
);

const canManageResources = computed(() => {
  if (!selected.value) return false;

  if (canCreateStation.value) return true;

  return (
    userRole.value ===
      ROLES.MUNICIPAL_BFP_ADMINISTRATOR &&
    Number(user.value?.station_id) ===
      Number(selected.value.station.id)
  );
});

const readyStationCount = computed(
  () =>
    stations.value.filter(
      (item) => item.readiness.status === "ready",
    ).length,
);

const availablePersonnelCount = computed(
  () =>
    stations.value.reduce(
      (total, item) =>
        total +
        Number(item.readiness.personnel.available || 0),
      0,
    ),
);

const availableTruckCount = computed(
  () =>
    stations.value.reduce(
      (total, item) =>
        total +
        Number(item.readiness.trucks.available || 0),
      0,
    ),
);

const municipalityOptions = computed(() =>
  [
    ...new Set(
      stations.value
        .map((item) => item.station.municipality_city)
        .filter(Boolean),
    ),
  ].sort((a, b) => a.localeCompare(b)),
);

const hasFilters = computed(
  () =>
    Boolean(search.value) ||
    Boolean(status.value) ||
    Boolean(municipality.value),
);

const filteredStations = computed(() => {
  const query = search.value.trim().toLowerCase();

  return stations.value.filter((item) => {
    if (
      status.value &&
      item.readiness.status !== status.value
    ) {
      return false;
    }

    if (
      municipality.value &&
      item.station.municipality_city !== municipality.value
    ) {
      return false;
    }

    if (!query) return true;

    return [
      item.station.name,
      item.station.code,
      item.station.municipality_city,
      item.station.address,
    ]
      .filter(Boolean)
      .join(" ")
      .toLowerCase()
      .includes(query);
  });
});

const coordinateLabel = computed(() => {
  const lat = selected.value?.station?.latitude;
  const lng = selected.value?.station?.longitude;

  if (
    lat == null ||
    lng == null ||
    Number.isNaN(Number(lat)) ||
    Number.isNaN(Number(lng))
  ) {
    return t("stations.coordinatesUnavailable");
  }

  return `${Number(lat).toFixed(5)}, ${Number(lng).toFixed(5)}`;
});

function notify(variant, title, message) {
  Object.assign(notice, {
    open: true,
    variant,
    title,
    message,
  });
}

function cacheFor(stationId) {
  const key = String(stationId);

  if (!stationCache.has(key)) {
    stationCache.set(key, {
      personnel: null,
      trucks: null,
      resources: null,
    });
  }

  return stationCache.get(key);
}

function syncCurrentRecords() {
  if (!selected.value?.station?.id) {
    personnel.value = [];
    trucks.value = [];
    resources.value = [];
    return;
  }

  const cache = cacheFor(selected.value.station.id);

  personnel.value = cache.personnel || [];
  trucks.value = cache.trucks || [];
  resources.value = cache.resources || [];
}

function clearFilters() {
  search.value = "";
  status.value = "";
  municipality.value = "";
}

function readinessLabel(value) {
  return t(`readiness.${value || "unavailable"}`);
}

function operatingStatusLabel(value) {
  return t(`operating.${value || "offline"}`);
}

function availabilityLabel(value) {
  return t(`availability.${value || "unavailable"}`);
}

function truckStatusLabel(value) {
  return t(`truckStatus.${value || "out_of_service"}`);
}

function truckTypeLabel(value) {
  return t(`truckType.${value || "support"}`);
}

function conditionLabel(value) {
  return t(`condition.${value || "unserviceable"}`);
}

function personnelRoleLabel() {
  return t("role.bfpPersonnel");
}

function administratorLabel(administrator) {
  if (!administrator) {
    return t("stations.noMunicipalAdmin");
  }

  return [
    administrator.rank,
    administrator.name,
  ]
    .filter(Boolean)
    .join(" ");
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

function numberFormat(value) {
  return new Intl.NumberFormat(locale.value).format(
    Number(value || 0),
  );
}

function formatDate(value) {
  if (!value) return "—";

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) return "—";

  return new Intl.DateTimeFormat(locale.value, {
    year: "numeric",
    month: "long",
    day: "numeric",
  }).format(date);
}

async function loadBoard({
  silent = false,
} = {}) {
  if (silent) {
    refreshing.value = true;
  } else {
    loading.value = true;
  }

  try {
    const data = await fetchStationReadiness();
    stations.value = data.stations || [];

    if (selected.value) {
      const selectedId = selected.value.station.id;
      const fresh = stations.value.find(
        (item) =>
          Number(item.station.id) === Number(selectedId),
      );

      if (fresh) {
        selected.value = fresh;
      } else {
        closeSelected();
      }
    }
  } catch (error) {
    notify(
      "error",
      t("stations.loadErrorTitle"),
      firstApiError(
        error,
        t("stations.loadErrorHelp"),
      ),
    );
  } finally {
    loading.value = false;
    refreshing.value = false;
  }
}

async function refreshBoard() {
  await loadBoard({ silent: true });
}

function selectStation(item) {
  selected.value = item;
  editing.value = false;
  activeTab.value = "overview";
  detailError.value = "";
  detailLoading.value = "";
  syncCurrentRecords();

  if (isMobileScreen.value) {
    nextTick(() => {
      detailPanel.value?.scrollTo?.({
        top: 0,
        behavior: reducedMotion.value ? "auto" : "smooth",
      });
    });
  }
}

function closeSelected() {
  selected.value = null;
  editing.value = false;
  activeTab.value = "overview";
  detailLoading.value = "";
  detailError.value = "";
  personnel.value = [];
  trucks.value = [];
  resources.value = [];
}

async function setTab(tab) {
  activeTab.value = tab;
  detailError.value = "";

  if (tab !== "overview") {
    await loadTabData(tab);
  }
}

async function loadTabData(
  tab,
  { force = false } = {},
) {
  const stationId = selected.value?.station?.id;

  if (!stationId || tab === "overview") return;

  const cache = cacheFor(stationId);

  if (!force && cache[tab] !== null) {
    if (tab === "personnel") {
      personnel.value = cache.personnel;
    } else if (tab === "trucks") {
      trucks.value = cache.trucks;
    } else if (tab === "resources") {
      resources.value = cache.resources;
    }
    return;
  }

  detailLoading.value = tab;
  detailError.value = "";

  try {
    let data;

    if (tab === "personnel") {
      data = await fetchStationPersonnel(stationId);
      cache.personnel = data.personnel || [];

      if (
        Number(selected.value?.station?.id) ===
        Number(stationId)
      ) {
        personnel.value = cache.personnel;
      }
    }

    if (tab === "trucks") {
      data = await fetchStationTrucks(stationId);
      cache.trucks = data.trucks || [];

      if (
        Number(selected.value?.station?.id) ===
        Number(stationId)
      ) {
        trucks.value = cache.trucks;
      }
    }

    if (tab === "resources") {
      data = await fetchStationResources(stationId);
      cache.resources = data.resources || [];

      if (
        Number(selected.value?.station?.id) ===
        Number(stationId)
      ) {
        resources.value = cache.resources;
      }
    }
  } catch (error) {
    if (
      Number(selected.value?.station?.id) ===
      Number(stationId)
    ) {
      detailError.value = firstApiError(
        error,
        t("stations.detailErrorHelp"),
      );
    }
  } finally {
    if (detailLoading.value === tab) {
      detailLoading.value = "";
    }
  }
}

let previousBodyOverflow = "";
let bodyScrollLocked = false;
let mobileMediaQuery = null;

function closeStationModal() {
  if (saving.value) return;
  editing.value = false;
}

function updateMobileScreen(eventOrQuery) {
  isMobileScreen.value = Boolean(eventOrQuery?.matches);
}

function syncBodyScrollLock() {
  if (typeof document === "undefined") return;

  const shouldLock =
    editing.value ||
    (isMobileScreen.value && Boolean(selected.value));

  if (shouldLock && !bodyScrollLocked) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    bodyScrollLocked = true;
    return;
  }

  if (!shouldLock && bodyScrollLocked) {
    document.body.style.overflow = previousBodyOverflow;
    bodyScrollLocked = false;
  }
}

function handleStationPageKeydown(event) {
  if (event.key !== "Escape") return;

  if (editing.value && !saving.value) {
    closeStationModal();
    return;
  }

  if (isMobileScreen.value && selected.value) {
    closeSelected();
  }
}

watch(
  [editing, selected, isMobileScreen],
  syncBodyScrollLock,
);

function resetStationForm() {
  Object.assign(form, {
    id: null,
    code: "",
    name: "",
    province: locationCatalog.province.name,
    municipality_city: "",
    address: "",
    contact_number: "",
    operating_status: "operational",
    latitude: null,
    longitude: null,
    is_active: true,
    coverage_area: "",
    municipal_admin_id: null,
  });
}

function newStation() {
  resetStationForm();
  editing.value = true;
}

function editStation() {
  if (!selected.value) return;

  Object.assign(form, {
    id: selected.value.station.id,
    code: selected.value.station.code || "",
    name: selected.value.station.name || "",
    province:
      selected.value.station.province ||
      locationCatalog.province.name,
    municipality_city:
      selected.value.station.municipality_city || "",
    address: selected.value.station.address || "",
    contact_number:
      selected.value.station.contact_number || "",
    operating_status:
      selected.value.station.operating_status ||
      "operational",
    latitude: selected.value.station.latitude ?? null,
    longitude: selected.value.station.longitude ?? null,
    is_active:
      selected.value.station.is_active !== false,
    coverage_area:
      selected.value.station.coverage_area || "",
    municipal_admin_id:
      selected.value.station.municipal_admin_id ?? null,
  });

  editing.value = true;
}

async function saveStation() {
  saving.value = true;
  const wasEditing = Boolean(form.id);

  try {
    const payload = {
      ...form,
      province: locationCatalog.province.name,
    };
    delete payload.id;

    const data = form.id
      ? await updateStation(form.id, payload)
      : await createStation(payload);

    const stationId =
      data?.station?.station?.id ||
      form.id;

    notify(
      "success",
      wasEditing
        ? t("stations.stationUpdated")
        : t("stations.stationCreated"),
      wasEditing
        ? t("stations.stationUpdatedHelp")
        : t("stations.stationCreatedHelp"),
    );

    editing.value = false;
    await loadBoard({ silent: true });

    const item = stations.value.find(
      (station) =>
        Number(station.station.id) ===
        Number(stationId),
    );

    if (item) {
      selectStation(item);
    }
  } catch (error) {
    notify(
      "error",
      t("stations.stationSaveError"),
      firstApiError(
        error,
        t("stations.stationSaveErrorHelp"),
      ),
    );
  } finally {
    saving.value = false;
  }
}

function resetTruckForm() {
  Object.assign(truckForm, {
    unit_code: "",
    name: "",
    type: "fire_engine",
    status: "available",
    water_capacity_liters: null,
    last_inspected_at: null,
    notes: "",
    is_active: true,
  });
}

async function addTruck() {
  if (!selected.value) return;

  const stationId = selected.value.station.id;
  savingResource.value = true;

  try {
    const data = await createStationTruck(
      stationId,
      { ...truckForm },
    );

    const cache = cacheFor(stationId);
    const current = cache.trucks || trucks.value || [];
    cache.trucks = [...current, data.truck].sort(
      (left, right) =>
        String(left.unit_code || "").localeCompare(
          String(right.unit_code || ""),
        ),
    );

    trucks.value = cache.trucks;
    resetTruckForm();

    notify(
      "success",
      t("stations.truckAdded"),
      t("stations.truckAddedHelp"),
    );

    await loadBoard({ silent: true });
  } catch (error) {
    notify(
      "error",
      t("stations.truckSaveError"),
      firstApiError(
        error,
        t("stations.truckSaveErrorHelp"),
      ),
    );
  } finally {
    savingResource.value = false;
  }
}

function resetResourceForm() {
  Object.assign(resourceForm, {
    category: "",
    name: "",
    quantity_total: 0,
    quantity_available: 0,
    condition_status: "serviceable",
    notes: "",
  });
}

async function saveResource() {
  if (!selected.value) return;

  const stationId = selected.value.station.id;
  savingResource.value = true;

  try {
    const data = await saveStationResource(
      stationId,
      { ...resourceForm },
    );

    const cache = cacheFor(stationId);
    const current = [
      ...(cache.resources || resources.value || []),
    ];

    const index = current.findIndex(
      (item) => item.id === data.resource.id,
    );

    if (index >= 0) {
      current[index] = data.resource;
    } else {
      current.push(data.resource);
    }

    cache.resources = current.sort((left, right) => {
      const categoryCompare = String(
        left.category || "",
      ).localeCompare(String(right.category || ""));

      if (categoryCompare !== 0) {
        return categoryCompare;
      }

      return String(left.name || "").localeCompare(
        String(right.name || ""),
      );
    });

    resources.value = cache.resources;
    resetResourceForm();

    notify(
      "success",
      t("stations.resourceSaved"),
      t("stations.resourceSavedHelp"),
    );

    await loadBoard({ silent: true });
  } catch (error) {
    notify(
      "error",
      t("stations.resourceSaveError"),
      firstApiError(
        error,
        t("stations.resourceSaveErrorHelp"),
      ),
    );
  } finally {
    savingResource.value = false;
  }
}

onMounted(() => {
  mobileMediaQuery = window.matchMedia("(max-width: 560px)");
  updateMobileScreen(mobileMediaQuery);

  if (mobileMediaQuery.addEventListener) {
    mobileMediaQuery.addEventListener(
      "change",
      updateMobileScreen,
    );
  } else {
    mobileMediaQuery.addListener(updateMobileScreen);
  }

  window.addEventListener(
    "keydown",
    handleStationPageKeydown,
  );

  syncBodyScrollLock();
  loadBoard();
});

onBeforeUnmount(() => {
  window.removeEventListener(
    "keydown",
    handleStationPageKeydown,
  );

  if (mobileMediaQuery?.removeEventListener) {
    mobileMediaQuery.removeEventListener(
      "change",
      updateMobileScreen,
    );
  } else {
    mobileMediaQuery?.removeListener?.(
      updateMobileScreen,
    );
  }

  if (
    typeof document !== "undefined" &&
    bodyScrollLocked
  ) {
    document.body.style.overflow = previousBodyOverflow;
    bodyScrollLocked = false;
  }
});
</script>

<style scoped>
.page {
  width: 100%;
  min-width: 0;
  max-width: 100%;
  min-height: 100%;
  overflow-x: clip;
  background: var(--bg-primary);
  color: var(--text-primary);
  font-size: var(--bfp-font-body);
}

.content {
  box-sizing: border-box;
  width: min(1500px, 100%);
  max-width: 100%;
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.7rem;
}

.primary,
.ghost,
.action-btn,
.header-action,
.icon-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  border-radius: 0.55rem;
  font: inherit;
  font-size: var(--bfp-font-label);
  font-weight: 780;
  cursor: pointer;
}

.primary {
  min-height: 2.25rem;
  padding: 0.4rem 0.58rem;
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}

.primary:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
}

.ghost,
.action-btn,
.header-action,
.icon-button {
  min-height: 2.25rem;
  padding: 0.4rem 0.55rem;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}

.primary:disabled,
.ghost:disabled,
.action-btn:disabled,
.header-action:disabled,
.icon-button:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}

.icon-button {
  width: 2.1rem;
  padding: 0;
}

.header-action {
  max-width: 100%;
  min-width: 0;
  white-space: nowrap;
}

.header-create {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
}

.header-create:hover:not(:disabled) {
  border-color: #b91c1c;
  background: #b91c1c;
  color: #fff;
}

.intro-card,
.summary-card,
.filter-card,
.board-card,
.detail-panel {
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
  border-radius: 0.8rem;
}

.intro-icon {
  display: grid;
  width: 2.65rem;
  height: 2.65rem;
  place-items: center;
  border-radius: 0.68rem;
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

.intro-copy h1 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.22;
}

.intro-copy p {
  max-width: 900px;
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.4;
}

.live-chip {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.38rem;
  align-items: center;
  min-width: 145px;
  padding: 0.42rem 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.56rem;
  background: var(--bg-primary);
}

.live-dot {
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 999px;
  background: #16a34a;
  box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.08);
}

.live-chip span,
.live-chip strong {
  display: block;
}

.live-chip div > span {
  color: var(--text-tertiary);
  font-size: 0.6rem;
}

.live-chip strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-small);
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.46rem;
  margin-top: 0.6rem;
}

.summary-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.42rem;
  align-items: center;
  min-width: 0;
  padding: 0.5rem;
  border-radius: 0.62rem;
}

.summary-icon,
.metric-icon,
.section-icon,
.detail-icon,
.record-icon,
.empty-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
}

.summary-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.summary-card > div {
  min-width: 0;
}

.summary-card span,
.summary-card strong,
.summary-card small {
  display: block;
}

.summary-card > div > span {
  color: var(--text-tertiary);
  font-size: var(--bfp-font-small);
  font-weight: 760;
}

.summary-card strong {
  margin-top: 0.03rem;
  font-size: var(--bfp-font-stat);
  line-height: 1;
}

.summary-card small {
  overflow: hidden;
  margin-top: 0.04rem;
  color: var(--text-tertiary);
  font-size: 0.59rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.filter-card {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 0.34fr) minmax(0, 0.4fr) auto;
  gap: 0.42rem;
  margin-top: 0.6rem;
  padding: 0.5rem;
  border-radius: 0.65rem;
}

.filter-card > *,
.workspace > *,
.station-board > *,
.station-card > *,
.summary-grid > * {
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
  border-radius: 0.52rem;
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
  min-width: 0;
  width: 100%;
  border: 0;
  outline: 0;
  background: transparent;
  color: var(--text-primary);
  font: inherit;
  font-size: var(--bfp-font-meta);
  text-overflow: ellipsis;
}

.search-control input {
  padding: 0.42rem 0;
}

.select-control select {
  min-height: 2.15rem;
}

.clear-search {
  display: grid;
  width: 1.55rem;
  height: 1.55rem;
  place-items: center;
  flex-shrink: 0;
  padding: 0;
  border: 0;
  border-radius: 0.4rem;
  background: transparent;
  color: var(--text-tertiary);
  cursor: pointer;
}

.select-control select option,
.station-form select option,
.resource-form select option {
  background: #fff;
  color: #111827;
}

:global(html[data-theme="dark"]) .select-control select,
:global(html[data-theme="dark"]) .station-form select,
:global(html[data-theme="dark"]) .resource-form select {
  color-scheme: dark;
}

:global(html[data-theme="dark"]) .select-control select option,
:global(html[data-theme="dark"]) .station-form select option,
:global(html[data-theme="dark"]) .resource-form select option {
  background: #0b0b0b;
  color: #fff;
}

.workspace {
  display: grid;
  width: 100%;
  min-width: 0;
  overflow: visible;
  grid-template-columns: minmax(0, 1.35fr) minmax(330px, 0.65fr);
  gap: 0.6rem;
  align-items: start;
  margin-top: 0.6rem;
}

.board-card,
.detail-panel {
  border-radius: 0.82rem;
}

.board-card {
  overflow: hidden;
}

.section-head,
.detail-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.6rem;
  padding: 0.62rem 0.68rem;
  border-bottom: 1px solid var(--border-light);
}

.section-title,
.detail-heading {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.42rem;
}

.section-icon,
.detail-icon {
  width: 2.05rem;
  height: 2.05rem;
  border-radius: 0.54rem;
}

.section-title h2,
.detail-heading h2 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-section);
}

.section-title p,
.detail-heading p {
  margin: 0.04rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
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

.station-board {
  display: grid;
  width: 100%;
  min-width: 0;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.45rem;
  padding: 0.52rem;
}

.station-card {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.4rem;
  align-items: start;
  min-width: 0;
  padding: 0.55rem;
  border: 1px solid var(--border-light);
  border-radius: 0.62rem;
  background: var(--bg-primary);
  color: var(--text-primary);
  font: inherit;
  text-align: left;
  cursor: pointer;
  transition:
    border-color 0.14s ease,
    box-shadow 0.14s ease,
    transform 0.14s ease;
}

.station-card:hover:not(.loading-station),
.station-card.selected {
  border-color: rgba(220, 38, 38, 0.35);
  box-shadow: 0 6px 18px rgba(15, 23, 42, 0.045);
}

.station-card.selected {
  box-shadow:
    inset 3px 0 #dc2626,
    0 6px 18px rgba(15, 23, 42, 0.045);
}

.station-icon {
  display: grid;
  width: 2.12rem;
  height: 2.12rem;
  place-items: center;
  border-radius: 0.55rem;
}

.station-copy {
  min-width: 0;
}

.station-reference {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.25rem;
  flex-wrap: wrap;
}

.station-reference > strong {
  color: #dc2626;
  font-size: 0.6rem;
  font-weight: 850;
  letter-spacing: 0.035em;
}

.readiness-pill,
.record-pill,
.shortage-chip {
  display: inline-flex;
  min-height: 1.25rem;
  align-items: center;
  justify-content: center;
  gap: 0.16rem;
  padding: 0.1rem 0.28rem;
  border-radius: 999px;
  font-size: 0.55rem;
  font-weight: 840;
  line-height: 1.1;
}

.station-copy h3 {
  overflow: hidden;
  margin: 0.08rem 0 0;
  font-size: var(--bfp-font-label);
  line-height: 1.25;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.station-copy p {
  display: flex;
  align-items: center;
  gap: 0.16rem;
  overflow: hidden;
  margin: 0.08rem 0 0;
  color: var(--text-secondary);
  font-size: 0.59rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.station-arrow {
  align-self: center;
  color: var(--text-tertiary);
}

.station-metrics {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.28rem;
}

.station-metrics span {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.16rem;
  padding: 0.3rem 0.34rem;
  border-radius: 0.45rem;
  background: var(--bg-secondary);
  color: var(--text-secondary);
  font-size: 0.57rem;
  white-space: nowrap;
}

.station-metrics strong {
  color: var(--text-primary);
}

.station-footer {
  grid-column: 1 / -1;
  display: flex;
  min-width: 0;
  align-items: center;
  justify-content: space-between;
  gap: 0.35rem;
  padding-top: 0.38rem;
  border-top: 1px solid var(--border-light);
}

.station-footer > span:first-child {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 0.16rem;
  overflow: hidden;
  color: var(--text-secondary);
  font-size: 0.57rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shortage-chip {
  flex-shrink: 0;
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
}

.detail-panel {
  position: sticky;
  top: 83px;
  align-self: start;
  height: fit-content;
  min-height: 0;
  max-height: calc(100dvh - 91px);
  overflow-y: auto;
  overflow-x: hidden;
  overscroll-behavior: contain;
  z-index: 12;
}

.detail-panel.empty-panel {
  min-height: 250px;
}

.detail-panel {
  scrollbar-width: thin;
}

.detail-panel::-webkit-scrollbar {
  width: 6px;
}

.detail-panel::-webkit-scrollbar-thumb {
  border-radius: 999px;
  background: var(--border-light);
}

.detail-head {
  align-items: flex-start;
}

.detail-heading > div {
  min-width: 0;
}

.detail-heading p {
  max-width: 420px;
}

.detail-head-actions {
  display: flex;
  gap: 0.28rem;
}

.mobile-detail-back {
  display: none;
}

.readiness-banner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
  padding: 0.55rem 0.65rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-primary);
}

.readiness-banner > div {
  display: flex;
  align-items: center;
  gap: 0.38rem;
}

.readiness-icon {
  display: grid;
  width: 1.9rem;
  height: 1.9rem;
  place-items: center;
  border-radius: 0.5rem;
}

.readiness-banner strong,
.readiness-banner span {
  display: block;
}

.readiness-banner strong {
  font-size: var(--bfp-font-label);
}

.readiness-banner span {
  margin-top: 0.02rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
}

.readiness-banner p {
  display: flex;
  align-items: center;
  gap: 0.18rem;
  margin: 0;
  color: var(--text-secondary);
  font-size: 0.59rem;
  text-align: right;
}

.tabs {
  display: flex;
  gap: 0.12rem;
  overflow-x: auto;
  padding: 0 0.55rem;
  border-bottom: 1px solid var(--border-light);
  scrollbar-width: thin;
}

.tabs button {
  display: inline-flex;
  min-height: 2.2rem;
  align-items: center;
  gap: 0.2rem;
  flex-shrink: 0;
  padding: 0.38rem 0.42rem;
  border: 0;
  border-bottom: 2px solid transparent;
  background: transparent;
  color: var(--text-secondary);
  font: inherit;
  font-size: var(--bfp-font-small);
  font-weight: 780;
  cursor: pointer;
}

.tabs button.active {
  border-bottom-color: #dc2626;
  color: #dc2626;
}

.overview-tab {
  padding: 0.6rem;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.38rem;
}

.detail-grid article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.12rem 0.34rem;
  align-items: center;
  min-width: 0;
  padding: 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
}

.metric-icon {
  grid-row: 1 / span 3;
  width: 1.85rem;
  height: 1.85rem;
  border-radius: 0.48rem;
}

.detail-grid strong {
  font-size: 1rem;
  line-height: 1;
}

.detail-grid span:not(.metric-icon) {
  color: var(--text-secondary);
  font-size: 0.59rem;
}

.detail-grid small {
  color: var(--text-tertiary);
  font-size: 0.53rem;
}

.overview-sections {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.38rem;
  margin-top: 0.42rem;
}

.info-card {
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.55rem;
  background: var(--bg-primary);
}

.info-card header {
  display: flex;
  align-items: center;
  gap: 0.22rem;
  color: #2563eb;
  font-size: var(--bfp-font-small);
}

.info-card dl {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.34rem;
  margin: 0.42rem 0 0;
}

.info-card dl div {
  min-width: 0;
}

.info-card dt {
  color: var(--text-tertiary);
  font-size: 0.54rem;
}

.info-card dd {
  overflow-wrap: anywhere;
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-small);
  font-weight: 720;
}

.info-card > p {
  margin: 0.3rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
  white-space: pre-wrap;
}

.records-tab {
  min-height: 390px;
  padding: 0.58rem;
}

.records-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.45rem;
  margin-bottom: 0.45rem;
}

.records-head h3 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-label);
}

.record-list {
  display: grid;
  gap: 0.3rem;
}

.record-row {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.38rem;
  align-items: center;
  min-width: 0;
  padding: 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
}

.avatar,
.record-icon {
  width: 1.9rem;
  height: 1.9rem;
  border-radius: 0.5rem;
}

.avatar {
  display: grid;
  place-items: center;
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
  font-size: 0.59rem;
  font-weight: 850;
}

.record-copy {
  min-width: 0;
}

.record-copy strong,
.record-copy small {
  display: block;
}

.record-copy strong {
  overflow: hidden;
  font-size: var(--bfp-font-small);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.record-copy small {
  overflow-wrap: anywhere;
  margin-top: 0.03rem;
  color: var(--text-tertiary);
  font-size: 0.56rem;
  line-height: 1.3;
}

.station-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  padding: 0.75rem;
  background: rgba(2, 6, 23, 0.62);
  backdrop-filter: blur(3px);
}

.station-modal {
  box-sizing: border-box;
  display: flex;
  width: min(760px, 100%);
  max-width: 100%;
  max-height: min(78svh, 680px);
  flex-direction: column;
  overflow: hidden;
  border: 1px solid var(--border-light);
  border-radius: 0.85rem;
  background: var(--bg-secondary);
  color: var(--text-primary);
  box-shadow: 0 22px 70px rgba(0, 0, 0, 0.28);
}

.station-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.65rem;
  flex: 0 0 auto;
  padding: 0.7rem 0.75rem;
  border-bottom: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.station-modal-head .detail-heading {
  min-width: 0;
}

.station-modal-head h2 {
  margin: 0.03rem 0 0;
  font-size: var(--bfp-font-section);
}

.station-modal-head p {
  margin: 0.05rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.35;
}

.station-form.station-modal-form {
  display: flex;
  min-height: 0;
  flex: 1 1 auto;
  flex-direction: column;
  padding: 0;
  overflow: hidden;
}

.station-modal-fields {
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

.station-modal-fields::-webkit-scrollbar {
  width: 6px;
}

.station-modal-fields::-webkit-scrollbar-thumb {
  border-radius: 999px;
  background: var(--border-light);
}

.station-modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.4rem;
  flex: 0 0 auto;
  margin: 0;
  padding:
    0.58rem
    max(0.62rem, env(safe-area-inset-right))
    max(0.58rem, env(safe-area-inset-bottom))
    max(0.62rem, env(safe-area-inset-left));
  border-top: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: 0 -8px 18px rgba(15, 23, 42, 0.035);
}

.modal-cancel,
.modal-save {
  min-width: 7rem;
}

.resource-form,
.station-form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.42rem;
}

.resource-form {
  margin-bottom: 0.52rem;
  padding: 0.5rem;
  border: 1px solid var(--border-light);
  border-radius: 0.58rem;
  background: var(--bg-primary);
}

.station-form {
  padding: 0.62rem;
}

.resource-form label,
.station-form label {
  display: grid;
  gap: 0.2rem;
  min-width: 0;
}

.resource-form label > span,
.station-form label > span {
  color: var(--text-secondary);
  font-size: 0.59rem;
  font-weight: 760;
}

.resource-form input,
.resource-form select,
.resource-form textarea,
.station-form input,
.station-form select,
.station-form textarea {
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

.resource-form input:focus,
.resource-form select:focus,
.resource-form textarea:focus,
.station-form input:focus,
.station-form select:focus,
.station-form textarea:focus {
  border-color: rgba(220, 38, 38, 0.4);
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.045);
}

.resource-form textarea,
.station-form textarea {
  resize: vertical;
}

.wide,
.resource-form .wide,
.station-form .wide {
  grid-column: 1 / -1;
}

.form-section-title {
  grid-column: 1 / -1;
  display: flex;
  align-items: center;
  gap: 0.34rem;
  padding-bottom: 0.36rem;
  border-bottom: 1px solid var(--border-light);
}

.form-section-title strong,
.form-section-title small {
  display: block;
}

.form-section-title strong {
  font-size: var(--bfp-font-small);
}

.form-section-title small {
  margin-top: 0.02rem;
  color: var(--text-tertiary);
  font-size: 0.54rem;
}

.check {
  display: flex !important;
  align-items: center;
  gap: 0.32rem !important;
  min-height: 2rem;
}

.check input {
  width: auto;
  accent-color: #dc2626;
}

.form-note {
  display: flex;
  align-items: flex-start;
  gap: 0.28rem;
  padding: 0.45rem;
  border: 1px solid rgba(37, 99, 235, 0.16);
  border-radius: 0.48rem;
  background: rgba(37, 99, 235, 0.045);
  color: #2563eb;
  font-size: 0.57rem;
  line-height: 1.35;
}

.detail-empty,
.detail-state,
.mini-empty {
  display: grid;
  place-items: center;
  align-content: center;
  text-align: center;
}

.detail-empty {
  min-height: 250px;
  padding: 1.25rem 1rem;
}

.detail-empty h2,
.detail-state h3,
.mini-empty strong {
  margin: 0.36rem 0 0;
}

.detail-empty h2 {
  font-size: var(--bfp-font-section);
}

.detail-empty p,
.detail-state p,
.mini-empty span {
  max-width: 420px;
  margin: 0.12rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.mini-empty,
.detail-state {
  min-height: 180px;
  padding: 0.8rem;
  color: var(--text-tertiary);
}

.empty-state {
  grid-column: 1 / -1;
  display: grid;
  min-height: 260px;
  place-items: center;
  align-content: center;
  padding: 1rem;
  text-align: center;
  color: var(--text-secondary);
}

.empty-state h3 {
  margin: 0.4rem 0 0;
  color: var(--text-primary);
  font-size: var(--bfp-font-section);
}

.empty-state p {
  max-width: 540px;
  margin: 0.12rem 0 0.42rem;
  font-size: var(--bfp-font-small);
  line-height: 1.4;
}

.empty-icon {
  width: 2.8rem;
  height: 2.8rem;
  border-radius: 0.7rem;
  background: rgba(100, 116, 139, 0.08);
  color: #64748b;
}

.error-tone {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.record-loading {
  display: grid;
  gap: 0.3rem;
}

.record-loading article {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.38rem;
  align-items: center;
  padding: 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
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

.summary-skeleton {
  width: 2rem;
  height: 1rem;
  margin-top: 0.08rem;
}

.loading-station {
  cursor: default;
}

.station-icon-skeleton {
  width: 2.12rem;
  height: 2.12rem;
}

.loading-station-main {
  min-width: 0;
}

.line {
  height: 0.45rem;
  margin-top: 0.12rem;
}

.ref-skeleton {
  width: 35%;
}

.title-skeleton {
  width: 82%;
  height: 0.56rem;
}

.meta-skeleton {
  width: 58%;
}

.status-skeleton {
  width: 3.4rem;
  height: 1.2rem;
  border-radius: 999px;
}

.loading-metrics {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.28rem;
}

.metric-skeleton {
  height: 1.55rem;
}

.record-icon-skeleton {
  width: 1.9rem;
  height: 1.9rem;
}

.record-title-skeleton {
  width: 70%;
  height: 0.55rem;
}

.record-meta-skeleton {
  width: 52%;
}

.record-status-skeleton {
  width: 4rem;
  height: 1.2rem;
  border-radius: 999px;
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

.tone-purple {
  background: rgba(124, 58, 237, 0.08);
  color: #7c3aed;
}

.tone-orange {
  background: rgba(234, 88, 12, 0.08);
  color: #ea580c;
}

.tone-yellow {
  background: rgba(202, 138, 4, 0.08);
  color: #a16207;
}

.readiness-ready,
.availability-available,
.truck-available,
.condition-serviceable {
  background: rgba(22, 163, 74, 0.08);
  color: #15803d;
}

.readiness-limited,
.availability-assigned,
.truck-assigned,
.truck-maintenance,
.condition-limited,
.condition-maintenance {
  background: rgba(234, 88, 12, 0.08);
  color: #c2410c;
}

.readiness-unavailable,
.readiness-offline,
.availability-unavailable,
.truck-out_of_service,
.condition-unserviceable {
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}

.availability-off_duty,
.availability-leave {
  background: rgba(100, 116, 139, 0.09);
  color: #64748b;
}

.truck-responding {
  background: rgba(37, 99, 235, 0.08);
  color: #2563eb;
}

.spinning {
  animation: spin 0.8s linear infinite;
}

.compact-ui .content {
  padding-top: 0.72rem;
}

.compact-ui .intro-card,
.compact-ui .filter-card,
.compact-ui .section-head,
.compact-ui .detail-head,
.compact-ui .station-card,
.compact-ui .records-tab,
.compact-ui .station-form {
  padding-top: 0.45rem;
  padding-bottom: 0.45rem;
}

.compact-ui .summary-grid,
.compact-ui .filter-card,
.compact-ui .workspace {
  margin-top: 0.42rem;
}

.compact-ui .summary-grid,
.compact-ui .workspace,
.compact-ui .station-board {
  gap: 0.34rem;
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

@media (max-width: 1180px) {
  .station-board {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .workspace {
    grid-template-columns: 1fr;
  }

  .detail-panel {
    position: sticky;
    top: 83px;
    height: fit-content;
    max-height: calc(100dvh - 91px);
    order: -1;
    overflow-y: auto;
    overflow-x: hidden;
  }

  .detail-panel.empty-panel {
    min-height: 0;
  }

  .detail-panel.empty-panel .detail-empty {
    min-height: 180px;
  }
}

@media (max-width: 900px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filter-card {
    grid-template-columns: minmax(0, 1fr) minmax(160px, 0.46fr);
  }

  .filter-reset {
    width: 100%;
  }
}


@media (min-width: 561px) {
  .workspace {
    overflow: visible;
  }

  .detail-panel {
    position: sticky !important;
    top: 83px !important;
    align-self: start;
    height: fit-content;
    max-height: calc(100dvh - 91px);
    overflow-y: auto;
    overflow-x: hidden;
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

}

@media (max-width: 700px) {
  .content {
    padding: 0.72rem;
  }

  .intro-card {
    align-items: start;
  }

  .station-board {
    grid-template-columns: 1fr;
  }

  .filter-card {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .search-control {
    grid-column: 1 / -1;
  }

  .filter-reset {
    grid-column: 1 / -1;
  }
}


@media (max-width: 560px) {
  .detail-panel.empty-panel {
    display: none;
  }

  .detail-panel:not(.empty-panel) {
    position: fixed;
    inset: 0;
    z-index: 1150;
    width: 100%;
    height: 100dvh;
    max-width: none;
    max-height: none;
    margin: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
    border: 0;
    border-radius: 0;
    background: var(--bg-secondary);
    box-shadow: none;
  }

  .detail-panel:not(.empty-panel) .detail-head {
    position: sticky;
    top: 0;
    z-index: 6;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: start;
    padding-top: max(0.62rem, env(safe-area-inset-top));
    padding-left: max(0.6rem, env(safe-area-inset-left));
    padding-right: max(0.6rem, env(safe-area-inset-right));
    background: var(--bg-secondary);
  }

  .mobile-detail-back {
    display: inline-flex;
    width: 2.15rem;
    height: 2.15rem;
    min-width: 2.15rem;
    align-items: center;
    justify-content: center;
    padding: 0;
    border: 1px solid var(--border-light);
    border-radius: 0.52rem;
    background: var(--bg-primary);
    color: var(--text-primary);
    cursor: pointer;
  }

  .desktop-detail-close {
    display: none;
  }

  .detail-panel:not(.empty-panel) .detail-heading {
    align-items: flex-start;
  }

  .detail-panel:not(.empty-panel) .detail-heading p {
    display: block;
    max-width: none;
  }


  .detail-panel:not(.empty-panel) .tabs {
    display: inline-flex;
    width: max-content;
    max-width: calc(100% - 0.9rem);
    justify-content: flex-start;
    gap: 0.08rem;
    margin: 0.38rem 0.45rem 0;
    padding: 0.14rem;
    overflow-x: auto;
    border: 1px solid var(--border-light);
    border-radius: 0.55rem;
    background: var(--bg-primary);
    scrollbar-width: none;
  }

  .detail-panel:not(.empty-panel) .tabs::-webkit-scrollbar {
    display: none;
  }

  .detail-panel:not(.empty-panel) .tabs button {
    width: auto !important;
    min-width: 0 !important;
    min-height: 1.95rem;
    flex: 0 0 auto;
    gap: 0.14rem;
    padding: 0.3rem 0.38rem;
    border: 0;
    border-radius: 0.4rem;
    font-size: 0.62rem;
    white-space: nowrap;
  }

  .detail-panel:not(.empty-panel) .tabs button.active {
    border-bottom-color: transparent;
    background: rgba(220, 38, 38, 0.08);
    color: #dc2626;
  }


  .detail-panel:not(.empty-panel) .records-tab,
  .detail-panel:not(.empty-panel) .overview-tab {
    padding-bottom: max(0.7rem, env(safe-area-inset-bottom));
  }

  .station-modal-backdrop {
    inset: 0;
    z-index: 1200;
    display: block;
    padding: 0;
    background: var(--bg-secondary);
    backdrop-filter: none;
  }

  .station-modal {
    width: 100%;
    height: 100dvh;
    max-width: none;
    max-height: none;
    border: 0;
    border-radius: 0;
    box-shadow: none;
  }

  .station-modal-head {
    padding-top: max(0.72rem, env(safe-area-inset-top));
    padding-left: max(0.68rem, env(safe-area-inset-left));
    padding-right: max(0.68rem, env(safe-area-inset-right));
  }

  .station-modal-fields {
    grid-template-columns: 1fr;
    padding-left: max(0.62rem, env(safe-area-inset-left));
    padding-right: max(0.62rem, env(safe-area-inset-right));
  }

  .station-modal-fields .wide,
  .station-modal-fields .form-note {
    grid-column: 1;
  }

  .station-modal-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
  }

  .modal-cancel,
  .modal-save {
    width: 100%;
    min-width: 0;
  }
}

@media (max-width: 520px) {
  .content {
    padding: 0.56rem;
  }

  .intro-card,
  .board-card,
  .detail-panel {
    border-radius: 0.68rem;
  }

  .intro-card {
    grid-template-columns: auto minmax(0, 1fr);
    padding: 0.56rem;
  }

  .intro-icon {
    width: 2.3rem;
    height: 2.3rem;
  }

  .intro-copy h1 {
    font-size: var(--bfp-font-section);
  }

  .intro-copy p {
    display: none;
  }

  .live-chip {
    grid-column: 1 / -1;
    width: 100%;
  }

  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.34rem;
    margin-top: 0.42rem;
  }

  .summary-card {
    min-height: 3.35rem;
    padding: 0.4rem;
  }

  .summary-icon {
    width: 1.82rem;
    height: 1.82rem;
  }

  .summary-card strong {
    font-size: 1.08rem;
  }

  .summary-card small {
    white-space: normal;
  }

  .filter-card {
    gap: 0.3rem;
    margin-top: 0.42rem;
    padding: 0.4rem;
  }

  .workspace {
    gap: 0.42rem;
    margin-top: 0.42rem;
  }

  .section-head,
  .detail-head {
    padding: 0.5rem;
  }

  .section-title p,
  .detail-heading p {
    display: none;
  }

  .station-board {
    gap: 0.34rem;
    padding: 0.42rem;
  }

  .station-card {
    padding: 0.48rem;
  }

  .station-metrics {
    gap: 0.22rem;
  }

  .station-metrics span {
    padding: 0.27rem;
  }

  .station-footer {
    align-items: flex-start;
  }

  .readiness-banner {
    align-items: flex-start;
    padding: 0.48rem;
  }

  .readiness-banner p {
    max-width: 44%;
  }

  .overview-tab,
  .records-tab {
    padding: 0.46rem;
  }

  .detail-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.3rem;
  }

  .detail-grid article {
    padding: 0.4rem;
  }

  .info-card dl {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .station-form,
  .resource-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.34rem;
  }

  .station-form {
    padding: 0.5rem;
  }

  .station-form .wide,
  .resource-form .wide,
  .form-section-title {
    grid-column: 1 / -1;
  }

  .record-row {
    padding: 0.42rem;
  }

  .record-pill {
    max-width: 6.5rem;
    text-align: center;
  }
}

@media (max-width: 390px) {
  .content {
    padding: 0.46rem;
  }

  .filter-card {
    grid-template-columns: 1fr;
  }

  .search-control,
  .filter-reset {
    grid-column: 1;
  }

  .summary-card {
    gap: 0.28rem;
    padding: 0.34rem;
  }

  .summary-icon {
    width: 1.7rem;
    height: 1.7rem;
  }

  .station-metrics span {
    font-size: 0.53rem;
  }

  .readiness-banner {
    display: grid;
  }

  .readiness-banner p {
    max-width: none;
    text-align: left;
  }

  .tabs button svg {
    display: none;
  }

  .detail-panel:not(.empty-panel) .tabs button {
    padding-inline: 0.34rem;
    font-size: 0.6rem;
  }

  .station-form,
  .resource-form {
    grid-template-columns: 1fr;
  }

  .station-form .wide,
  .resource-form .wide,
  .form-section-title {
    grid-column: 1;
  }

  .record-row {
    grid-template-columns: auto minmax(0, 1fr);
  }

  .record-pill {
    grid-column: 2;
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
