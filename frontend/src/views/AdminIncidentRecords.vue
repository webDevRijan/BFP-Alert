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
        :title="t('records.pageTitle')"
        :theme="theme"
        :toggle-sidebar="toggleSidebar"
        :toggle-theme="toggleTheme"
      >
        <template #actions>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="!records.length || exporting"
            :title="t('records.exportExcel')"
            @click="exportExcel"
          >
            <FileSpreadsheet :size="16" />
            <span>{{ t("records.excel") }}</span>
          </button>
          <button
            class="action-btn header-action primary-action"
            type="button"
            :disabled="!records.length || exporting"
            :title="t('records.exportPdf')"
            @click="exportPdf('download')"
          >
            <LoaderCircle v-if="exporting" class="spinning" :size="16" />
            <FileText v-else :size="16" />
            <span>{{ t("records.pdf") }}</span>
          </button>
          <button
            class="action-btn header-action"
            type="button"
            :disabled="!records.length || exporting || loading"
            :title="t('records.printReport')"
            :aria-label="t('records.printReport')"
            @click="exportPdf('print')"
          >
            <Printer :size="16" />
            <span>{{ t("records.print") }}</span>
          </button>
        </template>
      </PageHeaderBar>

      <main class="content">
        <section class="scope-card">
          <span class="scope-icon">
            <ShieldCheck :size="21" />
          </span>

          <div class="scope-copy">
            <span class="eyebrow">{{ t("records.eyebrow") }}</span>
            <h1>{{ response?.scope?.label || t("records.authorizedScope") }}</h1>
            <p>{{ t("records.scopeHelp") }}</p>
          </div>

          <div class="scope-meta">
            <span>{{ t("records.lastUpdated") }}</span>
            <strong>{{ formatDateTime(response?.generated_at) }}</strong>
            <button
              class="icon-button"
              type="button"
              :disabled="loading"
              :title="t('records.refresh')"
              :aria-label="t('records.refresh')"
              @click="load"
            >
              <RefreshCw :size="15" :class="{ spinning: loading }" />
            </button>
          </div>
        </section>

        <section class="stats-grid" :aria-label="t('records.summaryAria')">
          <article class="stat-card">
            <span class="stat-icon tone-blue"><Database :size="17" /></span>
            <div>
              <span>{{ t("records.totalMatching") }}</span>
              <strong>{{ number(meta.total) }}</strong>
              <small>{{ t("records.currentFilters") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-orange"><Siren :size="17" /></span>
            <div>
              <span>{{ t("records.activeOnPage") }}</span>
              <strong>{{ pageStats.active }}</strong>
              <small>{{ t("records.currentPage") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-green"><ShieldCheck :size="17" /></span>
            <div>
              <span>{{ t("records.resolvedOnPage") }}</span>
              <strong>{{ pageStats.resolved }}</strong>
              <small>{{ t("records.currentPage") }}</small>
            </div>
          </article>

          <article class="stat-card">
            <span class="stat-icon tone-red"><AlertTriangle :size="17" /></span>
            <div>
              <span>{{ t("records.highRiskOnPage") }}</span>
              <strong>{{ pageStats.highRisk }}</strong>
              <small>{{ t("records.highRiskHelp") }}</small>
            </div>
          </article>
        </section>

        <form class="filter-card" @submit.prevent="applyFilters">
          <div class="filter-primary">
            <label class="search-control">
              <Search :size="15" />
              <input
                v-model.trim="filters.search"
                type="search"
                :placeholder="t('records.searchPlaceholder')"
                :aria-label="t('records.searchAria')"
              />
              <button
                v-if="filters.search"
                class="clear-search"
                type="button"
                :aria-label="t('common.clear')"
                @click="filters.search = ''"
              >
                <X :size="13" />
              </button>
            </label>

            <label class="select-control">
              <ListChecks :size="15" />
              <select v-model="filters.status" :aria-label="t('records.status')">
                <option value="">{{ t("records.allStatuses") }}</option>
                <option v-for="item in options.statuses" :key="item" :value="item">
                  {{ label(item) }}
                </option>
              </select>
            </label>

            <label class="select-control">
              <AlertTriangle :size="15" />
              <select v-model="filters.severity" :aria-label="t('records.severity')">
                <option value="">{{ t("records.allSeverities") }}</option>
                <option v-for="item in options.severities" :key="item" :value="item">
                  {{ label(item) }}
                </option>
              </select>
            </label>

            <button
              class="ghost filter-toggle"
              type="button"
              :aria-expanded="advancedOpen"
              @click="advancedOpen = !advancedOpen"
            >
              <Filter :size="15" />
              <span>{{ t("records.moreFilters") }}</span>
              <b v-if="activeFilterCount">{{ activeFilterCount }}</b>
              <ChevronDown :size="14" :class="{ rotated: advancedOpen }" />
            </button>

            <button class="primary apply-button" type="submit" :disabled="loading">
              <Search :size="15" />
              {{ t("records.apply") }}
            </button>
          </div>

          <div v-show="advancedOpen" class="filter-advanced">
            <label>
              <span>{{ t("records.from") }}</span>
              <input v-model="filters.from" type="date" required />
            </label>

            <label>
              <span>{{ t("records.to") }}</span>
              <input v-model="filters.to" type="date" required />
            </label>

            <label>
              <span>{{ t("records.station") }}</span>
              <select v-model="filters.station_id">
                <option value="">{{ t("records.allStations") }}</option>
                <option v-for="station in options.stations" :key="station.id" :value="station.id">
                  {{ station.name }}
                </option>
              </select>
            </label>

            <label>
              <span>{{ t("records.municipality") }}</span>
              <select v-model="filters.municipality">
                <option value="">{{ t("records.allMunicipalities") }}</option>
                <option v-for="item in options.municipalities" :key="item" :value="item">
                  {{ item }}
                </option>
              </select>
            </label>

            <label>
              <span>{{ t("records.perPage") }}</span>
              <select v-model.number="filters.per_page">
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
              </select>
            </label>

            <div class="advanced-actions">
              <span v-if="hasUnappliedChanges" class="pending-filter-note">
                {{ t("records.unappliedChanges") }}
              </span>
              <button class="ghost" type="button" @click="resetFilters">
                <RotateCcw :size="14" />
                {{ t("records.reset") }}
              </button>
            </div>
          </div>
        </form>

        <section class="register-card" :class="{ 'is-refreshing': loading && response }">
          <header class="register-head">
            <div class="register-title">
              <span class="section-icon tone-purple"><ClipboardList :size="17" /></span>
              <div>
                <span class="eyebrow">{{ t("records.registerEyebrow") }}</span>
                <h2>{{ t("records.registerTitle") }}</h2>
                <p>{{ t("records.registerHelp") }}</p>
              </div>
            </div>

            <div class="register-meta">
              <span v-if="loading && response" class="refreshing-chip">
                <LoaderCircle class="spinning" :size="13" />{{ t("records.refreshing") }}
              </span>
              <span class="count-chip">
                {{ t("records.resultCount", { count: number(meta.total) }) }}
              </span>
            </div>
          </header>

          <div v-if="loading && !response" class="loading-register">
            <article v-for="n in 7" :key="`record-loading-${n}`" class="loading-record">
              <span class="skeleton icon-skeleton"></span>
              <div>
                <span class="skeleton line wide-line"></span>
                <span class="skeleton line short-line"></span>
              </div>
              <span class="skeleton line medium-line"></span>
              <span class="skeleton pill-skeleton"></span>
            </article>
          </div>

          <div v-else-if="records.length" class="record-list">
            <article
              v-for="record in records"
              :key="record.id"
              class="record-row"
              tabindex="0"
              role="button"
              :aria-label="t('records.openRecord', { number: record.incident_number || record.id })"
              @click="openRecord(record)"
              @keydown.enter.prevent="openRecord(record)"
              @keydown.space.prevent="openRecord(record)"
            >
              <div class="record-identity">
                <span class="record-symbol" :class="`severity-${record.severity}`">
                  <Siren :size="17" />
                </span>
                <div>
                  <div class="record-number-line">
                    <strong>{{ record.incident_number || `#${record.id}` }}</strong>
                    <span class="pill" :class="record.status">{{ label(record.status) }}</span>
                  </div>
                  <h3>{{ record.title || label(record.incident_type) }}</h3>
                  <span class="severity-line" :class="`severity-text-${record.severity}`">
                    {{ label(record.severity) }} · {{ label(record.incident_type) }}
                  </span>
                </div>
              </div>

              <div class="record-field location-field">
                <span><MapPin :size="13" />{{ t("records.location") }}</span>
                <strong>{{ record.barangay || t("common.notRecorded") }}</strong>
                <small>{{ record.municipality || t("records.municipalityNotRecorded") }}</small>
              </div>

              <div class="record-field station-field">
                <span><Building2 :size="13" />{{ t("records.response") }}</span>
                <strong>{{ record.primary_station || t("records.unassigned") }}</strong>
                <small>{{ t("records.stationCount", { count: record.stations?.length || 0 }) }}</small>
              </div>

              <div class="resource-strip">
                <span><Users :size="13" /><b>{{ record.personnel_count || 0 }}</b>{{ t("records.personnelShort") }}</span>
                <span><Truck :size="13" /><b>{{ record.truck_count || 0 }}</b>{{ t("records.trucksShort") }}</span>
                <span><FileWarning :size="13" /><b>{{ record.report_count || 0 }}</b>{{ t("records.reportsShort") }}</span>
              </div>

              <div class="record-date">
                <span><Clock3 :size="13" />{{ t("records.verified") }}</span>
                <strong>{{ formatCompactDate(record.verified_at) }}</strong>
                <small>{{ formatTime(record.verified_at) }}</small>
              </div>

              <span class="row-chevron"><ChevronRight :size="17" /></span>
            </article>
          </div>

          <div v-else class="empty-state">
            <span class="empty-icon tone-red"><ArchiveX :size="28" /></span>
            <h3>{{ t("records.emptyTitle") }}</h3>
            <p>{{ t("records.emptyHelp") }}</p>
            <button class="ghost" type="button" @click="resetFilters">
              <RotateCcw :size="14" />{{ t("records.resetFilters") }}
            </button>
          </div>

          <footer class="pagination" v-if="meta.total">
            <span>
              {{ t("records.showing", { from: meta.from || 0, to: meta.to || 0, total: number(meta.total) }) }}
            </span>
            <div v-if="meta.last_page > 1">
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page <= 1 || loading"
                @click="changePage(meta.current_page - 1)"
              >
                <ChevronLeft :size="15" /><span>{{ t("records.previous") }}</span>
              </button>
              <strong>{{ t("records.pageOf", { page: meta.current_page, pages: meta.last_page }) }}</strong>
              <button
                class="page-button"
                type="button"
                :disabled="meta.current_page >= meta.last_page || loading"
                @click="changePage(meta.current_page + 1)"
              >
                <span>{{ t("records.next") }}</span><ChevronRight :size="15" />
              </button>
            </div>
          </footer>
        </section>
      </main>

      <Teleport to="body">
        <div v-if="selectedOpen" class="dossier-overlay" @mousedown.self="closeRecord">
          <aside class="dossier" role="dialog" aria-modal="true" aria-labelledby="dossier-title">
            <header class="dossier-head">
              <button
                class="dossier-back mobile-only"
                type="button"
                :aria-label="t('records.backToRecords')"
                @click="closeRecord"
              >
                <ChevronLeft :size="19" />
              </button>

              <div class="dossier-heading">
                <span>{{ t("records.dossierEyebrow") }}</span>
                <h2 id="dossier-title">
                  {{ selected?.incident?.incident_number || selectedSummary?.incident_number || t("records.loadingRecord") }}
                </h2>
                <p>{{ selected?.incident?.title || selectedSummary?.title || t("records.officialRecord") }}</p>
                <div class="dossier-top-tags" v-if="selected?.incident || selectedSummary">
                  <span class="top-tag">
                    <Siren :size="13" />
                    {{ label(selected?.incident?.status || selectedSummary?.status) }}
                  </span>
                  <span class="top-tag">
                    <AlertTriangle :size="13" />
                    {{ label(selected?.incident?.severity || selectedSummary?.severity) }}
                  </span>
                  <span class="top-tag top-tag-station">
                    <Building2 :size="13" />
                    {{ selected?.incident?.primary_station || selectedSummary?.primary_station || t("records.unassigned") }}
                  </span>
                </div>
              </div>

              <div class="dossier-actions">
                <button
                  class="dossier-action"
                  type="button"
                  :disabled="detailLoading"
                  :title="t('records.refreshRecord')"
                  :aria-label="t('records.refreshRecord')"
                  @click="refreshRecord"
                >
                  <RefreshCw :size="16" :class="{ spinning: detailLoading }" />
                </button>
                <button
                  class="dossier-action desktop-only"
                  type="button"
                  :aria-label="t('common.close')"
                  @click="closeRecord"
                >
                  <X :size="18" />
                </button>
              </div>
            </header>

            <div class="dossier-shell">
              <nav class="dossier-nav" :aria-label="t('records.dossierSections')">
                <button
                  v-for="section in dossierSections"
                  :key="section.id"
                  type="button"
                  :class="{ active: activeDossierSection === section.id }"
                  @click="scrollDossierSection(section.id)"
                >
                  <component :is="section.icon" :size="14" />
                  <span>{{ t(section.label) }}</span>
                </button>
              </nav>

              <div
                ref="dossierScroll"
                class="dossier-scroll"
                @scroll.passive="handleDossierScroll"
              >
                <div v-if="detailLoading && !selected" class="detail-loading">
                  <LoaderCircle class="spinning" :size="25" />
                  <span>{{ t("records.loadingComplete") }}</span>
                </div>

                <div v-else-if="selected" class="dossier-body">
                  <section class="dossier-summary">
                    <article>
                      <span class="summary-icon tone-red"><Siren :size="15" /></span>
                      <div class="summary-copy">
                        <span>{{ t("records.status") }}</span>
                        <strong><b class="pill" :class="selected.incident.status">{{ label(selected.incident.status) }}</b></strong>
                      </div>
                    </article>
                    <article>
                      <span class="summary-icon tone-orange"><AlertTriangle :size="15" /></span>
                      <div class="summary-copy">
                        <span>{{ t("records.severity") }}</span>
                        <strong :class="`severity-text-${selected.incident.severity}`">{{ label(selected.incident.severity) }}</strong>
                      </div>
                    </article>
                    <article>
                      <span class="summary-icon tone-blue"><Building2 :size="15" /></span>
                      <div class="summary-copy">
                        <span>{{ t("records.primaryStation") }}</span>
                        <strong>{{ selected.incident.primary_station || t("records.unassigned") }}</strong>
                      </div>
                    </article>
                    <article>
                      <span class="summary-icon tone-green"><Clock3 :size="15" /></span>
                      <div class="summary-copy">
                        <span>{{ t("records.verified") }}</span>
                        <strong>{{ formatDateTime(selected.incident.verified_at) }}</strong>
                      </div>
                    </article>
                  </section>

                  <RecordSection
                    id="dossier-incident"
                    :title="t('records.incidentInformation')"
                    :subtitle="t('records.incidentInformationHelp')"
                    :icon="Siren"
                  >
                    <div class="incident-information-layout">
                      <div class="incident-info-column">
                        <article class="info-group classification-group">
                          <header class="info-group-head">
                            <span class="info-group-icon"><Siren :size="17" /></span>
                            <div>
                              <strong>{{ t("records.classification") }}</strong>
                              <small>{{ t("records.classificationHelp") }}</small>
                            </div>
                          </header>
                          <div class="info-group-grid two-up">
                            <Fact :icon="Siren" :label="t('records.type')" :value="label(selected.incident.incident_type)" />
                            <Fact :icon="AlertTriangle" :label="t('records.priority')" :value="label(selected.incident.priority)" />
                          </div>
                        </article>

                        <article class="info-group location-group">
                          <header class="info-group-head">
                            <span class="info-group-icon"><MapPin :size="17" /></span>
                            <div>
                              <strong>{{ t("records.locationDetails") }}</strong>
                              <small>{{ t("records.locationDetailsHelp") }}</small>
                            </div>
                          </header>
                          <div class="info-group-grid location-grid">
                            <Fact :icon="MapPin" :label="t('records.barangay')" :value="selected.incident.barangay" />
                            <Fact :icon="Building2" :label="t('records.municipality')" :value="selected.incident.municipality" />
                            <Fact :icon="MapPin" :label="t('records.address')" :value="selected.incident.address" />
                            <Fact :icon="MapPin" :label="t('records.landmark')" :value="selected.incident.landmark" />
                            <Fact class="location-wide" :icon="MapPin" :label="t('records.coordinates')" :value="coordinates(selected.incident)" />
                          </div>
                        </article>

                        <article class="info-group command-group">
                          <header class="info-group-head">
                            <span class="info-group-icon"><ShieldCheck :size="17" /></span>
                            <div>
                              <strong>{{ t("records.commandAndVerification") }}</strong>
                              <small>{{ t("records.commandAndVerificationHelp") }}</small>
                            </div>
                          </header>
                          <div class="command-grid">
                            <div class="person-detail-card">
                              <span class="person-detail-avatar"><ShieldCheck :size="17" /></span>
                              <div>
                                <span>{{ t("records.verifier") }}</span>
                                <strong>{{ person(selected.incident.verifier) }}</strong>
                              </div>
                            </div>
                            <div class="person-detail-card">
                              <span class="person-detail-avatar"><Users :size="17" /></span>
                              <div>
                                <span>{{ t("records.commander") }}</span>
                                <strong>{{ person(selected.incident.commander) }}</strong>
                              </div>
                            </div>
                          </div>
                        </article>
                      </div>

                      <article class="response-progress-card">
                        <header class="info-group-head progress-head">
                          <span class="info-group-icon"><Clock3 :size="17" /></span>
                          <div>
                            <strong>{{ t("records.responseProgress") }}</strong>
                            <small>{{ t("records.operationalTimestampsHelp") }}</small>
                          </div>
                        </header>

                        <ol class="response-progress">
                          <li
                            v-for="(milestone, index) in incidentMilestones(selected.incident.timestamps)"
                            :key="milestone.key"
                            :class="{ complete: milestone.value }"
                          >
                            <div class="progress-marker">
                              <span>{{ index + 1 }}</span>
                            </div>
                            <div class="progress-content">
                              <span>{{ label(milestone.key) }}</span>
                              <strong>{{ formatDateTime(milestone.value) }}</strong>
                            </div>
                          </li>
                        </ol>
                      </article>
                    </div>

                    <div v-if="selected.incident.cancellation_reason" class="notice-box danger-box">
                      <AlertTriangle :size="15" />
                      <div>
                        <strong>{{ t("records.cancellationReason") }}</strong>
                        <span>{{ selected.incident.cancellation_reason }}</span>
                      </div>
                    </div>
                  </RecordSection>

                  <RecordSection
                    id="dossier-reports"
                    :title="t('records.reportsAndReporters')"
                    :subtitle="t('records.linkedReports', { count: selected.reports.length })"
                    :icon="FileWarning"
                  >
                    <div v-if="selected.reports.length" class="nested-list">
                      <article v-for="report in selected.reports" :key="report.id" class="nested-card">
                        <header class="nested-head">
                          <div>
                            <span>
                              {{ report.reference_number }}
                              <b v-if="report.is_primary" class="mini-tag">{{ t("records.primary") }}</b>
                            </span>
                            <strong>{{ report.title || label(report.incident_type) }}</strong>
                          </div>
                          <b class="pill" :class="report.verification_status">{{ label(report.verification_status) }}</b>
                        </header>

                        <div class="report-overview-grid">
                          <article class="reporter-profile-card">
                            <div class="reporter-profile-head">
                              <span class="reporter-avatar">{{ initials(report.reporter.name) }}</span>
                              <div>
                                <span>{{ t("records.reporter") }}</span>
                                <strong>{{ report.reporter.name || t("common.notRecorded") }}</strong>
                                <small>{{ label(report.source) }}</small>
                              </div>
                            </div>

                            <div class="reporter-contact-list">
                              <div>
                                <span class="contact-icon"><Phone :size="14" /></span>
                                <div><small>{{ t("records.phone") }}</small><strong>{{ report.reporter.phone || "—" }}</strong></div>
                              </div>
                              <div>
                                <span class="contact-icon"><Mail :size="14" /></span>
                                <div><small>{{ t("records.email") }}</small><strong>{{ report.reporter.email || "—" }}</strong></div>
                              </div>
                            </div>
                          </article>

                          <article class="submission-overview-card">
                            <header>
                              <span class="submission-icon"><Clock3 :size="16" /></span>
                              <div>
                                <span>{{ t("records.submissionDetails") }}</span>
                                <strong>{{ formatDateTime(report.submitted_at) }}</strong>
                              </div>
                            </header>

                            <div class="submission-details">
                              <div>
                                <span>{{ t("records.source") }}</span>
                                <strong>{{ label(report.source) }}</strong>
                              </div>
                              <div :class="{ risk: report.people_at_risk }">
                                <span>{{ t("records.peopleAtRisk") }}</span>
                                <strong>{{ report.people_at_risk ? t("common.yes") : t("common.no") }}</strong>
                              </div>
                            </div>
                          </article>
                        </div>

                        <div v-if="report.people_at_risk && report.people_at_risk_details" class="risk-banner">
                          <span><AlertTriangle :size="17" /></span>
                          <div>
                            <strong>{{ t("records.peopleAtRisk") }}</strong>
                            <p>{{ report.people_at_risk_details }}</p>
                          </div>
                        </div>

                        <div v-if="report.description" class="report-narrative">
                          <span class="narrative-icon"><FileText :size="16" /></span>
                          <div>
                            <span>{{ t("records.reportNarrative") }}</span>
                            <p>{{ report.description }}</p>
                          </div>
                        </div>

                        <div class="workflow-heading">
                          <span><ShieldCheck :size="15" /></span>
                          <div>
                            <strong>{{ t("records.reviewHistory") }}</strong>
                            <small>{{ t("records.reviewHistoryHelp") }}</small>
                          </div>
                        </div>

                        <div class="decision-grid">
                          <div class="decision-card">
                            <span class="decision-icon tone-blue"><ShieldCheck :size="15" /></span>
                            <div>
                              <span>{{ t("records.reviewClaimedBy") }}</span>
                              <strong>{{ person(report.reviewer) }}</strong>
                              <small>{{ formatDateTime(report.reviewed_at) }}</small>
                            </div>
                          </div>
                          <div class="decision-card decision-card-success">
                            <span class="decision-icon tone-green"><ClipboardList :size="15" /></span>
                            <div>
                              <span>{{ t("records.decisionBy") }}</span>
                              <strong>{{ person(report.decision.actor) }}</strong>
                              <small>{{ label(report.decision.action || report.verification_status) }} · {{ formatDateTime(report.decision.at) }}</small>
                            </div>
                          </div>
                        </div>

                        <details v-if="report.timeline?.length" class="report-timeline">
                          <summary>
                            <span class="timeline-summary-icon"><History :size="14" /></span>
                            <span>{{ t("records.reportTimeline", { count: report.timeline.length }) }}</span>
                            <ChevronDown :size="14" />
                          </summary>
                          <ol>
                            <li v-for="(event, index) in report.timeline" :key="`${report.id}-${index}-${event.occurred_at}`">
                              <span class="mini-step">{{ index + 1 }}</span>
                              <time>{{ formatDateTime(event.occurred_at) }}</time>
                              <div class="timeline-card report-timeline-card">
                                <strong>{{ event.title }}</strong>
                                <span>{{ event.description }}</span>
                                <small><Users :size="11" />{{ person(event.actor) }}</small>
                              </div>
                            </li>
                          </ol>
                        </details>
                      </article>
                    </div>
                    <p v-else class="empty-inline">{{ t("records.noReports") }}</p>
                  </RecordSection>

                  <RecordSection
                    id="dossier-dispatch"
                    :title="t('records.dispatch')"
                    :subtitle="t('records.stationAssignments', { count: selected.dispatch.station_assignments.length })"
                    :icon="RadioTower"
                  >
                    <div class="dispatch-coordination-grid">
                      <article class="dispatch-claim-card">
                        <header>
                          <span class="dispatch-hero-icon"><RadioTower :size="18" /></span>
                          <div>
                            <span>{{ t("records.currentClaimOwner") }}</span>
                            <strong>{{ person(selected.dispatch.current_claim_owner) }}</strong>
                          </div>
                        </header>
                        <div class="dispatch-claim-time">
                          <Clock3 :size="14" />
                          <span>{{ formatDateTime(selected.dispatch.claimed_at) }}</span>
                        </div>
                      </article>

                      <article class="claim-history-card">
                        <header>
                          <History :size="16" />
                          <strong>{{ t("records.claimHistory") }}</strong>
                        </header>
                        <div v-if="selected.dispatch.claim_history.length" class="claim-events">
                          <div v-for="(claim, index) in selected.dispatch.claim_history" :key="`${claim.occurred_at}-${index}`">
                            <span class="claim-dot"></span>
                            <div>
                              <strong>{{ person(claim.actor) }}</strong>
                              <small>{{ label(claim.action) }} · {{ formatDateTime(claim.occurred_at) }}</small>
                            </div>
                          </div>
                        </div>
                        <div v-else class="inline-empty-state">
                          <History :size="17" />
                          <span>{{ t("records.noClaimHistory") }}</span>
                        </div>
                      </article>
                    </div>

                    <div class="section-subheading">
                      <span><Building2 :size="15" /></span>
                      <div>
                        <strong>{{ t("records.stationResponse") }}</strong>
                        <small>{{ t("records.stationResponseHelp") }}</small>
                      </div>
                    </div>

                    <div v-if="selected.dispatch.station_assignments.length" class="nested-list station-assignment-list">
                      <article v-for="assignment in selected.dispatch.station_assignments" :key="assignment.id" class="station-assignment-card">
                        <header class="station-assignment-head">
                          <span class="station-assignment-icon"><Building2 :size="17" /></span>
                          <div>
                            <span>{{ label(assignment.assignment_type) }} {{ t("records.stationLower") }}</span>
                            <strong>{{ assignment.station?.name || t("common.notRecorded") }}</strong>
                          </div>
                          <b class="pill" :class="assignment.status">{{ label(assignment.status) }}</b>
                        </header>

                        <div class="assignment-flow-grid">
                          <Fact :icon="ShieldCheck" :label="t('records.selectedBy')" :value="person(assignment.selected_by)" />
                          <Fact :icon="Clock3" :label="t('records.selectedAt')" :value="formatDateTime(assignment.selected_at)" />
                          <Fact :icon="Users" :label="t('records.acceptedBy')" :value="person(assignment.accepted_by)" />
                          <Fact :icon="Clock3" :label="t('records.acceptedAt')" :value="formatDateTime(assignment.accepted_at)" />
                          <Fact :icon="Users" :label="t('records.commander')" :value="person(assignment.commander)" />
                          <Fact :icon="AlertTriangle" :label="t('records.declineReason')" :value="assignment.decline_reason" />
                        </div>

                        <div class="resource-columns">
                          <div class="resource-card">
                            <h4><span><Truck :size="15" /></span>{{ t("records.fireTrucks") }}</h4>
                            <div v-if="assignment.trucks.length" class="resource-items">
                              <p v-for="truck in assignment.trucks" :key="truck.id">
                                <span class="resource-item-icon"><Truck :size="13" /></span>
                                <span><strong>{{ truck.unit_code }}</strong><small>{{ truck.name }} · {{ label(truck.type) }}</small></span>
                              </p>
                            </div>
                            <div v-else class="resource-empty">
                              <Truck :size="20" />
                              <span>{{ t("records.noTrucks") }}</span>
                            </div>
                          </div>
                          <div class="resource-card">
                            <h4><span><Users :size="15" /></span>{{ t("records.selectedPersonnel") }}</h4>
                            <div v-if="assignment.personnel.length" class="resource-items">
                              <p v-for="member in assignment.personnel" :key="member.id">
                                <span class="resource-item-avatar">{{ initials(member.name) }}</span>
                                <span><strong>{{ member.rank ? `${member.rank} ` : "" }}{{ member.name }}</strong><small>{{ member.position || member.role_label }}</small></span>
                              </p>
                            </div>
                            <div v-else class="resource-empty">
                              <Users :size="20" />
                              <span>{{ t("records.noPersonnel") }}</span>
                            </div>
                          </div>
                        </div>
                      </article>
                    </div>
                    <div v-else class="section-empty-state">
                      <span class="empty-state-icon"><Building2 :size="24" /></span>
                      <div>
                        <strong>{{ t("records.noStationAssignmentsTitle") }}</strong>
                        <span>{{ t("records.noStationAssignments") }}</span>
                      </div>
                    </div>
                  </RecordSection>

                  <RecordSection
                    id="dossier-personnel"
                    :title="t('records.personnelAssignments')"
                    :subtitle="t('records.responderAssignments', { count: selected.personnel_assignments.length })"
                    :icon="Users"
                  >
                    <div v-if="selected.personnel_assignments.length" class="assignment-list">
                      <article v-for="assignment in selected.personnel_assignments" :key="assignment.id" class="assignment-card">
                        <div class="assignment-person">
                          <span class="avatar">{{ initials(assignment.personnel?.name) }}</span>
                          <div>
                            <strong>{{ person(assignment.personnel) }}</strong>
                            <small>{{ assignment.role_on_incident || t("records.responseTeam") }} · {{ assignment.station?.name || t("common.notRecorded") }}</small>
                          </div>
                        </div>
                        <div><span class="pill" :class="assignment.status">{{ label(assignment.status) }}</span><small>{{ t("records.assignedBy") }} {{ person(assignment.assigned_by) }}</small></div>
                        <div><small>{{ t("records.assigned") }} {{ formatDateTime(assignment.assigned_at) }}</small><small>{{ t("records.arrived") }} {{ formatDateTime(assignment.arrived_at) }}</small></div>
                      </article>
                    </div>
                    <div v-else class="section-empty-state personnel-empty-state">
                      <span class="empty-state-icon"><Users :size="24" /></span>
                      <div>
                        <strong>{{ t("records.noPersonnelAssignmentsTitle") }}</strong>
                        <span>{{ t("records.noPersonnelAssignments") }}</span>
                      </div>
                    </div>
                  </RecordSection>

                  <RecordSection
                    id="dossier-timeline"
                    :title="t('records.incidentTimeline')"
                    :subtitle="t('records.timelineHelp')"
                    :icon="History"
                  >
                    <ol v-if="selected.incident_timeline.length" class="timeline operational-timeline">
                      <li v-for="(event, index) in selected.incident_timeline" :key="`${event.occurred_at}-${index}`">
                        <div class="timeline-time-block">
                          <span class="event-step">{{ index + 1 }}</span>
                          <time>{{ formatDateTime(event.occurred_at) }}</time>
                        </div>
                        <span class="timeline-node"><History :size="13" /></span>
                        <div class="timeline-card incident-timeline-card">
                          <header>
                            <strong>{{ event.title }}</strong>
                            <b v-if="event.status" class="pill" :class="event.status">{{ label(event.status) }}</b>
                          </header>
                          <p>{{ event.description }}</p>
                          <footer><Users :size="12" /><span>{{ person(event.actor) }}</span></footer>
                        </div>
                      </li>
                    </ol>
                    <div v-else class="section-empty-state timeline-empty-state">
                      <span class="empty-state-icon"><History :size="24" /></span>
                      <div>
                        <strong>{{ t("records.noTimelineTitle") }}</strong>
                        <span>{{ t("records.noTimeline") }}</span>
                      </div>
                    </div>
                  </RecordSection>
                </div>
              </div>
            </div>
          </aside>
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
  defineComponent,
  h,
  onBeforeUnmount,
  onMounted,
  reactive,
  ref,
  watch,
} from "vue";
import {
  AlertTriangle,
  ArchiveX,
  Building2,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ClipboardList,
  Clock3,
  Database,
  FileSpreadsheet,
  FileText,
  Printer,
  FileWarning,
  Filter,
  History,
  ListChecks,
  LoaderCircle,
  Mail,
  MapPin,
  Phone,
  RadioTower,
  RefreshCw,
  RotateCcw,
  Search,
  ShieldCheck,
  Siren,
  Truck,
  Users,
  X,
} from "lucide-vue-next";
import AdminLayout from "../layouts/AdminLayout.vue";
import NotificationModal from "../components/NotificationModal.vue";
import PageHeaderBar from "../components/PageHeaderBar.vue";
import { useI18n } from "../composables/useI18n";
import { useTheme } from "../composables/useTheme";
import {
  fetchIncidentRecord,
  fetchIncidentRecords,
  fetchIncidentRecordsExport,
} from "../services/incidentRecords";
import { openPrintReport } from "../services/printReport";
import "../styles/bfpTypography.css";

const messages = {
  en: {
    "records.pageTitle": "Incident Records",
    "records.eyebrow": "Read-only operational archive",
    "records.authorizedScope": "Authorized BFP records",
    "records.scopeHelp": "Incident records are restricted by your BFP role, province, and assigned station.",
    "records.lastUpdated": "Last updated",
    "records.refresh": "Refresh records",
    "records.summaryAria": "Incident record summary",
    "records.totalMatching": "Matching records",
    "records.currentFilters": "Across the applied filters",
    "records.activeOnPage": "Active incidents",
    "records.resolvedOnPage": "Resolved",
    "records.currentPage": "On the current page",
    "records.highRiskOnPage": "High risk",
    "records.highRiskHelp": "High or critical on this page",
    "records.searchPlaceholder": "Incident no., reporter, station, barangay...",
    "records.searchAria": "Search incident records",
    "records.status": "Status",
    "records.severity": "Severity",
    "records.allStatuses": "All statuses",
    "records.allSeverities": "All severities",
    "records.moreFilters": "More filters",
    "records.apply": "Apply",
    "records.from": "From",
    "records.to": "To",
    "records.station": "Station",
    "records.municipality": "Municipality / City",
    "records.allStations": "All authorized stations",
    "records.allMunicipalities": "All municipalities / cities",
    "records.perPage": "Records per page",
    "records.unappliedChanges": "Filters changed — apply to update the register.",
    "records.reset": "Reset",
    "records.registerEyebrow": "Official incident register",
    "records.registerTitle": "Operational incident archive",
    "records.registerHelp": "Open a record to inspect reporting, verification, dispatch, response resources, and status history.",
    "records.refreshing": "Refreshing",
    "records.resultCount": "{count} matching",
    "records.openRecord": "Open incident record {number}",
    "records.location": "Location",
    "records.municipalityNotRecorded": "Municipality not recorded",
    "records.response": "Response",
    "records.unassigned": "Unassigned",
    "records.stationCount": "{count} station(s)",
    "records.personnelShort": "personnel",
    "records.trucksShort": "trucks",
    "records.reportsShort": "reports",
    "records.verified": "Verified",
    "records.emptyTitle": "No incident records found",
    "records.emptyHelp": "Try widening the date range or clearing one or more filters.",
    "records.resetFilters": "Reset filters",
    "records.showing": "Showing {from}–{to} of {total}",
    "records.previous": "Previous",
    "records.next": "Next",
    "records.pageOf": "Page {page} of {pages}",
    "records.excel": "Excel",
    "records.pdf": "PDF",
    "records.print": "Print",
    "records.printReport": "Print filtered incident records",
    "records.preparingPrint": "Preparing print report…",
    "records.printFailed": "Unable to print report",
    "records.exportExcel": "Export incident records to Excel",
    "records.exportPdf": "Export incident records to PDF",
    "records.dossierEyebrow": "Official incident dossier",
    "records.loadingRecord": "Loading record...",
    "records.officialRecord": "Official incident record",
    "records.backToRecords": "Back to incident records",
    "records.refreshRecord": "Refresh this incident record",
    "records.dossierSections": "Incident dossier sections",
    "records.loadingComplete": "Loading complete incident record...",
    "records.primaryStation": "Primary station",
    "records.incidentInformation": "Incident information",
    "records.incidentInformationHelp": "Official classification, location, command, and response timestamps",
    "records.classification": "Classification",
    "records.classificationHelp": "Incident type and operational priority",
    "records.locationDetails": "Location details",
    "records.locationDetailsHelp": "Reported incident location and coordinates",
    "records.commandAndVerification": "Command & verification",
    "records.commandAndVerificationHelp": "Officials responsible for verification and response command",
    "records.responseProgress": "Response progress",
    "records.operationalTimestampsHelp": "Operational milestones recorded for this incident",
    "records.type": "Type",
    "records.priority": "Priority",
    "records.barangay": "Barangay",
    "records.address": "Address",
    "records.landmark": "Landmark",
    "records.verifier": "Verified by",
    "records.commander": "Response commander",
    "records.coordinates": "Coordinates",
    "records.cancellationReason": "Cancellation reason",
    "records.incidentSnapshot": "Incident snapshot",
    "records.incidentSnapshotHelp": "Primary classification, location, command, and verification details.",
    "records.operationalTimestamps": "Operational timestamps",
    "records.operationalTimestampsHelp": "Response milestones recorded for this incident.",
    "records.reviewHistory": "Review history",
    "records.reportSummary": "Reporter and submission summary",
    "records.dispatchOverview": "Dispatch coordination overview",
    "records.reportsAndReporters": "Reports and reporters",
    "records.linkedReports": "{count} report(s) linked to this incident",
    "records.primary": "Primary",
    "records.reporter": "Reporter",
    "records.source": "Source",
    "records.phone": "Phone",
    "records.email": "Email",
    "records.submitted": "Submitted",
    "records.submissionDetails": "Submission details",
    "records.reportNarrative": "Report narrative",
    "records.reviewHistory": "Review & decision",
    "records.reviewHistoryHelp": "Verification ownership and final decision record",
    "records.peopleAtRisk": "People at risk",
    "records.reviewClaimedBy": "Review claimed by",
    "records.decisionBy": "Decision by",
    "records.reportTimeline": "Report timeline ({count})",
    "records.noReports": "No linked reports were recorded.",
    "records.dispatch": "Provincial dispatch",
    "records.stationAssignments": "{count} station assignment(s)",
    "records.stationResponse": "Station response",
    "records.stationResponseHelp": "Assigned station, acceptance, commander, trucks, and selected personnel",
    "records.noStationAssignmentsTitle": "No station response assigned",
    "records.noStationAssignments": "No station assignment has been recorded for this incident.",
    "records.currentClaimOwner": "Current dispatch claim owner",
    "records.claimHistory": "Dispatch claim history",
    "records.noClaimHistory": "No dispatch claim was recorded.",
    "records.stationLower": "station",
    "records.selectedBy": "Station selected by",
    "records.selectedAt": "Selected",
    "records.acceptedBy": "Accepted by",
    "records.acceptedAt": "Accepted",
    "records.declineReason": "Decline reason",
    "records.fireTrucks": "Fire trucks",
    "records.selectedPersonnel": "Selected personnel",
    "records.noTrucks": "No truck recorded.",
    "records.noPersonnel": "No personnel recorded.",
    "records.personnelAssignments": "Personnel assignments",
    "records.responderAssignments": "{count} responder assignment(s)",
    "records.responseTeam": "Response Team",
    "records.assignedBy": "Assigned by",
    "records.assigned": "Assigned",
    "records.arrived": "Arrived",
    "records.noPersonnelAssignmentsTitle": "No responder assignments",
    "records.noPersonnelAssignments": "No personnel assignments recorded.",
    "records.incidentTimeline": "Incident timeline",
    "records.timelineHelp": "Chronological operational decision history",
    "records.noTimelineTitle": "No incident timeline yet",
    "records.noTimeline": "No incident status history was recorded.",
    "records.recordsUnavailable": "Records unavailable",
    "records.recordsUnavailableHelp": "Unable to load incident records.",
    "records.invalidDate": "Invalid date range",
    "records.invalidDateHelp": "The From date must be earlier than or equal to the To date.",
    "records.recordUnavailable": "Record unavailable",
    "records.recordUnavailableHelp": "Unable to load the complete incident record.",
    "records.exportLimitTitle": "Export limit applied",
    "records.exportLimitHelp": "The export contains the first {limit} of {total} matching records. Narrow the date range to export the remainder.",
    "records.excelSuccess": "Excel downloaded",
    "records.pdfSuccess": "PDF downloaded",
    "records.excelFailed": "Excel export failed",
    "records.pdfFailed": "PDF export failed",
    "records.exportedCount": "{count} complete incident record(s) were exported.",
    "records.navIncident": "Incident",
    "records.navReports": "Reports",
    "records.navDispatch": "Dispatch",
    "records.navPersonnel": "Personnel",
    "records.navTimeline": "Timeline",

    "value.verified": "Verified",
    "value.dispatching": "Dispatching",
    "value.assigned": "Assigned",
    "value.responding": "Responding",
    "value.on_scene": "On scene",
    "value.contained": "Contained",
    "value.resolved": "Resolved",
    "value.cancelled": "Cancelled",
    "value.low": "Low",
    "value.medium": "Medium",
    "value.high": "High",
    "value.critical": "Critical",
    "value.available": "Available",
    "value.accepted": "Accepted",
    "value.deployed": "Deployed",
    "value.declined": "Declined",
    "value.rejected": "Rejected",
    "value.claimed": "Claimed",
    "value.taken_over": "Taken over",
    "common.close": "Close",
    "common.clear": "Clear",
    "common.notRecorded": "Not recorded",
    "common.yes": "Yes",
    "common.no": "No",
  },
  fil: {
    "records.pageTitle": "Incident Records",
    "records.eyebrow": "Read-only operational archive",
    "records.authorizedScope": "Awtorisadong BFP records",
    "records.scopeHelp": "Ang incident records ay limitado ayon sa iyong BFP role, probinsya, at nakatalagang estasyon.",
    "records.lastUpdated": "Huling update",
    "records.refresh": "I-refresh ang records",
    "records.summaryAria": "Buod ng incident records",
    "records.totalMatching": "Tugmang records",
    "records.currentFilters": "Sa kasalukuyang filters",
    "records.activeOnPage": "Aktibong incidents",
    "records.resolvedOnPage": "Resolved",
    "records.currentPage": "Sa kasalukuyang page",
    "records.highRiskOnPage": "High risk",
    "records.highRiskHelp": "High o critical sa page na ito",
    "records.searchPlaceholder": "Incident no., reporter, station, barangay...",
    "records.searchAria": "Maghanap sa incident records",
    "records.status": "Status",
    "records.severity": "Severity",
    "records.allStatuses": "Lahat ng status",
    "records.allSeverities": "Lahat ng severity",
    "records.moreFilters": "Ibang filters",
    "records.apply": "I-apply",
    "records.from": "Mula",
    "records.to": "Hanggang",
    "records.station": "Estasyon",
    "records.municipality": "Munisipyo / Lungsod",
    "records.allStations": "Lahat ng awtorisadong estasyon",
    "records.allMunicipalities": "Lahat ng munisipyo / lungsod",
    "records.perPage": "Records bawat page",
    "records.unappliedChanges": "May binagong filters — i-apply para ma-update ang register.",
    "records.reset": "I-reset",
    "records.registerEyebrow": "Opisyal na incident register",
    "records.registerTitle": "Operational incident archive",
    "records.registerHelp": "Buksan ang record para suriin ang reporting, verification, dispatch, response resources, at status history.",
    "records.refreshing": "Nagre-refresh",
    "records.resultCount": "{count} tugma",
    "records.openRecord": "Buksan ang incident record {number}",
    "records.location": "Lokasyon",
    "records.municipalityNotRecorded": "Walang naitalang munisipyo",
    "records.response": "Response",
    "records.unassigned": "Hindi pa nakatalaga",
    "records.stationCount": "{count} estasyon",
    "records.personnelShort": "personnel",
    "records.trucksShort": "trucks",
    "records.reportsShort": "reports",
    "records.verified": "Na-verify",
    "records.emptyTitle": "Walang incident records",
    "records.emptyHelp": "Subukang palawakin ang date range o alisin ang ilang filters.",
    "records.resetFilters": "I-reset ang filters",
    "records.showing": "Ipinapakita ang {from}–{to} sa {total}",
    "records.previous": "Nakaraan",
    "records.next": "Susunod",
    "records.pageOf": "Page {page} ng {pages}",
    "records.excel": "Excel",
    "records.pdf": "PDF",
    "records.print": "I-print",
    "records.printReport": "I-print ang filtered incident records",
    "records.preparingPrint": "Inihahanda ang print report…",
    "records.printFailed": "Hindi ma-print ang report",
    "records.exportExcel": "I-export ang incident records sa Excel",
    "records.exportPdf": "I-export ang incident records sa PDF",
    "records.dossierEyebrow": "Opisyal na incident dossier",
    "records.loadingRecord": "Nilo-load ang record...",
    "records.officialRecord": "Opisyal na incident record",
    "records.backToRecords": "Bumalik sa incident records",
    "records.refreshRecord": "I-refresh ang incident record na ito",
    "records.dossierSections": "Mga seksyon ng incident dossier",
    "records.loadingComplete": "Nilo-load ang kumpletong incident record...",
    "records.primaryStation": "Pangunahing estasyon",
    "records.incidentInformation": "Impormasyon ng incident",
    "records.incidentInformationHelp": "Opisyal na classification, lokasyon, command, at response timestamps",
    "records.classification": "Classification",
    "records.classificationHelp": "Uri ng incident at operational priority",
    "records.locationDetails": "Detalye ng lokasyon",
    "records.locationDetailsHelp": "Naitalang lokasyon at coordinates ng incident",
    "records.commandAndVerification": "Command at verification",
    "records.commandAndVerificationHelp": "Mga opisyal na nag-verify at namumuno sa response",
    "records.responseProgress": "Response progress",
    "records.operationalTimestampsHelp": "Mga operational milestone na naitala para sa incident",
    "records.type": "Uri",
    "records.priority": "Priority",
    "records.barangay": "Barangay",
    "records.address": "Address",
    "records.landmark": "Landmark",
    "records.verifier": "Nag-verify",
    "records.commander": "Response commander",
    "records.coordinates": "Coordinates",
    "records.cancellationReason": "Dahilan ng cancellation",
    "records.reportsAndReporters": "Reports at reporters",
    "records.linkedReports": "{count} report na naka-link sa incident na ito",
    "records.primary": "Primary",
    "records.reporter": "Reporter",
    "records.source": "Source",
    "records.phone": "Phone",
    "records.email": "Email",
    "records.submitted": "Isinumite",
    "records.submissionDetails": "Detalye ng pagsusumite",
    "records.reportNarrative": "Salaysay ng report",
    "records.reviewHistory": "Review at desisyon",
    "records.reviewHistoryHelp": "Naitalang reviewer at final verification decision",
    "records.peopleAtRisk": "Mga taong nasa panganib",
    "records.reviewClaimedBy": "Review na kinuha ni",
    "records.decisionBy": "Desisyon ni",
    "records.reportTimeline": "Report timeline ({count})",
    "records.noReports": "Walang naka-link na report.",
    "records.dispatch": "Provincial dispatch",
    "records.stationAssignments": "{count} station assignment",
    "records.stationResponse": "Station response",
    "records.stationResponseHelp": "Nakatalagang estasyon, acceptance, commander, trucks, at personnel",
    "records.noStationAssignmentsTitle": "Walang nakatalagang station response",
    "records.noStationAssignments": "Wala pang naitalang station assignment para sa incident na ito.",
    "records.currentClaimOwner": "Kasalukuyang dispatch claim owner",
    "records.claimHistory": "Dispatch claim history",
    "records.noClaimHistory": "Walang naitalang dispatch claim.",
    "records.stationLower": "estasyon",
    "records.selectedBy": "Estasyong pinili ni",
    "records.selectedAt": "Pinili",
    "records.acceptedBy": "Tinanggap ni",
    "records.acceptedAt": "Tinanggap",
    "records.declineReason": "Dahilan ng decline",
    "records.fireTrucks": "Fire trucks",
    "records.selectedPersonnel": "Napiling personnel",
    "records.noTrucks": "Walang naitalang truck.",
    "records.noPersonnel": "Walang naitalang personnel.",
    "records.personnelAssignments": "Personnel assignments",
    "records.responderAssignments": "{count} responder assignment",
    "records.responseTeam": "Response Team",
    "records.assignedBy": "Itinalaga ni",
    "records.assigned": "Itinalaga",
    "records.arrived": "Dumating",
    "records.noPersonnelAssignmentsTitle": "Walang responder assignments",
    "records.noPersonnelAssignments": "Walang naitalang personnel assignments.",
    "records.incidentTimeline": "Incident timeline",
    "records.timelineHelp": "Sunod-sunod na operational decision history",
    "records.noTimelineTitle": "Wala pang incident timeline",
    "records.noTimeline": "Walang naitalang incident status history.",
    "records.recordsUnavailable": "Hindi available ang records",
    "records.recordsUnavailableHelp": "Hindi ma-load ang incident records.",
    "records.invalidDate": "Hindi wastong date range",
    "records.invalidDateHelp": "Ang Mula na petsa ay dapat mas maaga o kapareho ng Hanggang na petsa.",
    "records.recordUnavailable": "Hindi available ang record",
    "records.recordUnavailableHelp": "Hindi ma-load ang kumpletong incident record.",
    "records.exportLimitTitle": "May export limit",
    "records.exportLimitHelp": "Ang export ay naglalaman ng unang {limit} sa {total} tugmang records. Paliitin ang date range para ma-export ang natitira.",
    "records.excelSuccess": "Na-download ang Excel",
    "records.pdfSuccess": "Na-download ang PDF",
    "records.excelFailed": "Hindi nagawa ang Excel export",
    "records.pdfFailed": "Hindi nagawa ang PDF export",
    "records.exportedCount": "Na-export ang {count} kumpletong incident record.",
    "records.navIncident": "Incident",
    "records.navReports": "Reports",
    "records.navDispatch": "Dispatch",
    "records.navPersonnel": "Personnel",
    "records.navTimeline": "Timeline",

    "value.verified": "Verified",
    "value.dispatching": "Dispatching",
    "value.assigned": "Naitalaga",
    "value.responding": "Responding",
    "value.on_scene": "Nasa scene",
    "value.contained": "Contained",
    "value.resolved": "Resolved",
    "value.cancelled": "Cancelled",
    "value.low": "Low",
    "value.medium": "Medium",
    "value.high": "High",
    "value.critical": "Critical",
    "value.available": "Available",
    "value.accepted": "Tinanggap",
    "value.deployed": "Deployed",
    "value.declined": "Tinanggihan",
    "value.rejected": "Rejected",
    "value.claimed": "Claimed",
    "value.taken_over": "Taken over",
    "common.close": "Isara",
    "common.clear": "Burahin",
    "common.notRecorded": "Walang naitala",
    "common.yes": "Oo",
    "common.no": "Hindi",
  },
};

const Fact = defineComponent({
  props: { label: String, value: [String, Number], icon: [Object, Function] },
  setup: (props) => () =>
    h("div", { class: "fact" }, [
      h("div", { class: "fact-label" }, [
        props.icon ? h(props.icon, { size: 13 }) : null,
        h("span", props.label),
      ]),
      h("strong", props.value === null || props.value === undefined || props.value === "" ? "—" : String(props.value)),
    ]),
});

const RecordSection = defineComponent({
  props: { title: String, subtitle: String, icon: [Object, Function] },
  setup: (props, { slots }) => () =>
    h("section", { class: "record-section" }, [
      h("header", [
        h("div", { class: "section-icon tone-red" }, [h(props.icon, { size: 17 })]),
        h("div", [h("h3", props.title), h("p", props.subtitle)]),
      ]),
      h("div", { class: "section-body" }, slots.default?.()),
    ]),
});

const { theme, compactLayout, reducedMotion, toggleTheme } = useTheme();
const { t, locale } = useI18n(messages);

const response = ref(null);
const loading = ref(false);
const detailLoading = ref(false);
const exporting = ref(false);
const selectedOpen = ref(false);
const selectedSummary = ref(null);
const selected = ref(null);
const advancedOpen = ref(false);
const dossierScroll = ref(null);
const activeDossierSection = ref("dossier-incident");
const detailCache = new globalThis.Map();
const DETAIL_CACHE_MS = 30_000;

let listRequestId = 0;
let detailRequestId = 0;
let previousBodyOverflow = "";

const notice = reactive({ open: false, variant: "info", title: "", message: "" });
const records = computed(() => response.value?.records ?? []);
const meta = computed(() => response.value?.meta ?? { current_page: 1, last_page: 1, per_page: 20, total: 0, from: 0, to: 0 });
const options = computed(() => response.value?.filter_options ?? { stations: [], municipalities: [], statuses: [], severities: [] });

function localIsoDate(date) {
  const copy = new Date(date);
  copy.setMinutes(copy.getMinutes() - copy.getTimezoneOffset());
  return copy.toISOString().slice(0, 10);
}

const initialDefaults = {
  search: "",
  from: localIsoDate(new Date(Date.now() - 365 * 86400000)),
  to: localIsoDate(new Date()),
  status: "",
  severity: "",
  station_id: "",
  municipality: "",
  per_page: 20,
  page: 1,
};

function defaults() {
  return { ...initialDefaults };
}

const filters = reactive(defaults());
const appliedFilters = reactive(defaults());

const pageStats = computed(() => ({
  active: records.value.filter((record) => !["resolved", "cancelled"].includes(record.status)).length,
  resolved: records.value.filter((record) => record.status === "resolved").length,
  highRisk: records.value.filter((record) => ["high", "critical"].includes(record.severity)).length,
}));

const activeFilterCount = computed(() => {
  let count = 0;
  if (filters.search) count++;
  if (filters.status) count++;
  if (filters.severity) count++;
  if (filters.station_id) count++;
  if (filters.municipality) count++;
  if (filters.from !== initialDefaults.from || filters.to !== initialDefaults.to) count++;
  return count;
});

const hasUnappliedChanges = computed(() =>
  ["search", "from", "to", "status", "severity", "station_id", "municipality", "per_page"].some(
    (key) => String(filters[key] ?? "") !== String(appliedFilters[key] ?? ""),
  ),
);

const dossierSections = [
  { id: "dossier-incident", label: "records.navIncident", icon: Siren },
  { id: "dossier-reports", label: "records.navReports", icon: FileWarning },
  { id: "dossier-dispatch", label: "records.navDispatch", icon: RadioTower },
  { id: "dossier-personnel", label: "records.navPersonnel", icon: Users },
  { id: "dossier-timeline", label: "records.navTimeline", icon: History },
];

function params(includePage = true) {
  return Object.fromEntries(
    Object.entries(appliedFilters).filter(
      ([key, value]) => value !== "" && value !== null && (includePage || !["page", "per_page"].includes(key)),
    ),
  );
}

async function load() {
  const requestId = ++listRequestId;
  loading.value = true;
  try {
    const data = await fetchIncidentRecords(params());
    if (requestId !== listRequestId) return;
    response.value = data;
  } catch (error) {
    if (requestId !== listRequestId) return;
    notify("error", t("records.recordsUnavailable"), apiError(error, t("records.recordsUnavailableHelp")));
  } finally {
    if (requestId === listRequestId) loading.value = false;
  }
}

function validDateRange() {
  if (new Date(filters.from) <= new Date(filters.to)) return true;
  notify("error", t("records.invalidDate"), t("records.invalidDateHelp"));
  return false;
}

function applyFilters() {
  if (!validDateRange()) return;
  Object.assign(appliedFilters, filters, { page: 1 });
  filters.page = 1;
  load();
}

function resetFilters() {
  const next = defaults();
  Object.assign(filters, next);
  Object.assign(appliedFilters, next);
  advancedOpen.value = false;
  load();
}

function changePage(page) {
  appliedFilters.page = page;
  filters.page = page;
  load();
  window.scrollTo({ top: 0, behavior: reducedMotion.value ? "auto" : "smooth" });
}

async function openRecord(record, force = false) {
  activeDossierSection.value = "dossier-incident";
  selectedSummary.value = record;
  selectedOpen.value = true;
  selected.value = null;
  const cached = detailCache.get(Number(record.id));
  if (!force && cached && Date.now() - cached.cachedAt < DETAIL_CACHE_MS) {
    selected.value = cached.record;
    detailLoading.value = false;
    return;
  }
  await loadRecordDetail(record.id, force);
}

async function loadRecordDetail(id, force = false) {
  const requestId = ++detailRequestId;
  detailLoading.value = true;
  try {
    if (!force) {
      const cached = detailCache.get(Number(id));
      if (cached && Date.now() - cached.cachedAt < DETAIL_CACHE_MS) {
        selected.value = cached.record;
        return;
      }
    }
    const record = (await fetchIncidentRecord(id)).record;
    if (requestId !== detailRequestId || !selectedOpen.value) return;
    selected.value = record;
    detailCache.set(Number(id), { record, cachedAt: Date.now() });
  } catch (error) {
    if (requestId !== detailRequestId) return;
    closeRecord();
    notify("error", t("records.recordUnavailable"), apiError(error, t("records.recordUnavailableHelp")));
  } finally {
    if (requestId === detailRequestId) detailLoading.value = false;
  }
}

async function refreshRecord() {
  const id = selected.value?.incident?.id || selectedSummary.value?.id;
  if (!id) return;
  detailCache.delete(Number(id));
  await loadRecordDetail(id, true);
}

function closeRecord() {
  activeDossierSection.value = "dossier-incident";
  detailRequestId++;
  selectedOpen.value = false;
  selected.value = null;
  selectedSummary.value = null;
  detailLoading.value = false;
}

function scrollDossierSection(id) {
  const container = dossierScroll.value;
  const target = container?.querySelector(`#${id}`);
  if (!target || !container) return;
  activeDossierSection.value = id;
  container.scrollTo({
    top: target.offsetTop - 12,
    behavior: reducedMotion.value ? "auto" : "smooth",
  });
}

function handleDossierScroll() {
  const container = dossierScroll.value;
  if (!container) return;

  const threshold = container.scrollTop + 88;
  let current = dossierSections[0]?.id || "dossier-incident";

  for (const section of dossierSections) {
    const element = container.querySelector(`#${section.id}`);
    if (element && element.offsetTop <= threshold) {
      current = section.id;
    }
  }

  activeDossierSection.value = current;
}

function notify(variant, title, message) {
  Object.assign(notice, { open: true, variant, title, message });
}
function apiError(error, fallback) {
  const errors = error.response?.data?.errors;
  return errors ? Object.values(errors).flat()[0] : (error.response?.data?.message ?? fallback);
}
function label(value) {
  if (value === null || value === undefined || value === "") return t("common.notRecorded");
  const key = `value.${String(value)}`;
  const translated = t(key);
  if (translated !== key) return translated;
  return String(value).replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
}
function number(value) {
  return Number(value ?? 0).toLocaleString(locale.value);
}
function formatDateTime(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  const datePart = new Intl.DateTimeFormat(locale.value, { year: "numeric", month: "long", day: "numeric" }).format(date);
  const timePart = new Intl.DateTimeFormat(locale.value, { hour: "numeric", minute: "2-digit" }).format(date);
  return `${datePart}, ${timePart}`;
}
function formatCompactDate(value) {
  if (!value) return "—";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return new Intl.DateTimeFormat(locale.value, { month: "short", day: "numeric", year: "numeric" }).format(date);
}
function formatTime(value) {
  if (!value) return "";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  return new Intl.DateTimeFormat(locale.value, { hour: "numeric", minute: "2-digit" }).format(date);
}
function person(actor) {
  if (!actor) return t("common.notRecorded");
  return `${actor.rank ? `${actor.rank} ` : ""}${actor.name}${actor.position ? ` · ${actor.position}` : ""}`;
}
function initials(name) {
  return String(name || "BFP").trim().split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join("").toUpperCase();
}
function coordinates(incident) {
  if (incident?.latitude === null || incident?.latitude === undefined || incident?.longitude === null || incident?.longitude === undefined) return t("common.notRecorded");
  return `${Number(incident.latitude).toFixed(5)}, ${Number(incident.longitude).toFixed(5)}`;
}

function incidentMilestones(timestamps = {}) {
  return [
    "verified_at",
    "assigned_at",
    "responding_at",
    "on_scene_at",
    "contained_at",
    "resolved_at",
    "cancelled_at",
  ].map((key) => ({
    key,
    value: timestamps?.[key] || null,
  }));
}
function filename(extension) {
  return `BFP-Incident-Records_${appliedFilters.from}_to_${appliedFilters.to}.${extension}`;
}

async function exportData() {
  const data = await fetchIncidentRecordsExport(params(false));
  if (data.truncated)
    notify(
      "warning",
      t("records.exportLimitTitle"),
      t("records.exportLimitHelp", { limit: number(data.limit), total: number(data.total_matching) }),
    );
  return data;
}

async function exportExcel() {
  exporting.value = true;
  try {
    const [data, module] = await Promise.all([
      exportData(),
      import("write-excel-file/browser"),
    ]);
    const incidents = [],
      reports = [],
      stations = [],
      personnel = [],
      trucks = [],
      timeline = [];
    data.records.forEach((record) => {
      const incident = record.incident;
      incidents.push([
        incident.incident_number,
        incident.title,
        label(incident.incident_type),
        label(incident.severity),
        label(incident.priority),
        label(incident.status),
        incident.address,
        incident.barangay,
        incident.municipality,
        incident.primary_station,
        person(incident.verifier),
        person(incident.commander),
        formatDateTime(incident.verified_at),
        formatDateTime(incident.timestamps.assigned_at),
        formatDateTime(incident.timestamps.responding_at),
        formatDateTime(incident.timestamps.on_scene_at),
        formatDateTime(incident.timestamps.contained_at),
        formatDateTime(incident.timestamps.resolved_at),
      ]);
      record.reports.forEach((report) =>
        reports.push([
          incident.incident_number,
          report.reference_number,
          report.is_primary ? "Yes" : "No",
          label(report.source),
          report.reporter.name,
          report.reporter.phone,
          report.reporter.email,
          report.title,
          report.description,
          label(report.severity_reported),
          report.people_at_risk ? "Yes" : "No",
          label(report.verification_status),
          person(report.reviewer),
          person(report.decision.actor),
          label(report.decision.action),
          report.decision.rejection_reason,
          formatDateTime(report.submitted_at),
          formatDateTime(report.decision.at),
        ]),
      );
      record.dispatch.station_assignments.forEach((assignment) => {
        stations.push([
          incident.incident_number,
          assignment.station?.name,
          label(assignment.assignment_type),
          label(assignment.status),
          person(assignment.selected_by),
          formatDateTime(assignment.selected_at),
          person(assignment.accepted_by),
          formatDateTime(assignment.accepted_at),
          person(assignment.declined_by),
          assignment.decline_reason,
          person(assignment.commander),
          assignment.notes,
        ]);
        assignment.trucks.forEach((truck) =>
          trucks.push([
            incident.incident_number,
            assignment.station?.name,
            truck.unit_code,
            truck.name,
            label(truck.type),
            truck.water_capacity_liters,
          ]),
        );
      });
      record.personnel_assignments.forEach((assignment) =>
        personnel.push([
          incident.incident_number,
          assignment.station?.name,
          assignment.personnel?.name,
          assignment.personnel?.rank,
          assignment.personnel?.position,
          assignment.role_on_incident,
          label(assignment.status),
          person(assignment.assigned_by),
          formatDateTime(assignment.assigned_at),
          formatDateTime(assignment.accepted_at),
          formatDateTime(assignment.departed_at),
          formatDateTime(assignment.arrived_at),
          formatDateTime(assignment.released_at),
        ]),
      );
      record.incident_timeline.forEach((event) =>
        timeline.push([
          incident.incident_number,
          "Incident",
          event.title,
          label(event.status),
          event.description,
          person(event.actor),
          formatDateTime(event.occurred_at),
        ]),
      );
      record.reports.forEach((report) =>
        report.timeline.forEach((event) =>
          timeline.push([
            incident.incident_number,
            report.reference_number,
            event.title,
            label(event.status),
            event.description,
            person(event.actor),
            formatDateTime(event.occurred_at),
          ]),
        ),
      );
    });
    const sheet = (headers, rows) => [
      headers.map(headerCell),
      ...rows.map((row) => row.map(cell)),
    ];
    await module
      .default([
        {
          sheet: "Incidents",
          data: sheet(
            [
              "Incident No.",
              "Title",
              "Type",
              "Severity",
              "Priority",
              "Status",
              "Address",
              "Barangay",
              "Municipality",
              "Primary Station",
              "Verified By",
              "Commander",
              "Verified",
              "Assigned",
              "Responding",
              "On Scene",
              "Contained",
              "Resolved",
            ],
            incidents,
          ),
        },
        {
          sheet: "Reports & Reporters",
          data: sheet(
            [
              "Incident No.",
              "Report Ref.",
              "Primary",
              "Source",
              "Reporter",
              "Phone",
              "Email",
              "Title",
              "Description",
              "Reported Severity",
              "People at Risk",
              "Decision",
              "Reviewed By",
              "Decision By",
              "Action",
              "Reason",
              "Submitted",
              "Decision Time",
            ],
            reports,
          ),
        },
        {
          sheet: "Station Dispatch",
          data: sheet(
            [
              "Incident No.",
              "Station",
              "Type",
              "Status",
              "Selected By",
              "Selected At",
              "Accepted By",
              "Accepted At",
              "Declined By",
              "Decline Reason",
              "Commander",
              "Notes",
            ],
            stations,
          ),
        },
        {
          sheet: "Personnel",
          data: sheet(
            [
              "Incident No.",
              "Station",
              "Name",
              "Rank",
              "Position",
              "Incident Role",
              "Status",
              "Assigned By",
              "Assigned",
              "Accepted",
              "Departed",
              "Arrived",
              "Released",
            ],
            personnel,
          ),
        },
        {
          sheet: "Fire Trucks",
          data: sheet(
            [
              "Incident No.",
              "Station",
              "Unit Code",
              "Name",
              "Type",
              "Water Capacity (L)",
            ],
            trucks,
          ),
        },
        {
          sheet: "Timelines",
          data: sheet(
            [
              "Incident No.",
              "Source",
              "Event",
              "Status",
              "Description",
              "Actor",
              "Occurred At",
            ],
            timeline,
          ),
        },
      ])
      .toFile(filename("xlsx"));
    notify(
      "success",
      t("records.excelSuccess"),
      t("records.exportedCount", { count: number(data.exported_count) }),
    );
  } catch (error) {
    notify(
      "error",
      t("records.excelFailed"),
      apiError(error, error.message || "Unable to create the workbook."),
    );
  } finally {
    exporting.value = false;
  }
}
function headerCell(value) {
  return {
    value,
    type: String,
    fontWeight: "bold",
    textColor: "#ffffff",
    backgroundColor: "#991b1b",
    wrap: true,
  };
}
function cell(value) {
  return {
    value: value ?? "",
    type: typeof value === "number" ? Number : String,
    wrap: true,
    verticalAlign: "top",
  };
}

async function exportPdf(mode = "download") {
  if (!records.value.length || exporting.value || loading.value) return;
  let printReport = null;
  exporting.value = true;
  try {
    if (mode === "print") {
      printReport = openPrintReport({
        title: "BFP-Alert Incident Records",
        preparing: t("records.preparingPrint"),
        printLabel: t("records.print"),
      });
    }
    const [data, pdfModule, tableModule] = await Promise.all([
      exportData(),
      import("jspdf"),
      import("jspdf-autotable"),
    ]);
    const doc = new pdfModule.jsPDF({ unit: "mm", format: "a4" });
    const tablePlugin = tableModule.default || tableModule.autoTable;
    if (typeof tablePlugin !== "function") throw new Error("PDF table plugin could not be loaded.");
    const autoTable = (doc, options) => {
      if (printReport) printReport.table(options);
      tablePlugin(doc, options);
    };
    printReport?.text(`Generated ${formatDateTime(data.generated_at)} · ${data.scope.label}`);
    printReport?.text(`Date range: ${appliedFilters.from || "—"} to ${appliedFilters.to || "—"}`);
    printReport?.text(t("records.exportedCount", { count: number(data.exported_count) }));
    if (data.truncated) printReport?.text(t("records.exportLimitHelp", { limit: number(data.limit), total: number(data.total_matching) }), true);
    doc.setProperties({
      title: "BFP-Alert Incident Records",
      author: "BFP-Alert",
    });
    data.records.forEach((record, index) => {
      if (index) doc.addPage();
      const incident = record.incident;
      printReport?.heading(`${incident.incident_number || `Incident #${incident.id}`} · ${incident.title || label(incident.incident_type)}`, index > 0);
      doc.setFillColor(69, 10, 10);
      doc.rect(0, 0, 210, 31, "F");
      doc.setTextColor(255);
      doc.setFontSize(17);
      doc.text("BFP-Alert Official Incident Record", 14, 14);
      doc.setFontSize(11);
      doc.text(
        `${incident.incident_number || `Incident #${incident.id}`} · ${incident.title || label(incident.incident_type)}`,
        14,
        23,
      );
      doc.setTextColor(30);
      doc.setFontSize(9);
      doc.text(
        `Generated ${formatDateTime(data.generated_at)} · ${data.scope.label}`,
        14,
        39,
      );
      autoTable(doc, {
        startY: 44,
        head: [
          ["Incident", "Status", "Severity / Priority", "Location", "Verified"],
        ],
        body: [
          [
            incident.incident_number,
            label(incident.status),
            `${label(incident.severity)} / ${label(incident.priority)}`,
            `${incident.address || incident.barangay || "—"}, ${incident.municipality || "—"}`,
            formatDateTime(incident.verified_at),
          ],
        ],
        theme: "grid",
        headStyles: pdfHead(),
      });
      let y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, {
        startY: y,
        head: [
          [
            "Verified By",
            "Commander",
            "Assigned",
            "Responding",
            "On Scene",
            "Resolved",
          ],
        ],
        body: [
          [
            person(incident.verifier),
            person(incident.commander),
            formatDateTime(incident.timestamps.assigned_at),
            formatDateTime(incident.timestamps.responding_at),
            formatDateTime(incident.timestamps.on_scene_at),
            formatDateTime(incident.timestamps.resolved_at),
          ],
        ],
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7 },
      });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, {
        startY: y,
        head: [
          [
            "Report / Source",
            "Reporter / Contact",
            "Report Details",
            "Review / Decision",
          ],
        ],
        body: record.reports.map((report) => [
          `${report.reference_number} / ${label(report.source)}`,
          `${report.reporter.name}\n${report.reporter.phone || "—"}\n${report.reporter.email || "—"}`,
          `${report.description || report.title || "—"}\nPeople at risk: ${report.people_at_risk ? report.people_at_risk_details || "Yes" : "No"}`,
          `${person(report.reviewer)}\n${label(report.decision.action || report.verification_status)} by ${person(report.decision.actor)}`,
        ]),
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7, overflow: "linebreak" },
      });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, {
        startY: y,
        head: [
          ["Dispatch Action", "Claimed / Taken Over By", "Time", "Details"],
        ],
        body: record.dispatch.claim_history.map((claim) => [
          label(claim.action),
          person(claim.actor),
          formatDateTime(claim.occurred_at),
          claim.description || "—",
        ]),
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7 },
      });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, {
        startY: y,
        head: [
          [
            "Station",
            "Type / Status",
            "Selected By",
            "Accepted By",
            "Trucks",
            "Personnel",
          ],
        ],
        body: record.dispatch.station_assignments.map((a) => [
          a.station?.name,
          `${label(a.assignment_type)} / ${label(a.status)}`,
          person(a.selected_by),
          person(a.accepted_by),
          a.trucks.map((t) => `${t.unit_code} ${t.name}`).join(", ") || "—",
          a.personnel
            .map((p) => `${p.rank || ""} ${p.name}`.trim())
            .join(", ") || "—",
        ]),
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7, overflow: "linebreak" },
      });
      y = doc.lastAutoTable.finalY + 7;
      autoTable(doc, {
        startY: y,
        head: [
          [
            "Responder",
            "Station",
            "Incident Role",
            "Assigned By",
            "Assigned / Arrived",
          ],
        ],
        body: record.personnel_assignments.map((a) => [
          person(a.personnel),
          a.station?.name,
          a.role_on_incident,
          person(a.assigned_by),
          `${formatDateTime(a.assigned_at)} / ${formatDateTime(a.arrived_at)}`,
        ]),
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7 },
      });
      y = doc.lastAutoTable.finalY + 7;
      const fullTimeline = [
        ...record.incident_timeline.map((event) => ({
          ...event,
          source: "Incident",
        })),
        ...record.reports.flatMap((report) =>
          report.timeline.map((event) => ({
            ...event,
            source: report.reference_number,
          })),
        ),
      ].sort(
        (a, b) => new Date(a.occurred_at || 0) - new Date(b.occurred_at || 0),
      );
      autoTable(doc, {
        startY: y,
        head: [["Time", "Source", "Operational event", "Actor"]],
        body: fullTimeline.map((event) => [
          formatDateTime(event.occurred_at),
          event.source,
          `${event.title}${event.description ? ` — ${event.description}` : ""}`,
          person(event.actor),
        ]),
        theme: "grid",
        headStyles: pdfHead(),
        styles: { fontSize: 7 },
      });
    });
    if (!data.records.length) {
      doc.text("No records matched the selected filters.", 14, 20);
      printReport?.text("No records matched the selected filters.");
    }
    if (printReport) {
      await printReport.finish();
      return;
    }
    doc.save(filename("pdf"));
    notify(
      "success",
      t("records.pdfSuccess"),
      t("records.exportedCount", { count: number(data.exported_count) }),
    );
  } catch (error) {
    printReport?.close();
    notify(
      "error",
      t(mode === "print" ? "records.printFailed" : "records.pdfFailed"),
      apiError(error, error.message || "Unable to create the PDF."),
    );
  } finally {
    exporting.value = false;
  }
}
function pdfHead() {
  return { fillColor: [153, 27, 27], textColor: 255 };
}


watch(selectedOpen, (open) => {
  if (typeof document === "undefined") return;
  if (open) {
    previousBodyOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
  } else {
    document.body.style.overflow = previousBodyOverflow;
  }
});

function handleKeydown(event) {
  if (event.key === "Escape" && selectedOpen.value) closeRecord();
}

onMounted(() => {
  window.addEventListener("keydown", handleKeydown);
  load();
});

onBeforeUnmount(() => {
  window.removeEventListener("keydown", handleKeydown);
  listRequestId++;
  detailRequestId++;
  if (typeof document !== "undefined") document.body.style.overflow = previousBodyOverflow;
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
  width: min(1480px, 100%);
  max-width: 100%;
  min-width: 0;
  margin: 0 auto;
  padding: 1rem clamp(0.8rem, 2vw, 1.35rem) 1.8rem;
}
.action-btn,
.primary,
.ghost,
.icon-button,
.page-button {
  display: inline-flex;
  min-height: 2.15rem;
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
.action-btn,
.ghost,
.icon-button,
.page-button {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  color: var(--text-primary);
}
.primary,
.primary-action {
  border: 1px solid #dc2626;
  background: #dc2626;
  color: #fff;
}
.primary:hover:not(:disabled),
.primary-action:hover:not(:disabled) {
  background: #b91c1c;
  border-color: #b91c1c;
}
.action-btn:disabled,
.primary:disabled,
.ghost:disabled,
.icon-button:disabled,
.page-button:disabled {
  opacity: 0.48;
  cursor: not-allowed;
}
.icon-button {
  width: 2.05rem;
  min-width: 2.05rem;
  padding: 0;
}
.scope-card,
.stat-card,
.filter-card,
.register-card {
  box-sizing: border-box;
  min-width: 0;
  max-width: 100%;
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
  box-shadow: var(--shadow-sm);
}
.scope-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr) auto;
  gap: 0.65rem;
  align-items: center;
  padding: 0.7rem;
  border-radius: 0.78rem;
}
.scope-icon,
.stat-icon,
.section-icon,
.empty-icon {
  display: grid;
  place-items: center;
  flex-shrink: 0;
}
.scope-icon {
  width: 2.55rem;
  height: 2.55rem;
  border-radius: 0.65rem;
  background: rgba(220, 38, 38, 0.08);
  color: #dc2626;
}
.scope-copy { min-width: 0; }
.eyebrow {
  display: block;
  color: #dc2626;
  font-size: var(--bfp-font-small);
  font-weight: 850;
  letter-spacing: 0.055em;
  text-transform: uppercase;
}
.scope-copy h1,
.register-title h2 {
  margin: 0.04rem 0 0;
  font-size: var(--bfp-font-subtitle);
  line-height: 1.2;
}
.scope-copy p,
.register-title p {
  margin: 0.1rem 0 0;
  color: var(--text-secondary);
  font-size: var(--bfp-font-meta);
  line-height: 1.38;
}
.scope-meta {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 0.05rem 0.45rem;
  align-items: center;
  min-width: 190px;
  padding: 0.43rem 0.48rem;
  border: 1px solid var(--border-light);
  border-radius: 0.52rem;
  background: var(--bg-primary);
}
.scope-meta > span,
.scope-meta > strong { display: block; }
.scope-meta > span { color: var(--text-tertiary); font-size: 0.56rem; }
.scope-meta > strong { overflow: hidden; font-size: 0.58rem; text-overflow: ellipsis; white-space: nowrap; }
.scope-meta .icon-button { grid-column: 2; grid-row: 1 / 3; }
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.45rem;
  margin-top: 0.58rem;
}
.stat-card {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  gap: 0.4rem;
  align-items: center;
  padding: 0.48rem;
  border-radius: 0.62rem;
}
.stat-icon { width: 2rem; height: 2rem; border-radius: 0.52rem; }
.stat-card span,
.stat-card strong,
.stat-card small { display: block; }
.stat-card div > span { color: var(--text-tertiary); font-size: var(--bfp-font-small); font-weight: 760; }
.stat-card strong { margin-top: 0.02rem; font-size: var(--bfp-font-stat); line-height: 1; }
.stat-card small { margin-top: 0.04rem; color: var(--text-tertiary); font-size: 0.57rem; }
.filter-card {
  margin-top: 0.58rem;
  padding: 0.48rem;
  border-radius: 0.68rem;
}
.filter-primary {
  display: grid;
  grid-template-columns: minmax(250px, 1.5fr) minmax(150px, 0.55fr) minmax(150px, 0.55fr) auto auto;
  gap: 0.38rem;
}
.filter-primary > *, .filter-advanced > * { min-width: 0; }
.search-control,
.select-control {
  display: flex;
  min-height: 2.2rem;
  align-items: center;
  gap: 0.3rem;
  padding: 0 0.46rem;
  border: 1px solid var(--border-light);
  border-radius: 0.48rem;
  background: var(--bg-primary);
  color: var(--text-tertiary);
}
.search-control:focus-within,
.select-control:focus-within { border-color: rgba(220,38,38,.4); box-shadow: 0 0 0 3px rgba(220,38,38,.045); }
.search-control input,
.select-control select {
  width: 100%; min-width: 0; min-height: 2rem; border: 0; outline: 0; background: transparent; color: var(--text-primary); font: inherit; font-size: var(--bfp-font-meta);
}
.clear-search { display:grid; width:1.45rem; height:1.45rem; place-items:center; flex-shrink:0; padding:0; border:0; border-radius:.35rem; background:transparent; color:var(--text-tertiary); cursor:pointer; }
.filter-toggle { white-space: nowrap; }
.filter-toggle b { display:grid; min-width:1.1rem; height:1.1rem; place-items:center; padding:0 .18rem; border-radius:999px; background:rgba(220,38,38,.1); color:#dc2626; font-size:.53rem; }
.filter-toggle .rotated { transform: rotate(180deg); }
.apply-button { white-space: nowrap; }
.filter-advanced {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr)) minmax(160px, auto);
  gap: 0.38rem;
  align-items: end;
  margin-top: 0.42rem;
  padding-top: 0.42rem;
  border-top: 1px solid var(--border-light);
}
.filter-advanced label { display:grid; gap:.18rem; }
.filter-advanced label > span { color:var(--text-secondary); font-size:.56rem; font-weight:760; }
.filter-advanced input,
.filter-advanced select {
  box-sizing:border-box; width:100%; min-width:0; min-height:2.15rem; padding:.38rem .42rem; border:1px solid var(--border-light); border-radius:.46rem; outline:0; background:var(--bg-primary); color:var(--text-primary); font:inherit; font-size:var(--bfp-font-meta);
}
.advanced-actions { display:flex; min-width:0; align-items:center; justify-content:flex-end; gap:.35rem; }
.pending-filter-note { overflow:hidden; color:#ca8a04; font-size:.54rem; text-overflow:ellipsis; white-space:nowrap; }
select option { background:#fff; color:#111827; }
:global(html[data-theme="dark"]) select { color-scheme: dark; }
:global(html[data-theme="dark"]) select option { background:#0b0b0b; color:#fff; }
.register-card {
  position: relative;
  overflow: hidden;
  margin-top: 0.58rem;
  border-radius: 0.78rem;
}
.register-card.is-refreshing::before { content:""; position:absolute; top:0; left:0; z-index:4; width:35%; height:2px; background:#dc2626; animation:loading-bar 1.1s ease-in-out infinite; }
.register-head {
  display:flex; align-items:center; justify-content:space-between; gap:.6rem; padding:.6rem .66rem; border-bottom:1px solid var(--border-light);
}
.register-title { display:flex; min-width:0; align-items:center; gap:.42rem; }
.section-icon { width:2.03rem; height:2.03rem; border-radius:.52rem; }
.register-title > div { min-width:0; }
.register-title h2 { font-size:var(--bfp-font-section); }
.register-title p { font-size:var(--bfp-font-small); }
.register-meta { display:flex; align-items:center; gap:.32rem; }
.count-chip,.refreshing-chip { display:inline-flex; min-height:1.5rem; align-items:center; gap:.2rem; padding:.15rem .36rem; border:1px solid var(--border-light); border-radius:999px; background:var(--bg-primary); color:var(--text-secondary); font-size:.56rem; font-weight:760; white-space:nowrap; }
.refreshing-chip { color:#2563eb; }
.record-list { display:grid; }
.record-row {
  display:grid;
  grid-template-columns:minmax(260px,1.45fr) minmax(150px,.75fr) minmax(170px,.85fr) minmax(205px,.95fr) minmax(115px,.5fr) auto;
  gap:.58rem;
  align-items:center;
  min-width:0;
  padding:.62rem .66rem;
  border-bottom:1px solid var(--border-light);
  cursor:pointer;
  transition:background-color .16s ease;
}
.record-row:last-child { border-bottom:0; }
.record-row:hover,.record-row:focus-visible { outline:0; background:rgba(220,38,38,.025); }
.record-identity { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.4rem; min-width:0; align-items:center; }
.record-symbol { display:grid; width:2.15rem; height:2.15rem; place-items:center; border-radius:.55rem; background:rgba(100,116,139,.08); color:#64748b; }
.record-symbol.severity-high,.record-symbol.severity-critical { background:rgba(220,38,38,.08); color:#dc2626; }
.record-symbol.severity-medium { background:rgba(234,88,12,.08); color:#ea580c; }
.record-symbol.severity-low { background:rgba(22,163,74,.08); color:#16a34a; }
.record-number-line { display:flex; min-width:0; align-items:center; gap:.3rem; }
.record-number-line strong { overflow:hidden; font-size:var(--bfp-font-small); text-overflow:ellipsis; white-space:nowrap; }
.record-identity h3 { overflow:hidden; margin:.07rem 0 0; color:var(--text-primary); font-size:var(--bfp-font-meta); font-weight:680; text-overflow:ellipsis; white-space:nowrap; }
.severity-line { display:block; margin-top:.05rem; font-size:.54rem; }
.record-field,.record-date { min-width:0; }
.record-field > span,.record-date > span { display:flex; align-items:center; gap:.16rem; color:var(--text-tertiary); font-size:.53rem; font-weight:720; text-transform:uppercase; }
.record-field strong,.record-field small,.record-date strong,.record-date small { display:block; overflow:hidden; margin-top:.06rem; text-overflow:ellipsis; white-space:nowrap; }
.record-field strong,.record-date strong { font-size:.59rem; }
.record-field small,.record-date small { color:var(--text-tertiary); font-size:.53rem; }
.resource-strip { display:flex; flex-wrap:wrap; gap:.2rem; min-width:0; }
.resource-strip span { display:inline-flex; min-height:1.45rem; align-items:center; gap:.14rem; padding:.12rem .28rem; border:1px solid var(--border-light); border-radius:.4rem; background:var(--bg-primary); color:var(--text-secondary); font-size:.52rem; white-space:nowrap; }
.resource-strip b { color:var(--text-primary); }
.row-chevron { color:var(--text-tertiary); }
.pill { display:inline-flex; min-height:1.25rem; align-items:center; padding:.08rem .3rem; border-radius:999px; background:rgba(100,116,139,.1); color:var(--text-primary); font-size:.51rem; font-weight:820; white-space:nowrap; }
.pill.resolved,.pill.verified,.pill.accepted,.pill.deployed { color:#15803d; background:rgba(22,163,74,.1); }
.pill.cancelled,.pill.declined,.pill.rejected { color:#dc2626; background:rgba(220,38,38,.1); }
.pill.responding,.pill.on_scene,.pill.assigned,.pill.dispatching,.pill.under_review { color:#c2410c; background:rgba(249,115,22,.11); }
.severity-text-high,.severity-text-critical { color:#dc2626; }
.severity-text-medium { color:#d97706; }
.severity-text-low { color:#15803d; }
.pagination { display:flex; align-items:center; justify-content:space-between; gap:.55rem; padding:.52rem .66rem; border-top:1px solid var(--border-light); color:var(--text-secondary); font-size:.57rem; }
.pagination > div { display:flex; align-items:center; gap:.42rem; }
.page-button { min-height:1.9rem; padding:.3rem .42rem; font-size:.56rem; }
.empty-state { display:grid; min-height:280px; place-items:center; align-content:center; padding:1rem; text-align:center; }
.empty-icon { width:2.75rem; height:2.75rem; border-radius:.68rem; }
.empty-state h3 { margin:.4rem 0 0; font-size:var(--bfp-font-section); }
.empty-state p { max-width:520px; margin:.1rem 0 .42rem; color:var(--text-secondary); font-size:var(--bfp-font-small); }
.loading-register { display:grid; }
.loading-record { display:grid; grid-template-columns:auto minmax(0,1fr) minmax(140px,.4fr) auto; gap:.48rem; align-items:center; padding:.66rem; border-bottom:1px solid var(--border-light); }
.skeleton { position:relative; display:block; overflow:hidden; border-radius:.34rem; background:var(--bg-tertiary); }
.skeleton::after { content:""; position:absolute; inset:0; transform:translateX(-100%); background:linear-gradient(90deg,transparent,rgba(148,163,184,.16),transparent); animation:shimmer 1.15s infinite; }
.icon-skeleton { width:2.15rem; height:2.15rem; }
.line { height:.48rem; }
.wide-line { width:min(260px,78%); }
.short-line { width:min(170px,55%); margin-top:.22rem; }
.medium-line { width:min(170px,72%); }
.pill-skeleton { width:4.5rem; height:1.2rem; border-radius:999px; }
.dossier-overlay { position:fixed; inset:0; z-index:1250; display:flex; align-items:center; justify-content:center; padding:clamp(.75rem,2vw,1.6rem); background:rgba(15,23,42,.62); backdrop-filter:blur(5px); }
.dossier { display:flex; width:min(1120px,calc(100vw - 2rem)); height:min(92dvh,900px); min-width:0; flex-direction:column; overflow:hidden; border:1px solid var(--border-light); border-radius:1rem; background:var(--bg-primary); color:var(--text-primary); box-shadow:0 30px 90px rgba(15,23,42,.32); }
.dossier-head { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.75rem; align-items:center; flex:0 0 auto; padding:.9rem 1rem; border-bottom:1px solid rgba(255,255,255,.2); background:#dc2626; color:#fff; box-shadow:0 8px 24px rgba(220,38,38,.18); }
.dossier-heading { min-width:0; }
.dossier-heading > span { display:block; font-size:.56rem; font-weight:820; letter-spacing:.07em; opacity:.84; text-transform:uppercase; }
.dossier-heading h2 { margin:.05rem 0 0; font-size:clamp(1.05rem,1.7vw,1.35rem); line-height:1.15; letter-spacing:-.02em; }
.dossier-heading p { overflow:hidden; margin:.08rem 0 0; font-size:var(--bfp-font-small); opacity:.94; text-overflow:ellipsis; white-space:nowrap; }
.dossier-top-tags { display:flex; flex-wrap:wrap; gap:.32rem; margin-top:.42rem; }
.top-tag { display:inline-flex; min-height:1.6rem; align-items:center; gap:.24rem; min-width:0; padding:.14rem .42rem; border:1px solid rgba(255,255,255,.22); border-radius:999px; background:rgba(255,255,255,.14); color:#fff; font-size:.53rem; font-weight:760; }
.top-tag-station { max-width:min(100%, 320px); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.dossier-actions { display:flex; gap:.28rem; }
.dossier-action,.dossier-back { display:grid; width:2.1rem; height:2.1rem; place-items:center; padding:0; border:1px solid rgba(255,255,255,.24); border-radius:.58rem; background:rgba(255,255,255,.12); color:#fff; cursor:pointer; transition:background .2s ease,border-color .2s ease,transform .2s ease; }
.dossier-action:hover,.dossier-back:hover,.dossier-action:focus-visible,.dossier-back:focus-visible { background:rgba(255,255,255,.18); border-color:rgba(255,255,255,.42); transform:translateY(-1px); }
.dossier-shell { display:grid; grid-template-columns:176px minmax(0,1fr); min-height:0; flex:1 1 auto; background:var(--bg-primary); }
.dossier-nav { display:flex; min-height:0; flex-direction:column; gap:.28rem; padding:.58rem; border-right:1px solid var(--border-light); background:linear-gradient(180deg, rgba(239,68,68,.05), transparent 22%), var(--bg-secondary); }
.dossier-nav button { display:flex; min-height:2.15rem; align-items:center; gap:.32rem; padding:.4rem .48rem; border:1px solid transparent; border-radius:.54rem; background:transparent; color:var(--text-secondary); font:inherit; font-size:.57rem; font-weight:720; cursor:pointer; text-align:left; }
.dossier-nav button:hover,.dossier-nav button:focus-visible { background:rgba(220,38,38,.07); border-color:rgba(220,38,38,.16); color:#dc2626; }
.dossier-nav button.active { background:rgba(220,38,38,.1); border-color:rgba(220,38,38,.2); color:#dc2626; box-shadow:inset 3px 0 0 #dc2626; }
.dossier-scroll { min-width:0; min-height:0; overflow-y:auto; overscroll-behavior:contain; scroll-behavior:smooth; background:linear-gradient(180deg,rgba(220,38,38,.025),transparent 18%),var(--bg-primary); }
.dossier-body { width:min(100%,940px); margin:0 auto; padding:.78rem; }
.detail-loading { display:flex; min-height:55vh; align-items:center; justify-content:center; gap:.42rem; color:var(--text-secondary); font-size:var(--bfp-font-meta); }
.dossier-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:.48rem; margin-bottom:.68rem; }
.dossier-summary article { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.46rem; align-items:center; min-width:0; padding:.58rem; border:1px solid rgba(220,38,38,.14); border-radius:.7rem; background:linear-gradient(180deg,rgba(220,38,38,.055),transparent 72%),var(--bg-secondary); box-shadow:0 8px 20px rgba(15,23,42,.045); }
.dossier-summary span,.dossier-summary strong { display:block; }
.summary-icon { display:grid; width:2rem; height:2rem; place-items:center; border-radius:.58rem; }
.summary-copy { min-width:0; }
.summary-copy > span { color:var(--text-tertiary); font-size:.53rem; font-weight:740; text-transform:uppercase; }
.summary-copy > strong { overflow:hidden; margin-top:.12rem; font-size:.6rem; text-overflow:ellipsis; white-space:nowrap; }
.record-section { margin-bottom:.7rem; overflow:hidden; scroll-margin-top:.6rem; border:1px solid var(--border-light); border-radius:.82rem; background:var(--bg-secondary); box-shadow:0 10px 28px rgba(15,23,42,.045); }
.record-section > header { display:flex; align-items:center; gap:.5rem; padding:.68rem .72rem; border-bottom:1px solid var(--border-light); background:linear-gradient(90deg,rgba(220,38,38,.065),transparent 70%); }
.record-section > header > div:last-child { min-width:0; }
.record-section h3 { margin:0; font-size:var(--bfp-font-section); }
.record-section header p { margin:.05rem 0 0; color:var(--text-secondary); font-size:.55rem; }
.section-body { padding:.62rem; }
.section-stack { display:grid; gap:.48rem; }
.section-panel { padding:.48rem; border:1px solid var(--border-light); border-radius:.72rem; background:linear-gradient(180deg, rgba(220,38,38,.028), transparent 34%), var(--bg-primary); }
.panel-head { display:flex; align-items:flex-start; gap:.42rem; margin-bottom:.45rem; }
.panel-icon { display:grid; width:2rem; height:2rem; place-items:center; border-radius:.58rem; }
.panel-head > div { min-width:0; }
.panel-head strong,.panel-head span { display:block; }
.panel-head strong { font-size:.58rem; }
.panel-head span { margin-top:.05rem; color:var(--text-tertiary); font-size:.52rem; line-height:1.4; }
.report-section-label { display:flex; align-items:center; gap:.28rem; margin:0 .48rem .06rem; color:#dc2626; font-size:.54rem; font-weight:760; }
.report-section-label-soft { margin-top:.1rem; color:var(--text-secondary); }
.facts,.time-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:.42rem; }
.time-grid { grid-template-columns:repeat(4,minmax(0,1fr)); margin-top:.38rem; }
.info-facts .fact,.timestamp-grid .fact,.report-facts .fact { box-shadow:0 10px 22px rgba(15,23,42,.035); }
.info-facts { grid-template-columns:repeat(3,minmax(0,1fr)); }
.timestamp-grid { margin-top:0; }
.fact { position:relative; min-width:0; padding:.54rem; border:1px solid rgba(220,38,38,.12); border-left:3px solid rgba(220,38,38,.58); border-radius:.62rem; background:linear-gradient(180deg, rgba(220,38,38,.03), transparent 55%), var(--bg-primary); }
.fact::after { content:""; position:absolute; inset:0 auto 0 0; width:0; }
.fact-label { display:flex; align-items:center; gap:.24rem; color:#dc2626; }
.fact-label svg { flex:0 0 auto; opacity:.95; }
.fact span,.fact strong { display:block; }
.fact-label span { color:var(--text-tertiary); font-size:.5rem; font-weight:730; text-transform:uppercase; }
.fact strong { overflow-wrap:anywhere; margin-top:.14rem; font-size:.58rem; line-height:1.45; color:var(--text-primary); }
.timestamp-grid .fact { border-left-color:rgba(37,99,235,.52); background:linear-gradient(180deg, rgba(37,99,235,.04), transparent 55%), var(--bg-primary); }
.timestamp-grid .fact .fact-label { color:#2563eb; }
.report-facts .fact { border-left-color:rgba(124,58,237,.5); background:linear-gradient(180deg, rgba(124,58,237,.04), transparent 55%), var(--bg-primary); }
.report-facts .fact .fact-label { color:#7c3aed; }
.notice-box { display:flex; gap:.35rem; margin-top:.4rem; padding:.46rem; border:1px solid rgba(220,38,38,.12); border-radius:.56rem; font-size:.55rem; }
.compact-notice { margin:.08rem .42rem 0; }
.notice-box strong,.notice-box span { display:block; }
.danger-box { background:rgba(220,38,38,.07); color:#dc2626; }
.warn-box { background:rgba(245,158,11,.08); border-color:rgba(245,158,11,.18); color:#b45309; }
.nested-list { display:grid; gap:.38rem; }
.nested-card { overflow:hidden; border:1px solid rgba(220,38,38,.12); border-radius:.82rem; background:linear-gradient(180deg,rgba(220,38,38,.04),transparent 38%),var(--bg-primary); box-shadow:0 12px 28px rgba(15,23,42,.05); }
.nested-head { display:flex; align-items:center; justify-content:space-between; gap:.4rem; padding:.62rem .68rem; border-bottom:1px solid rgba(220,38,38,.12); background:linear-gradient(90deg, rgba(220,38,38,.08), rgba(220,38,38,.02)); }
.nested-head > div { min-width:0; }
.nested-head span,.nested-head strong { display:block; }
.nested-head span { color:var(--text-tertiary); font-size:.52rem; }
.nested-head strong { overflow:hidden; margin-top:.04rem; font-size:.59rem; text-overflow:ellipsis; white-space:nowrap; }
.mini-tag { margin-left:.2rem; padding:.05rem .2rem; border-radius:999px; background:rgba(220,38,38,.09); color:#dc2626; font-size:.48rem; }
.compact-facts { padding:.5rem; }
.description { margin:0; padding:.52rem .58rem; border-top:1px solid var(--border-light); background:rgba(220,38,38,.018); color:var(--text-secondary); font-size:.56rem; line-height:1.52; white-space:pre-wrap; }
.decision-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.42rem; padding:.5rem; border-top:1px solid var(--border-light); background:rgba(220,38,38,.016); }
.decision-card { display:grid; grid-template-columns:auto minmax(0,1fr); align-items:flex-start; gap:.38rem; min-width:0; padding:.52rem; border:1px solid rgba(220,38,38,.1); border-radius:.68rem; background:linear-gradient(180deg, rgba(220,38,38,.028), transparent 58%), var(--bg-secondary); box-shadow:0 10px 22px rgba(15,23,42,.03); }
.decision-icon { display:grid; width:1.9rem; height:1.9rem; place-items:center; border-radius:.52rem; }
.decision-grid span,.decision-grid strong,.decision-grid small { display:block; }
.decision-grid span { color:var(--text-tertiary); font-size:.5rem; text-transform:uppercase; }
.decision-grid strong { margin-top:.06rem; font-size:.55rem; }
.decision-grid small { margin-top:.05rem; color:var(--text-tertiary); font-size:.49rem; }
.report-timeline { border-top:1px solid var(--border-light); background:rgba(220,38,38,.014); }
.report-timeline summary { display:flex; align-items:center; gap:.28rem; padding:.52rem .58rem; color:#dc2626; font-size:.54rem; font-weight:780; cursor:pointer; list-style:none; }
.report-timeline summary::-webkit-details-marker { display:none; }
.report-timeline ol { display:grid; gap:.34rem; margin:0; padding:.16rem .58rem .58rem; }
.report-timeline li { display:grid; grid-template-columns:1.6rem 8.4rem minmax(0,1fr); gap:.38rem; align-items:start; color:var(--text-secondary); font-size:.52rem; }
.mini-step { display:grid; width:1.45rem; height:1.45rem; place-items:center; border-radius:999px; background:rgba(220,38,38,.1); color:#dc2626; font-size:.5rem; font-weight:800; }
.report-timeline time,.report-timeline strong,.report-timeline span,.report-timeline small { display:block; }
.report-timeline strong { color:var(--text-primary); }
.report-timeline-card { min-height:100%; }
.report-timeline span,.report-timeline small { margin-top:.03rem; color:var(--text-tertiary); }
.dispatch-top-grid { display:grid; grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr); gap:.46rem; margin-bottom:.5rem; }
.dispatch-owner { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.46rem; align-items:center; margin-bottom:0; padding:.6rem; border:1px solid rgba(220,38,38,.12); border-radius:.76rem; background:linear-gradient(180deg, rgba(220,38,38,.07), transparent), var(--bg-primary); box-shadow:0 12px 24px rgba(15,23,42,.04); }
.dispatch-owner span,.dispatch-owner strong,.dispatch-owner small { display:block; }
.dispatch-owner > div > span { color:var(--text-tertiary); font-size:.5rem; text-transform:uppercase; }
.dispatch-owner strong { margin-top:.05rem; font-size:.56rem; }
.dispatch-owner small { margin-top:.03rem; color:var(--text-tertiary); font-size:.49rem; }
.claim-history { margin-bottom:0; padding:.6rem; border:1px dashed rgba(220,38,38,.28); border-radius:.76rem; background:rgba(220,38,38,.04); }
.claim-history > span { color:var(--text-tertiary); font-size:.5rem; font-weight:760; text-transform:uppercase; }
.claim-history p { display:flex; align-items:center; justify-content:space-between; gap:.35rem; margin:.26rem 0 0; font-size:.53rem; }
.claim-history small,.claim-history em { color:var(--text-tertiary); font-size:.49rem; }
.resource-columns { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.44rem; padding:.5rem; border-top:1px solid var(--border-light); }
.resource-card { min-width:0; padding:.54rem; border:1px solid rgba(220,38,38,.1); border-radius:.68rem; background:linear-gradient(180deg, rgba(220,38,38,.025), transparent 64%), var(--bg-secondary); box-shadow:0 10px 22px rgba(15,23,42,.03); }
.resource-columns h4 { display:flex; align-items:center; gap:.24rem; margin:0 0 .34rem; color:#dc2626; font-size:.56rem; }
.resource-columns p { margin:.22rem 0 0; }
.resource-columns strong,.resource-columns span { display:block; }
.resource-columns strong { font-size:.54rem; }
.resource-columns span,.resource-columns em { color:var(--text-tertiary); font-size:.49rem; }
.assignment-list { display:grid; gap:.42rem; }
.assignment-card { display:grid; grid-template-columns:minmax(220px,1.3fr) minmax(150px,.7fr) minmax(180px,.8fr); gap:.46rem; align-items:center; padding:.58rem; border:1px solid rgba(220,38,38,.11); border-left:4px solid #dc2626; border-radius:.72rem; background:linear-gradient(180deg, rgba(220,38,38,.04), transparent), var(--bg-primary); box-shadow:0 12px 24px rgba(15,23,42,.04); }
.assignment-list strong,.assignment-list small { display:block; }
.assignment-list small { margin-top:.04rem; color:var(--text-tertiary); font-size:.49rem; }
.assignment-person { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.3rem; align-items:center; min-width:0; }
.avatar { display:grid; width:1.9rem; height:1.9rem; place-items:center; flex:0 0 1.9rem; border-radius:.48rem; background:rgba(124,58,237,.08); color:#7c3aed; font-size:.5rem; font-weight:850; }
.timeline { position:relative; display:grid; gap:.5rem; margin:0; padding:0; list-style:none; }
.timeline::before { content:""; position:absolute; top:.35rem; bottom:.3rem; left:7rem; width:2px; background:linear-gradient(180deg, rgba(220,38,38,.24), rgba(220,38,38,.08)); }
.timeline li { display:grid; grid-template-columns:5.4rem 1.3rem .72rem minmax(0,1fr); gap:.34rem; min-width:0; align-items:start; }
.event-step { display:grid; width:1.15rem; height:1.15rem; place-items:center; margin-top:.03rem; border-radius:999px; background:rgba(220,38,38,.1); color:#dc2626; font-size:.47rem; font-weight:800; }
.timeline i { position:relative; z-index:1; width:.56rem; height:.56rem; margin-top:.17rem; border:2px solid var(--bg-secondary); border-radius:50%; background:#dc2626; box-shadow:0 0 0 5px rgba(220,38,38,.11); }
.timeline time { display:flex; justify-content:flex-end; }
.timeline time > span,.timeline time { color:var(--text-tertiary); font-size:.49rem; text-align:right; }
.timeline-card { padding:.58rem .64rem; border:1px solid rgba(220,38,38,.1); border-radius:.72rem; background:linear-gradient(180deg, rgba(220,38,38,.022), transparent 54%), var(--bg-primary); box-shadow:0 10px 22px rgba(15,23,42,.03); }
.timeline strong,.timeline span,.timeline small { display:block; }
.timeline strong { font-size:.57rem; }
.incident-timeline-card { min-height:100%; }
.timeline span,.timeline small { margin-top:.03rem; color:var(--text-tertiary); font-size:.49rem; }
.empty-inline { margin:0; padding:.6rem; color:var(--text-tertiary); font-size:.55rem; text-align:center; }

/* ===== Dossier inner-section redesign ===== */
.incident-information-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.65fr) minmax(250px, .72fr);
  gap: .55rem;
  align-items: start;
}

.incident-info-column {
  display: grid;
  gap: .48rem;
  min-width: 0;
}

.info-group,
.response-progress-card,
.reporter-profile-card,
.submission-overview-card,
.dispatch-claim-card,
.claim-history-card,
.station-assignment-card,
.resource-card {
  min-width: 0;
  border: 1px solid var(--border-light);
  border-radius: .68rem;
  background: var(--bg-primary);
}

.info-group {
  overflow: hidden;
}

.info-group-head,
.section-subheading {
  display: flex;
  align-items: center;
  gap: .38rem;
}

.info-group-head {
  padding: .48rem .52rem;
  border-bottom: 1px solid var(--border-light);
  background: linear-gradient(90deg, rgba(220,38,38,.07), transparent 72%);
}

.info-group-head > div,
.section-subheading > div {
  min-width: 0;
}

.info-group-head strong,
.info-group-head small,
.section-subheading strong,
.section-subheading small {
  display: block;
}

.info-group-head strong,
.section-subheading strong {
  font-size: .58rem;
  color: var(--text-primary);
}

.info-group-head small,
.section-subheading small {
  margin-top: .03rem;
  color: var(--text-tertiary);
  font-size: .49rem;
  line-height: 1.35;
}

.info-group-icon,
.submission-icon,
.dispatch-hero-icon,
.station-assignment-icon,
.empty-state-icon,
.narrative-icon,
.timeline-summary-icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  color: #dc2626;
}

.info-group-icon,
.submission-icon,
.dispatch-hero-icon,
.station-assignment-icon {
  width: 1.9rem;
  height: 1.9rem;
  border-radius: .52rem;
  background: rgba(220,38,38,.09);
}

.info-group-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: .34rem;
  padding: .42rem;
}

.location-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.location-wide {
  grid-column: 1 / -1;
}

.command-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0,1fr));
  gap: .34rem;
  padding: .42rem;
}

.person-detail-card {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .35rem;
  align-items: center;
  min-width: 0;
  padding: .42rem;
  border: 1px solid var(--border-light);
  border-radius: .5rem;
  background: var(--bg-secondary);
}

.person-detail-avatar {
  display: grid;
  width: 2rem;
  height: 2rem;
  place-items: center;
  border-radius: .55rem;
  background: rgba(220,38,38,.09);
  color: #dc2626;
}

.person-detail-card span,
.person-detail-card strong {
  display: block;
}

.person-detail-card div > span {
  color: var(--text-tertiary);
  font-size: .49rem;
  font-weight: 720;
  text-transform: uppercase;
}

.person-detail-card strong {
  margin-top: .06rem;
  font-size: .55rem;
  line-height: 1.35;
  overflow-wrap: anywhere;
}

.response-progress-card {
  position: sticky;
  top: .1rem;
  overflow: hidden;
}

.progress-head {
  background: #dc2626;
  color: #fff;
  border-bottom-color: rgba(255,255,255,.14);
}

.progress-head .info-group-icon {
  background: rgba(255,255,255,.14);
  color: #fff;
}

.progress-head strong,
.progress-head small {
  color: #fff;
}

.progress-head small {
  opacity: .78;
}

.response-progress {
  position: relative;
  display: grid;
  gap: 0;
  margin: 0;
  padding: .42rem;
  list-style: none;
}

.response-progress::before {
  content: "";
  position: absolute;
  top: 1.15rem;
  bottom: 1.15rem;
  left: 1.31rem;
  width: 2px;
  background: var(--border-light);
}

.response-progress li {
  position: relative;
  z-index: 1;
  display: grid;
  grid-template-columns: 1.8rem minmax(0,1fr);
  gap: .34rem;
  align-items: center;
  min-width: 0;
  padding: .3rem 0;
}

.progress-marker {
  display: grid;
  width: 1.48rem;
  height: 1.48rem;
  place-items: center;
  border: 2px solid var(--border-light);
  border-radius: 50%;
  background: var(--bg-primary);
  color: var(--text-tertiary);
  font-size: .48rem;
  font-weight: 850;
}

.response-progress li.complete .progress-marker {
  border-color: #dc2626;
  background: #dc2626;
  color: #fff;
  box-shadow: 0 0 0 4px rgba(220,38,38,.1);
}

.progress-content span,
.progress-content strong {
  display: block;
}

.progress-content span {
  color: var(--text-tertiary);
  font-size: .49rem;
  font-weight: 760;
  text-transform: uppercase;
}

.progress-content strong {
  margin-top: .04rem;
  font-size: .53rem;
  line-height: 1.3;
}

.response-progress li:not(.complete) .progress-content strong {
  color: var(--text-tertiary);
}

.report-overview-grid,
.dispatch-coordination-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: .42rem;
  padding: .46rem;
}

.reporter-profile-card,
.submission-overview-card,
.dispatch-claim-card,
.claim-history-card {
  padding: .48rem;
}

.reporter-profile-head,
.submission-overview-card > header,
.dispatch-claim-card > header {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .36rem;
  align-items: center;
  min-width: 0;
}

.reporter-avatar,
.resource-item-avatar {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  border-radius: .55rem;
  background: #dc2626;
  color: #fff;
  font-weight: 850;
}

.reporter-avatar {
  width: 2.2rem;
  height: 2.2rem;
  font-size: .56rem;
}

.reporter-profile-head span,
.reporter-profile-head strong,
.reporter-profile-head small,
.submission-overview-card header span,
.submission-overview-card header strong,
.dispatch-claim-card header span,
.dispatch-claim-card header strong {
  display: block;
}

.reporter-profile-head div > span,
.submission-overview-card header div > span,
.dispatch-claim-card header div > span {
  color: var(--text-tertiary);
  font-size: .49rem;
  text-transform: uppercase;
}

.reporter-profile-head strong,
.submission-overview-card header strong,
.dispatch-claim-card header strong {
  margin-top: .04rem;
  font-size: .57rem;
  overflow-wrap: anywhere;
}

.reporter-profile-head small {
  margin-top: .04rem;
  color: #dc2626;
  font-size: .49rem;
  font-weight: 720;
}

.reporter-contact-list {
  display: grid;
  gap: .26rem;
  margin-top: .42rem;
  padding-top: .38rem;
  border-top: 1px solid var(--border-light);
}

.reporter-contact-list > div {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .28rem;
  align-items: center;
  min-width: 0;
}

.contact-icon {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border-radius: .44rem;
  background: rgba(220,38,38,.08);
  color: #dc2626;
}

.reporter-contact-list small,
.reporter-contact-list strong {
  display: block;
}

.reporter-contact-list small {
  color: var(--text-tertiary);
  font-size: .47rem;
}

.reporter-contact-list strong {
  overflow-wrap: anywhere;
  margin-top: .02rem;
  font-size: .52rem;
}

.submission-details {
  display: grid;
  grid-template-columns: repeat(2, minmax(0,1fr));
  gap: .28rem;
  margin-top: .42rem;
}

.submission-details > div {
  padding: .34rem;
  border: 1px solid var(--border-light);
  border-radius: .46rem;
  background: var(--bg-secondary);
}

.submission-details > div.risk {
  border-color: rgba(220,38,38,.3);
  background: rgba(220,38,38,.05);
}

.submission-details span,
.submission-details strong {
  display: block;
}

.submission-details span {
  color: var(--text-tertiary);
  font-size: .47rem;
  text-transform: uppercase;
}

.submission-details strong {
  margin-top: .04rem;
  font-size: .54rem;
}

.risk-banner,
.report-narrative {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .36rem;
  margin: 0 .46rem .46rem;
  padding: .44rem;
  border-radius: .55rem;
}

.risk-banner {
  border: 1px solid rgba(220,38,38,.26);
  background: rgba(220,38,38,.06);
  color: #dc2626;
}

.risk-banner > span,
.narrative-icon {
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  border-radius: .48rem;
  background: rgba(220,38,38,.1);
}

.risk-banner strong,
.risk-banner p,
.report-narrative span,
.report-narrative p {
  margin: 0;
}

.risk-banner strong,
.report-narrative div > span {
  font-size: .52rem;
  font-weight: 780;
}

.risk-banner p,
.report-narrative p {
  margin-top: .08rem;
  color: var(--text-secondary);
  font-size: .54rem;
  line-height: 1.45;
  white-space: pre-wrap;
}

.report-narrative {
  border: 1px solid var(--border-light);
  background: var(--bg-secondary);
}

.workflow-heading,
.section-subheading {
  display: flex;
  gap: .34rem;
  align-items: center;
  padding: .44rem .5rem;
  color: #dc2626;
}

.workflow-heading {
  border-top: 1px solid var(--border-light);
  border-bottom: 1px solid var(--border-light);
  background: rgba(220,38,38,.035);
}

.workflow-heading strong,
.workflow-heading small {
  display: block;
}

.workflow-heading strong {
  font-size: .54rem;
}

.workflow-heading small {
  margin-top: .03rem;
  color: var(--text-tertiary);
  font-size: .48rem;
}

.decision-card {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .32rem;
  align-items: center;
}

.decision-icon {
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  border-radius: .48rem;
}

.decision-card-success {
  border-color: rgba(22,163,74,.18) !important;
}

.report-timeline summary {
  display: grid;
  grid-template-columns: auto minmax(0,1fr) auto;
  gap: .25rem;
  align-items: center;
}

.report-timeline summary::marker {
  display: none;
}

.report-timeline ol {
  padding: .42rem .5rem .55rem;
  list-style: none;
}

.report-timeline li {
  display: grid;
  grid-template-columns: 1.55rem 6.2rem minmax(0,1fr);
  gap: .3rem;
  align-items: start;
  padding: .28rem 0;
}

.mini-step,
.event-step {
  display: grid;
  place-items: center;
  border-radius: 50%;
  background: #dc2626;
  color: #fff;
  font-size: .47rem;
  font-weight: 850;
}

.mini-step {
  width: 1.35rem;
  height: 1.35rem;
}

.timeline-card {
  min-width: 0;
  padding: .38rem .42rem;
  border: 1px solid var(--border-light);
  border-radius: .5rem;
  background: var(--bg-secondary);
}

.report-timeline-card small {
  display: flex !important;
  align-items: center;
  gap: .15rem;
}

.dispatch-coordination-grid {
  padding: 0 0 .48rem;
}

.dispatch-claim-card {
  border-color: rgba(220,38,38,.24);
  background: linear-gradient(135deg, rgba(220,38,38,.08), rgba(220,38,38,.025));
}

.dispatch-claim-time {
  display: flex;
  align-items: center;
  gap: .2rem;
  margin-top: .42rem;
  padding-top: .34rem;
  border-top: 1px solid rgba(220,38,38,.14);
  color: var(--text-secondary);
  font-size: .5rem;
}

.claim-history-card > header {
  display: flex;
  align-items: center;
  gap: .25rem;
  color: #dc2626;
}

.claim-history-card > header strong {
  font-size: .54rem;
}

.claim-events {
  display: grid;
  gap: .3rem;
  margin-top: .38rem;
}

.claim-events > div {
  display: grid;
  grid-template-columns: .7rem minmax(0,1fr);
  gap: .26rem;
  align-items: start;
}

.claim-dot {
  width: .48rem;
  height: .48rem;
  margin-top: .13rem;
  border-radius: 50%;
  background: #dc2626;
  box-shadow: 0 0 0 4px rgba(220,38,38,.09);
}

.claim-events strong,
.claim-events small {
  display: block;
}

.claim-events strong {
  font-size: .53rem;
}

.claim-events small {
  margin-top: .04rem;
  color: var(--text-tertiary);
  font-size: .48rem;
}

.inline-empty-state,
.resource-empty,
.section-empty-state {
  color: var(--text-tertiary);
}

.inline-empty-state {
  display: flex;
  align-items: center;
  gap: .25rem;
  margin-top: .4rem;
  padding: .38rem;
  border: 1px dashed var(--border-light);
  border-radius: .48rem;
  font-size: .5rem;
}

.section-subheading {
  margin: .05rem 0 .38rem;
  padding: .38rem 0;
  border-bottom: 1px solid var(--border-light);
}

.section-subheading > span {
  display: grid;
  width: 1.8rem;
  height: 1.8rem;
  place-items: center;
  flex: 0 0 auto;
  border-radius: .48rem;
  background: rgba(220,38,38,.09);
}

.station-assignment-card {
  overflow: hidden;
}

.station-assignment-head {
  display: grid;
  grid-template-columns: auto minmax(0,1fr) auto;
  gap: .36rem;
  align-items: center;
  padding: .5rem;
  border-bottom: 1px solid var(--border-light);
  background: linear-gradient(90deg, rgba(220,38,38,.06), transparent);
}

.station-assignment-head > div {
  min-width: 0;
}

.station-assignment-head span,
.station-assignment-head strong {
  display: block;
}

.station-assignment-head div > span {
  color: var(--text-tertiary);
  font-size: .48rem;
  text-transform: uppercase;
}

.station-assignment-head strong {
  margin-top: .04rem;
  overflow: hidden;
  font-size: .58rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.assignment-flow-grid {
  display: grid;
  grid-template-columns: repeat(3,minmax(0,1fr));
  gap: .34rem;
  padding: .44rem;
}

.resource-columns {
  padding: .44rem;
  background: var(--bg-secondary);
}

.resource-card {
  padding: .42rem;
}

.resource-card h4 {
  margin-bottom: .36rem;
  color: var(--text-primary);
}

.resource-card h4 > span {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border-radius: .44rem;
  background: rgba(220,38,38,.09);
  color: #dc2626;
}

.resource-items {
  display: grid;
  gap: .28rem;
}

.resource-items p {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .28rem;
  align-items: center;
  margin: 0;
  padding: .3rem;
  border: 1px solid var(--border-light);
  border-radius: .45rem;
  background: var(--bg-primary);
}

.resource-item-icon {
  display: grid;
  width: 1.65rem;
  height: 1.65rem;
  place-items: center;
  border-radius: .44rem;
  background: rgba(220,38,38,.08);
  color: #dc2626;
}

.resource-item-avatar {
  width: 1.65rem;
  height: 1.65rem;
  font-size: .43rem;
}

.resource-items strong,
.resource-items small {
  display: block;
}

.resource-items strong {
  font-size: .52rem;
}

.resource-items small {
  margin-top: .02rem;
  color: var(--text-tertiary);
  font-size: .47rem;
}

.resource-empty {
  display: grid;
  min-height: 82px;
  place-items: center;
  align-content: center;
  gap: .2rem;
  padding: .45rem;
  border: 1px dashed var(--border-light);
  border-radius: .48rem;
  background: var(--bg-secondary);
  font-size: .5rem;
  text-align: center;
}

.resource-empty svg {
  color: #dc2626;
  opacity: .72;
}

.section-empty-state {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .42rem;
  align-items: center;
  min-height: 86px;
  padding: .55rem;
  border: 1px dashed rgba(220,38,38,.24);
  border-radius: .6rem;
  background: rgba(220,38,38,.035);
}

.empty-state-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: .6rem;
  background: rgba(220,38,38,.09);
}

.section-empty-state strong,
.section-empty-state span {
  display: block;
}

.section-empty-state strong {
  color: var(--text-primary);
  font-size: .56rem;
}

.section-empty-state div > span {
  margin-top: .04rem;
  font-size: .5rem;
}

.assignment-card {
  border-left: 3px solid #dc2626 !important;
}

.operational-timeline {
  gap: .5rem;
}

.operational-timeline::before {
  left: 7.23rem;
  width: 2px;
  background: linear-gradient(#dc2626, rgba(220,38,38,.16));
}

.operational-timeline li {
  grid-template-columns: 6.45rem 1.05rem minmax(0,1fr);
  gap: .32rem;
  align-items: start;
}

.timeline-time-block {
  display: grid;
  grid-template-columns: auto minmax(0,1fr);
  gap: .24rem;
  align-items: start;
}

.event-step {
  width: 1.4rem;
  height: 1.4rem;
}

.timeline-time-block time {
  padding-top: .12rem;
  line-height: 1.35;
  text-align: right;
}

.timeline-node {
  position: relative;
  z-index: 2;
  display: grid;
  width: 1.05rem;
  height: 1.05rem;
  place-items: center;
  margin-top: .16rem;
  border: 2px solid var(--bg-secondary);
  border-radius: 50%;
  background: #dc2626;
  color: #fff;
  box-shadow: 0 0 0 4px rgba(220,38,38,.1);
}

.incident-timeline-card {
  padding: .44rem .48rem;
}

.incident-timeline-card header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: .35rem;
}

.incident-timeline-card p {
  margin: .15rem 0 0;
  color: var(--text-secondary);
  font-size: .52rem;
  line-height: 1.45;
}

.incident-timeline-card footer {
  display: flex;
  align-items: center;
  gap: .18rem;
  margin-top: .28rem;
  padding-top: .28rem;
  border-top: 1px solid var(--border-light);
  color: var(--text-tertiary);
  font-size: .48rem;
}

@media (max-width: 1080px) {
  .incident-information-layout {
    grid-template-columns: 1fr;
  }
  .response-progress-card {
    position: static;
  }
  .response-progress {
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: .28rem;
  }
  .response-progress::before { display: none; }
  .response-progress li {
    grid-template-columns: auto minmax(0,1fr);
    padding: .28rem;
    border: 1px solid var(--border-light);
    border-radius: .5rem;
  }
  .assignment-flow-grid {
    grid-template-columns: repeat(2,minmax(0,1fr));
  }
}

@media (max-width: 700px) {
  .info-group-grid,
  .location-grid,
  .command-grid,
  .report-overview-grid,
  .dispatch-coordination-grid,
  .assignment-flow-grid {
    grid-template-columns: 1fr;
  }
  .location-wide { grid-column: auto; }
  .response-progress {
    grid-template-columns: repeat(2,minmax(0,1fr));
  }
  .report-timeline li {
    grid-template-columns: 1.35rem minmax(0,1fr);
  }
  .report-timeline li > time {
    grid-column: 2;
    color: var(--text-tertiary);
  }
  .report-timeline li > .timeline-card {
    grid-column: 2;
  }
  .operational-timeline::before { left: .51rem; }
  .operational-timeline li {
    grid-template-columns: 1.05rem minmax(0,1fr);
  }
  .timeline-time-block {
    grid-column: 2;
    grid-template-columns: auto minmax(0,1fr);
    justify-content: start;
  }
  .timeline-time-block time { text-align: left; }
  .timeline-node {
    grid-column: 1;
    grid-row: 1 / 3;
  }
  .incident-timeline-card {
    grid-column: 2;
  }
}

@media (max-width: 430px) {
  .response-progress { grid-template-columns: 1fr; }
  .submission-details { grid-template-columns: 1fr; }
  .station-assignment-head {
    grid-template-columns: auto minmax(0,1fr);
  }
  .station-assignment-head > .pill {
    grid-column: 2;
    justify-self: start;
  }
}

.tone-red { background:rgba(220,38,38,.08); color:#dc2626; }
.tone-blue { background:rgba(37,99,235,.08); color:#2563eb; }
.tone-green { background:rgba(22,163,74,.08); color:#16a34a; }
.tone-orange { background:rgba(234,88,12,.08); color:#ea580c; }
.tone-purple { background:rgba(124,58,237,.08); color:#7c3aed; }
.mobile-only { display:none; }
.spinning { animation:spin .8s linear infinite; }
.compact-ui .content { padding-top:.72rem; }
.compact-ui .scope-card,.compact-ui .filter-card,.compact-ui .register-head,.compact-ui .record-row { padding-top:.42rem; padding-bottom:.42rem; }
.compact-ui .stats-grid,.compact-ui .filter-card,.compact-ui .register-card { margin-top:.4rem; }
.reduce-motion-ui *, .reduce-motion-ui *::before, .reduce-motion-ui *::after { scroll-behavior:auto !important; animation-duration:.001ms !important; animation-iteration-count:1 !important; transition-duration:.001ms !important; }
@keyframes shimmer { to { transform:translateX(100%); } }
@keyframes spin { to { transform:rotate(360deg); } }
@keyframes loading-bar { 0%{left:-35%} 100%{left:100%} }
@media (max-width:1180px) {
  .filter-primary { grid-template-columns:minmax(240px,1.3fr) repeat(2,minmax(140px,.55fr)) auto; }
  .apply-button { grid-column:auto; }
  .filter-advanced { grid-template-columns:repeat(3,minmax(0,1fr)); }
  .advanced-actions { grid-column:span 1; }
  .record-row { grid-template-columns:minmax(250px,1.3fr) minmax(145px,.7fr) minmax(160px,.8fr) minmax(190px,.9fr) auto; }
  .record-date { display:none; }
}
@media (max-width:900px) {
  .scope-card { grid-template-columns:auto minmax(0,1fr); }
  .scope-meta { grid-column:1/-1; min-width:0; }
  .stats-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .filter-primary { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .search-control { grid-column:1/-1; }
  .filter-advanced { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .record-row { grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr) auto; grid-template-areas:"identity location chevron" "station resources chevron"; }
  .record-identity { grid-area:identity; }
  .location-field { grid-area:location; }
  .station-field { grid-area:station; }
  .resource-strip { grid-area:resources; }
  .row-chevron { grid-area:chevron; align-self:center; }
  .dossier { width:min(980px,calc(100vw - 1.2rem)); }
  .dossier-shell { grid-template-columns:148px minmax(0,1fr); }
  .facts,.info-facts { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .time-grid,.timestamp-grid { grid-template-columns:repeat(3,minmax(0,1fr)); }
  .dispatch-top-grid { grid-template-columns:1fr; }
  .dossier-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .assignment-list article { grid-template-columns:1fr 1fr; }
  .assignment-list article > div:last-child { grid-column:1/-1; }
}
@media (max-width:700px) {
  .header-action { width:36px; min-width:36px; height:36px; min-height:36px; padding:0; flex:0 0 36px; }
  .header-action > span { display:none; }
  .content { padding:.65rem; }
  .register-title p { display:none; }
  .record-row { grid-template-columns:minmax(0,1fr) auto; grid-template-areas:"identity chevron" "location location" "station station" "resources resources"; gap:.36rem; }
  .record-field { display:grid; grid-template-columns:90px minmax(0,1fr); gap:.08rem .3rem; align-items:center; }
  .record-field > span { grid-row:1/3; }
  .resource-strip { padding-top:.25rem; border-top:1px solid var(--border-light); }
  .dossier-overlay { display:block; padding:0; background:var(--bg-primary); backdrop-filter:none; }
  .dossier { width:100%; height:100dvh; max-width:none; max-height:none; border:0; border-radius:0; box-shadow:none; }
  .dossier-head { grid-template-columns:auto minmax(0,1fr) auto; padding-top:max(.65rem,env(safe-area-inset-top)); padding-left:max(.58rem,env(safe-area-inset-left)); padding-right:max(.58rem,env(safe-area-inset-right)); }
  .mobile-only { display:grid; }
  .desktop-only { display:none; }
  .dossier-shell { display:flex; min-height:0; flex-direction:column; }
  .dossier-nav { flex:0 0 auto; flex-direction:row; gap:.08rem; padding:.28rem; overflow-x:auto; border-right:0; border-bottom:1px solid var(--border-light); scrollbar-width:none; }
  .dossier-nav::-webkit-scrollbar { display:none; }
  .dossier-nav button { min-height:1.9rem; flex:0 0 auto; padding:.28rem .38rem; font-size:.53rem; white-space:nowrap; }
  .dossier-nav button.active { box-shadow:inset 0 -2px 0 #dc2626; }
  .dossier-scroll { flex:1 1 auto; }
  .dossier-body { padding:.45rem; padding-bottom:max(.55rem,env(safe-area-inset-bottom)); }
  .facts,.time-grid,.info-facts,.timestamp-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
  .resource-columns { grid-template-columns:1fr; }
  .assignment-list article { grid-template-columns:1fr; }
  .assignment-list article > div:last-child { grid-column:auto; }
}
@media (max-width:520px) {
  .content { padding:.5rem; }
  .scope-card { padding:.5rem; }
  .scope-copy p { display:none; }
  .stats-grid { gap:.32rem; margin-top:.42rem; }
  .stat-card { padding:.38rem; }
  .stat-icon { width:1.8rem; height:1.8rem; }
  .stat-card strong { font-size:1.05rem; }
  .filter-card { margin-top:.42rem; padding:.38rem; }
  .filter-primary,.filter-advanced { grid-template-columns:1fr; }
  .search-control,.filter-primary > * { grid-column:1; }
  .filter-toggle,.apply-button { width:100%; }
  .advanced-actions { justify-content:space-between; }
  .pending-filter-note { white-space:normal; }
  .register-card { margin-top:.42rem; border-radius:.65rem; }
  .register-head { padding:.48rem; }
  .register-meta .refreshing-chip { display:none; }
  .record-row { padding:.5rem; }
  .pagination { align-items:flex-start; flex-direction:column; }
  .pagination > div { width:100%; justify-content:space-between; }
  .page-button span { display:none; }
  .dossier-heading p { display:none; }
  .dossier-summary { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.3rem; }
  .section-body { padding:.42rem; }
  .compact-facts { padding:.32rem; }
  .decision-grid { grid-template-columns:1fr; }
  .report-section-label { margin-left:.32rem; margin-right:.32rem; }
  .report-timeline li { grid-template-columns:1.45rem minmax(0,1fr); }
  .report-timeline li time { grid-column:2; }
  .report-timeline li .timeline-card { grid-column:2; }
  .claim-history p { align-items:flex-start; flex-direction:column; gap:.04rem; }
  .timeline::before { left:1.02rem; }
  .timeline li { grid-template-columns:.55rem minmax(0,1fr); }
  .timeline time { grid-column:2; grid-row:1; text-align:left; }
  .timeline i { grid-column:1; grid-row:1/3; }
  .timeline div { grid-column:2; }
}
@media (max-width:370px) {
  .facts,.time-grid,.info-facts,.timestamp-grid,.dossier-summary { grid-template-columns:1fr; }
  .record-field { grid-template-columns:1fr; }
  .record-field > span { grid-row:auto; }
}
@media (prefers-reduced-motion:reduce) {
  .page *, .page *::before, .page *::after { animation-duration:.001ms !important; transition-duration:.001ms !important; }
}
</style>
