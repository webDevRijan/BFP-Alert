<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $isOperational = (bool) $viewer?->isBfpOperationalUser();
        $canSeeReporter = $viewer
            && ($isOperational || $viewer->id === $this->reporter_user_id);

        return [
            'id' => $this->id,
            'reference_number' => $this->reference_number,
            'source' => $this->source,
            'title' => $this->title,
            'incident_type' => $this->incident_type,
            'description' => $this->description,
            'severity_reported' => $this->severity_reported,
            'people_at_risk' => $this->people_at_risk,
            'people_at_risk_details' => $this->people_at_risk_details,

            'location' => [
                'latitude' => $this->latitude,
                'longitude' => $this->longitude,
                'province' => $this->province,
                'municipality_city' => $this->municipality_city,
                'municipality_psgc_code' => $this->municipality_psgc_code,
                'address' => $this->address,
                'barangay' => $this->barangay,
                'barangay_psgc_code' => $this->barangay_psgc_code,
                'landmark' => $this->landmark,
                'source' => $this->location_source,
                'accuracy' => $this->location_accuracy,
                'requires_bfp_confirmation' => $this->location_accuracy !== 'exact',
                'geocoding_status' => $this->geocoding_status,
                'geocoding_provider' => $isOperational ? $this->geocoding_provider : null,
                'geocoded_at' => $this->geocoded_at?->toISOString(),
            ],

            'verification_status' => $this->verification_status,
            'information_request' => $this->information_request,
            'additional_information' => $this->additional_information,
            'rejection_reason' => $this->rejection_reason,

            'submitted_at' => $this->submitted_at?->toISOString(),
            'original_reported_at' => $this->original_reported_at?->toISOString(),
            'offline_created_at' => $this->offline_created_at?->toISOString(),
            'synced_at' => $this->synced_at?->toISOString(),
            'received_from_offline_queue' => $this->offline_created_at !== null,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'verified_at' => $this->verified_at?->toISOString(),
            'decision_at' => $this->decision_at?->toISOString(),

            'incident_id' => $this->incident_id,
            'is_primary' => $this->is_primary,
            'duplicate_of_report_id' => $this->duplicate_of_report_id,

            'reporter' => $canSeeReporter
                ? [
                    'user_id' => $this->reporter_user_id,
                    'name' => $this->reporter_name,
                    'phone' => $this->reporter_phone,
                    'email' => $this->reporter_email,
                ]
                : null,

            'reviewer' => $isOperational && ($this->review_name_snapshot || $this->reviewer)
                    ? [
                        'id'=>$this->reviewed_by,'name'=>$this->review_name_snapshot ?: $this->reviewer?->name,
                        'role'=>$this->review_role_snapshot ?: $this->reviewer?->role,
                        'role_label'=>\App\Support\Roles::label($this->review_role_snapshot ?: $this->reviewer?->role),
                        'position'=>$this->review_position_snapshot ?: $this->reviewer?->position,
                        'station_id'=>$this->review_station_id_snapshot,
                    ]
                    : null,

            'verifier' => $this->whenLoaded('verifier', fn () =>
                $this->verifier
                    ? ['id' => $this->verifier->id, 'name' => $this->verifier->name]
                    : null
            ),

            'decision' => $isOperational ? [
                'action'=>$this->decision_action,
                'at'=>$this->decision_at?->toISOString(),
                'actor'=>$this->decision_name_snapshot || $this->decisionMaker ? [
                    'id'=>$this->decision_by,
                    'name'=>$this->decision_name_snapshot ?: $this->decisionMaker?->name,
                    'role'=>$this->decision_role_snapshot ?: $this->decisionMaker?->role,
                    'role_label'=>\App\Support\Roles::label($this->decision_role_snapshot ?: $this->decisionMaker?->role),
                    'position'=>$this->decision_position_snapshot ?: $this->decisionMaker?->position,
                    'station_id'=>$this->decision_station_id_snapshot,
                ] : null,
            ] : null,

            'review_claim' => $isOperational ? [
                'active'=>$this->hasActiveReviewClaim(),
                'claimed_at'=>$this->review_claimed_at?->toISOString(),
                'expires_at'=>$this->review_claim_expires_at?->toISOString(),
                'owned_by_viewer'=>$viewer ? $this->reviewClaimIsOwnedBy($viewer) : false,
            ] : null,

            'capabilities' => $isOperational ? [
                'can_claim'=>(bool)$viewer?->canVerifyReports() && !$this->hasActiveReviewClaim()
                    && in_array($this->verification_status,[\App\Models\Report::STATUS_PENDING,\App\Models\Report::STATUS_UNDER_REVIEW,\App\Models\Report::STATUS_NEEDS_INFORMATION],true),
                'can_decide'=>(bool)$viewer?->canVerifyReports() && $this->reviewClaimIsOwnedBy($viewer),
                'can_release'=>$viewer ? ($this->reviewClaimIsOwnedBy($viewer) || $viewer->isProvincialBfpAdministrator()) : false,
                'can_take_over'=>(bool)$viewer?->isProvincialBfpAdministrator() && $this->hasActiveReviewClaim()
                    && (int)$this->reviewed_by !== (int)$viewer->id,
            ] : null,

            'media' => $this->whenLoaded('media', fn () =>
                $this->media->map(fn ($item) => [
                    'id' => $item->id,
                    'type' => $item->media_type,
                    'endpoint' => '/report-media/'.$item->id,
                    'mime_type' => $item->mime_type,
                    'size_bytes' => $item->size_bytes,
                ])->values()
            ),

            'status_history' => $this->whenLoaded('statusHistory', fn () =>
                $this->statusHistory->map(fn ($event) => [
                    'id' => $event->id,
                    'status' => $event->status,
                    'title' => $event->title,
                    'description' => $event->description,
                    'occurred_at' => $event->occurred_at?->toISOString(),
                    'actor' => $isOperational ? [
                        'id'=>$event->changed_by,
                        'name'=>$event->metadata['actor_name'] ?? $event->actor?->name,
                        'role'=>$event->metadata['actor_role'] ?? $event->actor?->role,
                        'role_label'=>$event->metadata['actor_role_label'] ?? ($event->actor ? \App\Support\Roles::label($event->actor->role) : null),
                        'position'=>$event->metadata['actor_position'] ?? $event->actor?->position,
                        'rank'=>$event->metadata['actor_rank'] ?? $event->actor?->rank,
                        'station_id'=>$event->metadata['actor_station_id'] ?? $event->actor?->station_id,
                    ] : null,
                ])->values()
            ),

            // AI internals are deliberately restricted to BFP operational users.
            // Citizens only receive the safe timeline event after a successful
            // analysis; they do not receive raw confidence scores here.
            'ai_assessment' => $this->when(
                $isOperational && $this->relationLoaded('currentAiAssessment'),
                fn () => $this->currentAiAssessment
                    ? (new ReportAiAssessmentResource(
                        $this->currentAiAssessment
                    ))->resolve($request)
                    : null
            ),
        ];
    }
}
