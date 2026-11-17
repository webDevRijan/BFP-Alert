<?php

namespace App\Services;

use App\Events\OperationsIncidentUpdated;
use App\Events\OperationsReportUpdated;
use App\Events\PublicIncidentUpdated;
use App\Models\Incident;
use App\Models\IncidentAssignment;
use App\Models\IncidentStationAssignment;
use App\Models\IncidentStatusHistory;
use App\Models\Report;
use App\Models\ReportMedia;
use App\Models\ReportStatusHistory;
use App\Models\Station;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReportWorkflowService
{
    public function __construct(
        private readonly SecurityLogService $securityLogService,
        private readonly UserNotificationService $notifications,
        private readonly RealtimeService $realtime,
        private readonly AiAssessmentService $aiAssessments,
        private readonly ReportLocationGeocoder $locationGeocoder,
    ) {}

    public function create(
        Request $request,
        array $data,
        ?User $reporter = null,
        bool $draft = false,
        ?User $actor = null,
    ): Report {
        $actor ??= $reporter;

        $source = $data['source'] ?? ($reporter ? 'citizen' : 'guest');
        $stationId = null;

        if ($actor?->isMunicipalBfpAdministrator()) {
            $allowedExternalSources = [
                '911',
                'station_call',
                'radio',
                'walk_in',
                'barangay_official',
                'agency',
                'bfp_manual',
            ];

            abort_unless(
                in_array($source, $allowedExternalSources, true),
                403,
                'Municipal administrators can only create external reports.',
            );

            $station = $actor->station_id !== null
                ? Station::query()->find($actor->station_id)
                : null;

            if (! $station || ! $actor->canManageStation($station->id)) {
                throw ValidationException::withMessages([
                    'station_id' => [
                        'Your account must be assigned to a valid fire station before encoding external reports.',
                    ],
                ]);
            }

            $stationId = $station->id;
        }

        $report = DB::transaction(function () use (
            $request,
            $data,
            $reporter,
            $draft,
            $actor,
            $source,
            $stationId,
        ) {
            $status = $draft ? Report::STATUS_DRAFT : Report::STATUS_PENDING;
            $type = $data['incident_type'] ?? 'fire';

            $report = Report::query()->create([
                'reference_number' => $this->reference('RPT'),
                'reporter_user_id' => $reporter?->id,
                'source' => $source,
                'station_id' => $stationId,
                'reporter_name' => $reporter?->name ?? ($data['reporter_name'] ?? null),
                'reporter_phone' => $reporter?->phone ?? ($data['reporter_phone'] ?? null),
                'reporter_email' => $reporter?->email ?? ($data['reporter_email'] ?? null),
                'title' => filled($data['title'] ?? null)
                    ? $data['title']
                    : $this->titleForType($type),
                'incident_type' => $type,
                'description' => $data['description'] ?? null,
                'severity_reported' => $data['severity_reported'] ?? 'medium',
                'people_at_risk' => $data['people_at_risk'] ?? false,
                'people_at_risk_details' => $data['people_at_risk_details'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'province' => $data['province'] ?? 'Oriental Mindoro',
                'municipality_city' => $data['municipality_city'] ?? null,
                'municipality_psgc_code' => $data['municipality_psgc_code'] ?? null,
                'address' => $data['address'] ?? null,
                'barangay' => $data['barangay'] ?? null,
                'barangay_psgc_code' => $data['barangay_psgc_code'] ?? null,
                'landmark' => $data['landmark'] ?? null,
                'location_source' => isset($data['latitude'], $data['longitude']) ? 'gps' : 'administrative_area',
                'location_accuracy' => isset($data['latitude'], $data['longitude']) ? 'exact' : 'unconfirmed',
                'geocoding_status' => isset($data['latitude'], $data['longitude']) ? 'not_needed' : 'pending',
                'verification_status' => $status,
                'submitted_at' => $draft ? null : now(),
                'original_reported_at' => $data['original_reported_at'] ?? now(),
                'client_submission_id' => $data['client_submission_id'] ?? null,
                'offline_created_at' => $data['offline_created_at'] ?? null,
                'synced_at' => filled($data['offline_created_at'] ?? null) ? now() : null,
                'ip_address' => $request->ip(),
            ]);

            $this->storeMedia($report, $request->file('media', []));

            ReportStatusHistory::query()->create([
                'report_id' => $report->id,
                'status' => $status,
                'title' => $draft ? 'Draft saved' : 'Report submitted',
                'description' => $draft
                    ? 'The report is saved privately and has not been sent to BFP.'
                    : (filled($data['offline_created_at'] ?? null)
                        ? 'An offline report was synchronized and received by BFP-Alert. It is waiting for BFP review.'
                        : 'The report was received by BFP-Alert and is waiting for BFP review.'),
                'changed_by' => $actor?->id,
                'occurred_at' => now(),
            ]);

            return $report;
        });

        if (! $draft) {
            $report = $this->locationGeocoder->resolve($report);
        }

        $this->securityLogService->audit(
            $request,
            scope: 'reporting',
            action: $draft ? 'report_draft_saved' : 'report_submitted',
            description: ($actor?->email ?? 'Guest').' created report '.$report->reference_number.'.',
            actor: $actor,
            auditable: $report,
            metadata: [
                'reference_number' => $report->reference_number,
                'source' => $report->source,
                'incident_type' => $report->incident_type,
                'status' => $report->verification_status,
            ],
        );

        if (! $draft) {
            $this->realtime->dispatch(new OperationsReportUpdated($report, 'created'));

            $this->notifications->notifyOperationalUsers(
                'report.new_for_review',
                'New incident report',
                "{$report->reference_number}: {$report->title}",
                ['report_id' => $report->id, 'url' => "/admin/reports/{$report->id}"],
            );

            if ($reporter) {
                $this->notifications->create(
                    $reporter,
                    'report.submitted',
                    'Report submitted',
                    "{$report->reference_number} was received and is pending BFP verification.",
                    ['report_id' => $report->id, 'url' => "/citizen/my-reports/{$report->id}"],
                );
            }

            $this->queueAiSafely(
                $report->fresh(['media']),
                $actor,
                false,
                'report_submitted',
            );
        }

        return $report->fresh($this->relations());
    }

    public function updateCitizenReport(Request $request, Report $report, array $data, User $user): Report
    {
        if ($report->reporter_user_id !== $user->id) {
            abort(403);
        }

        $newImageEvidence = collect($request->file('media', []))
            ->contains(fn ($file) => $file
                && str_starts_with(
                    (string) $file->getMimeType(),
                    'image/'
                )
            );
        if (! $report->isEditableByCitizen()) {
            throw ValidationException::withMessages(['report' => ['This report can no longer be edited.']]);
        }

        DB::transaction(function () use ($request, $report, $data, $user) {
            $report->update([
                'title' => $data['title'] ?? $report->title,
                'incident_type' => $data['incident_type'] ?? $report->incident_type,
                'description' => $data['description'] ?? $report->description,
                'severity_reported' => $data['severity_reported'] ?? $report->severity_reported,
                'people_at_risk' => $data['people_at_risk'] ?? $report->people_at_risk,
                'people_at_risk_details' => $data['people_at_risk_details'] ?? $report->people_at_risk_details,
                'latitude' => $data['latitude'] ?? $report->latitude,
                'longitude' => $data['longitude'] ?? $report->longitude,
                'province' => $data['province'] ?? $report->province,
                'municipality_city' => $data['municipality_city'] ?? $report->municipality_city,
                'municipality_psgc_code' => $data['municipality_psgc_code'] ?? $report->municipality_psgc_code,
                'address' => $data['address'] ?? $report->address,
                'barangay' => $data['barangay'] ?? $report->barangay,
                'barangay_psgc_code' => $data['barangay_psgc_code'] ?? $report->barangay_psgc_code,
                'landmark' => $data['landmark'] ?? $report->landmark,
                'location_source' => isset($data['latitude'], $data['longitude']) ? 'gps' : $report->location_source,
                'location_accuracy' => isset($data['latitude'], $data['longitude']) ? 'exact' : $report->location_accuracy,
                'geocoding_status' => isset($data['latitude'], $data['longitude']) ? 'not_needed' : $report->geocoding_status,
                'additional_information' => $data['additional_information'] ?? $report->additional_information,
            ]);

            $this->storeMedia($report, $request->file('media', []));

            if ($report->verification_status === Report::STATUS_NEEDS_INFORMATION) {
                $report->update([
                    'verification_status' => Report::STATUS_PENDING,
                    'information_request' => null,
                    'submitted_at' => now(),
                ]);

                ReportStatusHistory::query()->create([
                    'report_id' => $report->id,
                    'status' => Report::STATUS_PENDING,
                    'title' => 'Additional information submitted',
                    'description' => 'The citizen responded to BFP and returned the report to the review queue.',
                    'changed_by' => $user->id,
                    'occurred_at' => now(),
                ]);
            }
        });

        $report->refresh();
        if ($report->verification_status !== Report::STATUS_DRAFT
            && ($report->latitude === null || $report->longitude === null)) {
            $report = $this->locationGeocoder->resolve($report);
        }

        $this->securityLogService->audit(
            $request,
            scope: 'reporting',
            action: 'report_updated_by_citizen',
            description: "{$user->email} updated {$report->reference_number}.",
            actor: $user,
            auditable: $report,
        );

        if ($report->verification_status !== Report::STATUS_DRAFT) {
            $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'updated'));

            if ($newImageEvidence) {
                $this->queueAiSafely(
                    $report->fresh(['media']),
                    $user,
                    false,
                    'new_image_evidence',
                );
            }
        }

        return $report->fresh($this->relations());
    }

    public function submitDraft(Request $request, Report $report, User $user): Report
    {
        if ($report->reporter_user_id !== $user->id) {
            abort(403);
        }
        if ($report->verification_status !== Report::STATUS_DRAFT) {
            throw ValidationException::withMessages(['report' => ['Only draft reports can be submitted.']]);
        }

        $missing = [];
        if (! filled($report->description) || mb_strlen(trim((string) $report->description)) < 10) {
            $missing[] = 'description';
        }
        $hasCoordinates = $report->latitude !== null && $report->longitude !== null;
        $hasAdministrativeArea = filled($report->municipality_city) && filled($report->barangay);
        $hasWrittenLocation = filled($report->address) || filled($report->landmark);
        if (! $hasCoordinates && ! $hasAdministrativeArea && ! $hasWrittenLocation) {
            $missing[] = 'location';
        }
        if (! filled($report->incident_type)) {
            $missing[] = 'incident type';
        }
        if (! filled($report->severity_reported)) {
            $missing[] = 'severity';
        }
        if ($missing) {
            throw ValidationException::withMessages([
                'report' => ['Complete the '.implode(', ', $missing).' before submitting the draft.'],
            ]);
        }

        $report->update(['verification_status' => Report::STATUS_PENDING, 'submitted_at' => now()]);
        $report = $this->locationGeocoder->resolve($report);
        ReportStatusHistory::query()->create([
            'report_id' => $report->id,
            'status' => Report::STATUS_PENDING,
            'title' => 'Report submitted',
            'description' => 'The draft was submitted to BFP for verification.',
            'changed_by' => $user->id,
            'occurred_at' => now(),
        ]);

        $this->securityLogService->audit($request, scope: 'reporting', action: 'report_draft_submitted', description: "{$user->email} submitted {$report->reference_number}.", actor: $user, auditable: $report);
        $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'submitted'));
        $this->notifications->notifyOperationalUsers('report.new_for_review', 'New incident report', "{$report->reference_number}: {$report->title}", ['report_id' => $report->id, 'url' => "/admin/reports/{$report->id}"]);
        $this->notifications->create($user, 'report.submitted', 'Report submitted', "{$report->reference_number} is now pending BFP verification.", ['report_id' => $report->id, 'url' => "/citizen/my-reports/{$report->id}"]);

        $this->queueAiSafely(
            $report->fresh(['media']),
            $user,
            false,
            'draft_submitted',
        );

        return $report->fresh($this->relations());
    }

    public function startReview(Request $request, Report $report, User $actor): Report
    {
        abort_unless($actor->canVerifyReports(), 403);

        DB::transaction(function () use ($report, $actor) {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $this->ensureReviewable($locked);

            $ownedByAnother = $locked->hasActiveReviewClaim()
                && (int) $locked->reviewed_by !== (int) $actor->id;
            if ($ownedByAnother) {
                throw ValidationException::withMessages([
                    'report' => ['Another Provincial Operations Administrator currently owns this review.'],
                ]);
            }

            $snapshot = $this->actorSnapshot($actor, 'review');
            $locked->update(array_merge([
                'verification_status' => Report::STATUS_UNDER_REVIEW,
                'reviewed_by' => $actor->id,
                'reviewed_at' => $locked->reviewed_at ?? now(),
                'review_claimed_at' => now(),
                'review_claim_expires_at' => now()->addMinutes((int) config('bfp_alert.review_claim_minutes', 15)),
            ], $snapshot));

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id, 'status' => Report::STATUS_UNDER_REVIEW,
                'title' => 'Review claimed', 'description' => 'A Provincial Operations Administrator claimed the report for verification.',
                'changed_by' => $actor->id, 'metadata' => $this->historySnapshot($actor), 'occurred_at' => now(),
            ]);
        });

        $fresh = $report->fresh($this->relations());
        $this->auditReviewAction($request, $actor, $fresh, 'report_review_claimed');
        $this->realtime->dispatch(new OperationsReportUpdated($fresh, 'review_claimed'));
        if ($fresh->reporter) {
            $this->notifications->create($fresh->reporter, 'report.reviewing', 'BFP is reviewing your report', "{$fresh->reference_number} is now under review.", ['report_id' => $fresh->id, 'url' => "/citizen/my-reports/{$fresh->id}"]);
        }

        return $fresh;
    }

    public function releaseReview(Request $request, Report $report, User $actor): Report
    {
        abort_unless($actor->canVerifyReports(), 403);

        abort_unless(
            $report->reviewClaimIsOwnedBy($actor) || $actor->isProvincialBfpAdministrator(),
            403
        );
        $report->update([
            'verification_status' => Report::STATUS_PENDING, 'reviewed_by' => null,
            'review_claimed_at' => null, 'review_claim_expires_at' => null,
            'review_name_snapshot' => null, 'review_role_snapshot' => null, 'review_position_snapshot' => null,
            'review_station_id_snapshot' => null,
        ]);
        ReportStatusHistory::query()->create(['report_id' => $report->id, 'status' => Report::STATUS_PENDING, 'title' => 'Review released', 'description' => 'The report returned to the provincial verification queue.', 'changed_by' => $actor->id, 'metadata' => $this->historySnapshot($actor), 'occurred_at' => now()]);
        $this->auditReviewAction($request, $actor, $report, 'report_review_released');
        $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'review_released'));

        return $report->fresh($this->relations());
    }

    public function takeOverReview(Request $request, Report $report, User $actor, string $reason): Report
    {
        abort_unless($actor->isProvincialBfpAdministrator(), 403);
        $previous = $report->reviewed_by;
        DB::transaction(function () use ($report, $actor, $reason, $previous) {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);
            $this->ensureReviewable($locked);
            $locked->update(array_merge([
                'verification_status' => Report::STATUS_UNDER_REVIEW, 'reviewed_by' => $actor->id,
                'reviewed_at' => now(), 'review_claimed_at' => now(),
                'review_claim_expires_at' => now()->addMinutes((int) config('bfp_alert.review_claim_minutes', 15)),
            ], $this->actorSnapshot($actor, 'review')));
            ReportStatusHistory::query()->create(['report_id' => $locked->id, 'status' => Report::STATUS_UNDER_REVIEW, 'title' => 'Review taken over by provincial supervisor', 'description' => $reason, 'changed_by' => $actor->id, 'metadata' => array_merge($this->historySnapshot($actor), ['previous_owner_id' => $previous]), 'occurred_at' => now()]);
        });
        $this->auditReviewAction($request, $actor, $report, 'report_review_taken_over', ['reason' => $reason, 'previous_owner_id' => $previous]);
        $fresh = $report->fresh($this->relations());
        $this->realtime->dispatch(new OperationsReportUpdated($fresh, 'review_taken_over'));

        return $fresh;
    }

    public function requestInformation(Request $request, Report $report, User $actor, string $message): Report
    {
        $this->ensureReviewable($report);
        $this->ensureReviewOwner($report, $actor);
        $report->update(array_merge(['verification_status' => Report::STATUS_NEEDS_INFORMATION, 'reviewed_by' => $actor->id, 'reviewed_at' => $report->reviewed_at ?? now(), 'information_request' => $message, 'review_claim_expires_at' => null], $this->decisionFields($actor, 'information_requested')));
        ReportStatusHistory::query()->create(['report_id' => $report->id, 'status' => Report::STATUS_NEEDS_INFORMATION, 'title' => 'More information requested', 'description' => $message, 'changed_by' => $actor->id, 'metadata' => $this->historySnapshot($actor), 'occurred_at' => now()]);
        $this->auditReviewAction($request, $actor, $report, 'report_information_requested');
        $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'needs_information'));
        if ($report->reporter) {
            $this->notifications->create($report->reporter, 'report.needs_information', 'BFP needs more information', $message, ['report_id' => $report->id, 'url' => "/citizen/my-reports/{$report->id}"]);
        }

        return $report->fresh($this->relations());
    }

    public function reject(Request $request, Report $report, User $actor, string $reason): Report
    {
        $this->ensureReviewable($report);
        $this->ensureReviewOwner($report, $actor);
        $report->update(array_merge(['verification_status' => Report::STATUS_REJECTED, 'reviewed_by' => $actor->id, 'reviewed_at' => $report->reviewed_at ?? now(), 'rejection_reason' => $reason, 'review_claim_expires_at' => null], $this->decisionFields($actor, 'rejected')));
        ReportStatusHistory::query()->create(['report_id' => $report->id, 'status' => Report::STATUS_REJECTED, 'title' => 'Report rejected', 'description' => $reason, 'changed_by' => $actor->id, 'metadata' => $this->historySnapshot($actor), 'occurred_at' => now()]);
        $this->auditReviewAction($request, $actor, $report, 'report_rejected', ['reason' => $reason]);
        $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'rejected'));
        if ($report->reporter) {
            $this->notifications->create($report->reporter, 'report.rejected', 'Report not verified', $reason, ['report_id' => $report->id, 'url' => "/citizen/my-reports/{$report->id}"]);
        }

        return $report->fresh($this->relations());
    }

    public function verifyAndCreateIncident(Request $request, Report $report, User $actor, array $data): Incident
    {
        abort_unless($actor->canVerifyReports(), 403);

        $this->ensureReviewable($report);
        $this->ensureReviewOwner($report, $actor);

        $incident = DB::transaction(function () use ($report, $actor, $data) {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            $this->ensureReviewable($locked);
            $this->ensureReviewOwner($locked, $actor);

            $incident = Incident::query()->create([
                'incident_number' => $this->reference('INC'),
                'title' => $data['title'] ?? $locked->title,
                'incident_type' => $locked->incident_type,
                'priority' => $data['priority'] ?? $this->priorityFromSeverity($locked->severity_reported),
                'severity' => $data['severity'] ?? $locked->severity_reported,
                'latitude' => $locked->latitude,
                'longitude' => $locked->longitude,
                'address' => $locked->address,
                'barangay' => $locked->barangay,
                'landmark' => $locked->landmark,
                'status' => Incident::STATUS_VERIFIED,
                'station_id' => null,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verifier_name_snapshot' => $actor->name,
                'verifier_role_snapshot' => $actor->role,
                'verifier_position_snapshot' => $actor->position,
                'verifier_station_id_snapshot' => $actor->station_id,
            ]);

            // Update the original report after successfully creating the incident.
            $locked->update(array_merge([
                'verification_status' => Report::STATUS_VERIFIED,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'reviewed_by' => $locked->reviewed_by ?? $actor->id,
                'reviewed_at' => $locked->reviewed_at ?? now(),
                'review_claim_expires_at' => null,
                'incident_id' => $incident->id,
                'is_primary' => true,
            ], $this->decisionFields($actor, 'verified')));

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'status' => Report::STATUS_VERIFIED,
                'title' => 'Verified by BFP',
                'description' => "BFP verified the report and created {$incident->incident_number}.",
                'changed_by' => $actor->id,
                'metadata' => $this->historySnapshot($actor),
                'occurred_at' => now(),
            ]);

            IncidentStatusHistory::query()->create([
                'incident_id' => $incident->id,
                'status' => Incident::STATUS_VERIFIED,
                'title' => 'Incident verified',
                'description' => "Official incident {$incident->incident_number} was created from {$locked->reference_number}.",
                'changed_by' => $actor->id,
                'metadata' => $this->historySnapshot($actor),
                'occurred_at' => now(),
            ]);

            return $incident;
        });

        $this->auditReviewAction(
            $request,
            $actor,
            $report,
            'report_verified',
            [
                'incident_id' => $incident->id,
                'incident_number' => $incident->incident_number,
            ],
        );

        $report->refresh();

        $this->realtime->dispatch(new OperationsReportUpdated($report, 'verified'));
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident, 'created'));
        $this->realtime->dispatch(new PublicIncidentUpdated($incident));

        if ($report->reporter) {
            $this->notifications->create(
                $report->reporter,
                'report.verified',
                'Report verified by BFP',
                "{$report->reference_number} is now linked to {$incident->incident_number}.",
                [
                    'report_id' => $report->id,
                    'incident_id' => $incident->id,
                    'url' => "/citizen/incident/{$incident->id}",
                ],
            );
        }

        return $incident->fresh([
            'station',
            'commander',
            'reports.media',
            'assignments.personnel',
            'statusHistory.actor',
        ]);
    }

    public function attachToIncident(Request $request, Report $report, Incident $incident, User $actor, ?Report $duplicateOf = null): Report
    {
        $this->ensureReviewable($report);
        $this->ensureReviewOwner($report, $actor);
        if (in_array($incident->status, [Incident::STATUS_RESOLVED, Incident::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages(['incident_id' => ['A report cannot be merged into a closed incident.']]);
        }

        $report->update(array_merge(['verification_status' => Report::STATUS_DUPLICATE, 'verified_by' => $actor->id, 'verified_at' => now(), 'reviewed_by' => $report->reviewed_by ?? $actor->id, 'reviewed_at' => $report->reviewed_at ?? now(), 'incident_id' => $incident->id, 'duplicate_of_report_id' => $duplicateOf?->id, 'is_primary' => false, 'review_claim_expires_at' => null], $this->decisionFields($actor, 'duplicate')));
        ReportStatusHistory::query()->create(['report_id' => $report->id, 'status' => Report::STATUS_DUPLICATE, 'title' => 'Matched to existing incident', 'description' => "BFP linked this report to {$incident->incident_number}.", 'changed_by' => $actor->id, 'metadata' => $this->historySnapshot($actor), 'occurred_at' => now()]);
        IncidentStatusHistory::query()->create(['incident_id' => $incident->id, 'status' => $incident->status, 'title' => 'Additional report linked', 'description' => "{$report->reference_number} was merged into this incident.", 'changed_by' => $actor->id, 'metadata' => array_merge($this->historySnapshot($actor), ['report_id' => $report->id]), 'occurred_at' => now()]);
        $this->auditReviewAction($request, $actor, $report, 'report_merged', ['incident_id' => $incident->id]);
        $this->realtime->dispatch(new OperationsReportUpdated($report->fresh(), 'merged'));
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident->fresh(), 'report_attached'));
        if ($report->reporter) {
            $this->notifications->create($report->reporter, 'report.merged', 'Report matched to an existing incident', "{$report->reference_number} was linked to {$incident->incident_number}.", ['report_id' => $report->id, 'incident_id' => $incident->id, 'url' => "/citizen/incident/{$incident->id}"]);
        }

        return $report->fresh($this->relations());
    }

    public function verifyExternalReport(Request $request, Report $report, User $actor, array $data): Incident
    {
        abort_unless($actor->isMunicipalBfpAdministrator() || $actor->canVerifyReports(), 403);

        if ($actor->isMunicipalBfpAdministrator()) {
            abort_unless($actor->station_id !== null && $actor->canManageStation($actor->station_id), 403);
            $allowedExternalSources = [
                '911',
                'station_call',
                'radio',
                'walk_in',
                'barangay_official',
                'agency',
                'bfp_manual',
            ];

            if (! in_array($report->source, $allowedExternalSources, true)) {
                abort(403, 'Municipal administrators can only verify external reports.');
            }
            if ($report->verification_status === Report::STATUS_DRAFT) {
                throw ValidationException::withMessages(['report' => ['Only active reports can be verified.']]);
            }
            if (! in_array($report->verification_status, [Report::STATUS_PENDING, Report::STATUS_UNDER_REVIEW, Report::STATUS_NEEDS_INFORMATION], true)) {
                throw ValidationException::withMessages(['report' => ['This report is no longer available for verification.']]);
            }
        } else {
            $this->ensureReviewable($report);
            $this->ensureReviewOwner($report, $actor);
        }

        $incident = DB::transaction(function () use ($report, $actor, $data) {
            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            if ($actor->isMunicipalBfpAdministrator()) {
                // Confirm that the municipal administrator has a valid station assignment.
                abort_unless(
                    $actor->station_id !== null
                        && $actor->canManageStation($actor->station_id),
                    403,
                    'You are not assigned to a valid fire station.',
                );

                // Municipal administrators can only verify external reports.
                $allowedExternalSources = [
                    '911',
                    'station_call',
                    'radio',
                    'walk_in',
                    'barangay_official',
                    'agency',
                    'bfp_manual',
                ];

                abort_unless(
                    in_array($locked->source, $allowedExternalSources, true),
                    403,
                    'Municipal administrators can only verify external reports.',
                );

                // The report must belong to the administrator's assigned station.
                abort_unless(
                    $locked->station_id !== null
                        && (int) $locked->station_id === (int) $actor->station_id,
                    403,
                    'Municipal administrators can only verify external reports assigned to their own station.',
                );

                // Check the report's status after locking it.
                $this->ensureReviewable($locked);

                // Always dispatch to the municipal administrator's own station.
                $stationId = (int) $actor->station_id;
            } else {
                // Preserve the existing provincial verification workflow.
                $this->ensureReviewOwner($locked, $actor);

                $stationId = $actor->station_id ?? $locked->station_id ?? null;
            }

            if ($stationId === null) {
                throw ValidationException::withMessages([
                    'station_id' => [
                        'This municipal administrator is not assigned to a fire station.',
                    ],
                ]);
            }

            $incident = Incident::query()->create([
                'incident_number' => $this->reference('INC'),
                'title' => $data['title'] ?? $locked->title,
                'incident_type' => $locked->incident_type,
                'priority' => $data['priority'] ?? $this->priorityFromSeverity($locked->severity_reported),
                'severity' => $data['severity'] ?? $locked->severity_reported,
                'latitude' => $locked->latitude,
                'longitude' => $locked->longitude,
                'address' => $locked->address,
                'barangay' => $locked->barangay,
                'landmark' => $locked->landmark,
                'status' => Incident::STATUS_ASSIGNED,
                'station_id' => $stationId,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verifier_name_snapshot' => $actor->name,
                'verifier_role_snapshot' => $actor->role,
                'verifier_position_snapshot' => $actor->position,
                'verifier_station_id_snapshot' => $actor->station_id,
            ]);

            $locked->update(array_merge([
                'verification_status' => Report::STATUS_VERIFIED,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'reviewed_by' => $locked->reviewed_by ?? $actor->id,
                'reviewed_at' => $locked->reviewed_at ?? now(),
                'review_claimed_at' => $locked->review_claimed_at ?? now(),
                'review_claim_expires_at' => null,
                'review_name_snapshot' => $actor->name,
                'review_role_snapshot' => $actor->role,
                'review_position_snapshot' => $actor->position,
                'review_station_id_snapshot' => $actor->station_id,
                'incident_id' => $incident->id,
                'is_primary' => true,
            ], $this->decisionFields($actor, 'verified')));

            IncidentStationAssignment::query()->updateOrCreate(
                ['incident_id' => $incident->id, 'station_id' => $stationId],
                [
                    'assigned_by' => $actor->id,
                    'assignment_type' => 'primary',
                    'status' => 'accepted',
                    'assigned_at' => now(),
                    'accepted_at' => now(),
                    'accepted_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ],
            );

            $stationPersonnel = User::query()
                ->where('station_id', $stationId)
                ->where('role', Roles::BFP_PERSONNEL)
                ->where('is_active', true)
                ->get();

            foreach ($stationPersonnel as $person) {
                IncidentAssignment::query()->updateOrCreate(
                    ['incident_id' => $incident->id, 'user_id' => $person->id, 'released_at' => null],
                    [
                        'station_id' => $stationId,
                        'assigned_by' => $actor->id,
                        'role_on_incident' => 'Response Team',
                        'status' => 'assigned',
                        'assigned_at' => now(),
                        'notes' => 'Auto-assigned because the municipal administrator verified this incident by phone.',
                    ],
                );

                $person->update(['availability_status' => 'assigned']);
                $this->notifications->create(
                    $person,
                    'incident.assigned',
                    'New incident assignment',
                    "You were automatically assigned to {$incident->incident_number}: {$incident->title}.",
                    ['incident_id' => $incident->id, 'url' => "/admin/incidents/{$incident->id}"],
                );
            }

            ReportStatusHistory::query()->create([
                'report_id' => $locked->id,
                'status' => Report::STATUS_VERIFIED,
                'title' => $actor->isMunicipalBfpAdministrator() ? 'Verified by municipal administrator' : 'Verified by BFP',
                'description' => $actor->isMunicipalBfpAdministrator()
                    ? "Municipal BFP verified the phone report and created {$incident->incident_number}."
                    : "BFP verified the report and created {$incident->incident_number}.",
                'changed_by' => $actor->id,
                'metadata' => $this->historySnapshot($actor),
                'occurred_at' => now(),
            ]);

            IncidentStatusHistory::query()->create([
                'incident_id' => $incident->id,
                'status' => Incident::STATUS_ASSIGNED,
                'title' => 'External report verified and station dispatched',
                'description' => $actor->isMunicipalBfpAdministrator()
                    ? 'Municipal BFP verified the external report and dispatched the primary station.'
                    : "Official incident {$incident->incident_number} was created from {$locked->reference_number}.",
                'changed_by' => $actor->id,
                'metadata' => $this->historySnapshot($actor),
                'occurred_at' => now(),
            ]);

            return $incident;
        });

        $this->auditReviewAction($request, $actor, $report, 'report_verified_external', ['incident_id' => $incident->id, 'incident_number' => $incident->incident_number]);
        $report->refresh();
        $this->realtime->dispatch(new OperationsReportUpdated($report, 'verified'));
        $this->realtime->dispatch(new OperationsIncidentUpdated($incident, 'created'));
        $this->realtime->dispatch(new PublicIncidentUpdated($incident));

        if ($report->reporter) {
            $this->notifications->create($report->reporter, 'report.verified', 'Report verified by BFP', "{$report->reference_number} is now linked to {$incident->incident_number}.", ['report_id' => $report->id, 'incident_id' => $incident->id, 'url' => "/citizen/incident/{$incident->id}"]);
        }

        return $incident->fresh(['station', 'commander', 'reports.media', 'assignments.personnel', 'statusHistory.actor', 'stationAssignments.station']);
    }

    public function duplicateSuggestions(Report $report): array
    {
        if ($report->latitude === null || $report->longitude === null) {
            return [];
        }

        return Incident::query()->active()->whereNotNull('latitude')->whereNotNull('longitude')->latest('verified_at')->limit(100)->get()
            ->map(function (Incident $incident) use ($report) {
                $distance = GeoService::distanceKm((float) $report->latitude, (float) $report->longitude, (float) $incident->latitude, (float) $incident->longitude);

                return ['id' => $incident->id, 'incident_number' => $incident->incident_number, 'title' => $incident->title, 'status' => $incident->status, 'barangay' => $incident->barangay, 'incident_type' => $incident->incident_type, 'distance_km' => round($distance, 2), 'verified_at' => $incident->verified_at?->toISOString()];
            })
            ->filter(fn ($item) => $item['distance_km'] <= 2 && $item['incident_type'] === $report->incident_type)
            ->sortBy('distance_km')->take(8)->values()->all();
    }

    public function deleteDraft(Request $request, Report $report, User $user): void
    {
        if ($report->reporter_user_id !== $user->id) {
            abort(403);
        }
        if ($report->verification_status !== Report::STATUS_DRAFT) {
            throw ValidationException::withMessages(['report' => ['Only draft reports can be deleted.']]);
        }
        $mediaStorage = app(ReportMediaStorage::class);
        foreach ($report->media as $media) {
            $disk = $mediaStorage->diskFor($media->path);

            if ($disk !== null) {
                Storage::disk($disk)->delete($media->path);
            }
        }
        $this->securityLogService->audit($request, scope: 'reporting', action: 'report_draft_deleted', description: "{$user->email} deleted draft {$report->reference_number}.", actor: $user, auditable: $report);
        $report->delete();
    }

    private function storeMedia(Report $report, array $files): void
    {
        $disk = app(ReportMediaStorage::class)->writeDisk();

        foreach ($files as $file) {
            if (! $file) {
                continue;
            }

            $path = $file->store('report-media', $disk);

            if (! $path) {
                throw new \RuntimeException(
                    'Failed to store report evidence.'
                );
            }

            $mime = $file->getMimeType();

            ReportMedia::query()->create([
                'report_id' => $report->id,
                'media_type' => str_starts_with((string) $mime, 'video/') ? 'video' : 'image',
                'path' => $path,
                'mime_type' => $mime,
                'size_bytes' => $file->getSize(),
                'original_name' => $file->getClientOriginalName(),
            ]);
        }
    }

    private function reference(string $prefix): string
    {
        do {
            $ref = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            $exists = $prefix === 'INC' ? Incident::query()->where('incident_number', $ref)->exists() : Report::query()->where('reference_number', $ref)->exists();
        } while ($exists);

        return $ref;
    }

    private function titleForType(string $type): string
    {
        return match ($type) {
            'smoke' => 'Smoke report','chemical' => 'Chemical incident report','other' => 'Emergency report',default => 'Fire incident report'
        };
    }

    public function priorityFromSeverity(string $severity): string
    {
        return in_array($severity, ['low', 'medium', 'high', 'critical'], true) ? $severity : 'medium';
    }

    private function ensureReviewable(Report $report): void
    {
        if (! in_array($report->verification_status, [Report::STATUS_PENDING, Report::STATUS_UNDER_REVIEW, Report::STATUS_NEEDS_INFORMATION], true)) {
            throw ValidationException::withMessages(['report' => ['This report is no longer available for verification.']]);
        }
    }

    private function ensureReviewOwner(Report $report, User $actor): void
    {
        abort_unless($actor->canVerifyReports(), 403);

        if (! $report->reviewClaimIsOwnedBy($actor)) {
            throw ValidationException::withMessages([
                'report' => ['Claim this report before making a verification decision.'],
            ]);
        }
    }

    private function actorSnapshot(User $actor, string $prefix): array
    {
        return [
            "{$prefix}_name_snapshot" => $actor->name,
            "{$prefix}_role_snapshot" => $actor->role,
            "{$prefix}_position_snapshot" => $actor->position,
            "{$prefix}_station_id_snapshot" => $actor->station_id,
        ];
    }

    private function decisionFields(User $actor, string $action): array
    {
        return array_merge([
            'decision_by' => $actor->id, 'decision_action' => $action, 'decision_at' => now(),
        ], $this->actorSnapshot($actor, 'decision'));
    }

    private function historySnapshot(User $actor): array
    {
        return ['actor_name' => $actor->name, 'actor_role' => $actor->role, 'actor_role_label' => $actor->role_label, 'actor_position' => $actor->position, 'actor_rank' => $actor->rank, 'actor_station_id' => $actor->station_id];
    }

    private function auditReviewAction(Request $request, User $actor, Report $report, string $action, array $metadata = []): void
    {
        $this->securityLogService->audit($request, scope: 'operations', action: $action, description: "{$actor->email} performed {$action} on {$report->reference_number}.", actor: $actor, auditable: $report, metadata: $metadata);
    }

    private function queueAiSafely(
        Report $report,
        ?User $requestedBy,
        bool $force,
        string $trigger,
    ): void {
        try {
            $this->aiAssessments->queueForReport(
                $report,
                $requestedBy,
                $force,
                $trigger,
            );
        } catch (Throwable $error) {
            // Emergency reporting must never fail because the optional AI
            // assistance subsystem is unavailable or not yet migrated.
            report($error);
        }
    }

    private function relations(): array
    {
        return [
            'media',
            'reviewer',
            'verifier',
            'decisionMaker',
            'statusHistory.actor',
            'currentAiAssessment',
        ];
    }
}
