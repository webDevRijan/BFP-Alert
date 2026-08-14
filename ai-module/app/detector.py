from __future__ import annotations

from dataclasses import dataclass
from time import perf_counter

import numpy as np

from .image_validation import ValidatedImage
from .model_loader import provider
from .schemas import BoundingBox, Detection, EvidenceResult


@dataclass
class PreparedEvidence:
    index: int
    filename: str
    validated: ValidatedImage


def _label_for(model_names, class_id: int) -> str:
    if isinstance(model_names, dict):
        return str(model_names.get(class_id, class_id)).lower().strip()
    return str(model_names[class_id]).lower().strip()


def analyze_images(items: list[PreparedEvidence]) -> list[EvidenceResult]:
    if not items:
        return []

    images: list[np.ndarray] = [item.validated.image for item in items]
    started = perf_counter()
    results = provider.predict(images)
    total_elapsed_ms = (perf_counter() - started) * 1000

    model = provider.ensure_loaded()
    model_names = model.names
    output: list[EvidenceResult] = []

    for position, item in enumerate(items):
        result = results[position]
        width = item.validated.width
        height = item.validated.height

        detections: list[Detection] = []
        fire_confidence = 0.0
        smoke_confidence = 0.0

        boxes = getattr(result, "boxes", None)
        if boxes is not None and len(boxes) > 0:
            xyxy = boxes.xyxy.detach().cpu().tolist()
            confidences = boxes.conf.detach().cpu().tolist()
            classes = boxes.cls.detach().cpu().tolist()

            for coords, confidence, class_value in zip(
                xyxy,
                confidences,
                classes,
            ):
                class_id = int(class_value)
                label = _label_for(model_names, class_id)

                if label not in {"fire", "smoke"}:
                    continue

                confidence = max(0.0, min(1.0, float(confidence)))
                x1, y1, x2, y2 = [float(value) for value in coords]

                bbox = BoundingBox(
                    x1=max(0.0, min(1.0, x1 / width)),
                    y1=max(0.0, min(1.0, y1 / height)),
                    x2=max(0.0, min(1.0, x2 / width)),
                    y2=max(0.0, min(1.0, y2 / height)),
                )

                detections.append(
                    Detection(
                        label=label,
                        class_id=class_id,
                        confidence=round(confidence, 4),
                        bbox=bbox,
                    )
                )

                if label == "fire":
                    fire_confidence = max(fire_confidence, confidence)
                else:
                    smoke_confidence = max(smoke_confidence, confidence)

        inference_time_ms = None
        speed = getattr(result, "speed", None)
        if isinstance(speed, dict) and speed.get("inference") is not None:
            inference_time_ms = float(speed["inference"])
        elif results:
            inference_time_ms = total_elapsed_ms / len(results)

        output.append(
            EvidenceResult(
                index=item.index,
                filename=item.filename,
                status="completed",
                width=width,
                height=height,
                fire_confidence=round(fire_confidence, 4),
                smoke_confidence=round(smoke_confidence, 4),
                max_detection_confidence=round(
                    max(fire_confidence, smoke_confidence),
                    4,
                ),
                detection_count=len(detections),
                detections=detections,
                inference_time_ms=round(inference_time_ms, 2)
                if inference_time_ms is not None
                else None,
            )
        )

    return output
