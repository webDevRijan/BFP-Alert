from __future__ import annotations

from .schemas import EvidenceResult, OverallResult

PRIORITIES = ["low", "medium", "high", "critical"]


def _priority_index(value: str) -> int:
    try:
        return PRIORITIES.index(value)
    except ValueError:
        return 1


def _at_least(current: str, minimum: str) -> str:
    return PRIORITIES[max(_priority_index(current), _priority_index(minimum))]


def summarize(
    evidence: list[EvidenceResult],
    reported_severity: str,
    people_at_risk: bool,
) -> OverallResult:
    completed = [item for item in evidence if item.status == "completed"]

    if not completed:
        return OverallResult(
            visual_confidence=0,
            fire_confidence=0,
            smoke_confidence=0,
            suggested_priority="low",
            positive_evidence_count=0,
            reasons=["No image evidence was successfully analyzed."],
            summary="No compatible image produced a usable AI assessment.",
        )

    fire = max((item.fire_confidence for item in completed), default=0)
    smoke = max((item.smoke_confidence for item in completed), default=0)

    # Sprint 1 intentionally keeps this score understandable:
    # visual confidence = strongest relevant model detection confidence.
    # It is not presented as a calibrated probability that an incident exists.
    visual = max(fire, smoke)

    positive = sum(
        1
        for item in completed
        if max(item.fire_confidence, item.smoke_confidence) >= 0.25
    )

    if fire >= 0.80:
        priority = "critical"
    elif visual >= 0.65:
        priority = "high"
    elif visual >= 0.35:
        priority = "medium"
    else:
        priority = "low"

    reasons: list[str] = []

    if fire >= 0.25:
        reasons.append(
            f"Visible flame detection reached {round(fire * 100)}% confidence."
        )
    if smoke >= 0.25:
        reasons.append(
            f"Smoke detection reached {round(smoke * 100)}% confidence."
        )

    if positive > 1:
        reasons.append(
            f"{positive} submitted images contained supporting fire/smoke detections."
        )

    if people_at_risk:
        priority = _at_least(priority, "high")
        reasons.append(
            "The reporter indicated that people may be at risk; BFP should review urgently."
        )

    normalized_severity = reported_severity if reported_severity in PRIORITIES else "medium"
    if normalized_severity == "critical":
        priority = _at_least(priority, "high")
        reasons.append(
            "The citizen/external source reported critical severity."
        )
    elif normalized_severity == "high":
        priority = _at_least(priority, "medium")
        reasons.append(
            "The citizen/external source reported high severity."
        )

    if not reasons:
        reasons.append(
            "No fire or smoke detection exceeded the evidence threshold; BFP verification is still required."
        )

    if fire >= 0.25 and smoke >= 0.25:
        summary = (
            "The submitted visual evidence contains both flame and smoke "
            "signals. This supports faster BFP review but does not verify the incident."
        )
    elif fire >= 0.25:
        summary = (
            "The submitted visual evidence contains a flame signal. "
            "BFP personnel must independently verify the report."
        )
    elif smoke >= 0.25:
        summary = (
            "The submitted visual evidence contains a smoke signal. "
            "Smoke alone does not confirm an active fire."
        )
    else:
        summary = (
            "The model did not find a strong fire or smoke signal in the "
            "submitted images. This does not prove that no incident exists."
        )

    return OverallResult(
        visual_confidence=round(visual, 4),
        fire_confidence=round(fire, 4),
        smoke_confidence=round(smoke, 4),
        suggested_priority=priority,
        positive_evidence_count=positive,
        reasons=reasons,
        summary=summary,
    )
