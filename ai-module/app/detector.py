from __future__ import annotations

from dataclasses import dataclass
from time import perf_counter

import numpy as np
import cv2

from .config import settings
from .image_validation import ValidatedImage
from .model_loader import provider
from .schemas import BoundingBox, Detection, EvidenceResult


@dataclass
class PreparedEvidence:
    index: int
    filename: str
    validated: ValidatedImage


def _letterbox(
    image: np.ndarray,
) -> tuple[np.ndarray, tuple[int, int]]:
    height, width = image.shape[:2]
    target = settings.image_size

    ratio = min(target / height, target / width)

    new_width = max(round(width * ratio), 1)
    new_height = max(round(height * ratio), 1)

    resized = cv2.resize(
        image,
        (new_width, new_height),
        interpolation=cv2.INTER_LINEAR,
    )

    dw = target - new_width
    dh = target - new_height

    left = round(dw / 2 - 0.1)
    right = round(dw / 2 + 0.1)
    top = round(dh / 2 - 0.1)
    bottom = round(dh / 2 + 0.1)

    padded = np.full(
        (target, target, 3),
        114,
        dtype=np.uint8,
    )

    padded[
        top:top + new_height,
        left:left + new_width,
    ] = resized

    return padded, (left, top)


def _prepare_batch(
    images: list[np.ndarray],
) -> tuple[np.ndarray, list[tuple[int, int]]]:
    tensors = []
    transformations = []

    for image in images:
        padded, padding = _letterbox(image)

        tensor = padded.transpose(2, 0, 1)
        tensor = np.ascontiguousarray(tensor, dtype=np.float32) / 255.0

        tensors.append(tensor)
        transformations.append(padding)

    return np.stack(tensors, axis=0), transformations


def _box_iou(
    box: np.ndarray,
    boxes: np.ndarray,
) -> np.ndarray:
    xx1 = np.maximum(box[0], boxes[:, 0])
    yy1 = np.maximum(box[1], boxes[:, 1])
    xx2 = np.minimum(box[2], boxes[:, 2])
    yy2 = np.minimum(box[3], boxes[:, 3])

    intersection = (
        np.maximum(xx2 - xx1, 0)
        * np.maximum(yy2 - yy1, 0)
    )

    area_box = (
        (box[2] - box[0])
        * (box[3] - box[1])
    )

    areas = (
        (boxes[:, 2] - boxes[:, 0])
        * (boxes[:, 3] - boxes[:, 1])
    )

    union = area_box + areas - intersection

    return np.divide(
        intersection,
        union,
        out=np.zeros_like(intersection, dtype=np.float32),
        where=union > 0,
    )


def _nms(
    boxes: np.ndarray,
    scores: np.ndarray,
    class_ids: np.ndarray,
) -> np.ndarray:
    max_det = 300
    max_nms = 30000
    max_wh = 7680

    if len(boxes) == 0:
        return np.empty((0,), dtype=np.int64)

    if len(boxes) > max_nms:
        candidates = np.argsort(-scores, kind="stable")[:max_nms]
        boxes = boxes[candidates]
        scores = scores[candidates]
        class_ids = class_ids[candidates]
    else:
        candidates = np.arange(len(boxes))

    offset_boxes = boxes + class_ids[:, None] * max_wh

    order = np.argsort(-scores, kind="stable")
    kept = []

    while order.size:
        current = order[0]
        kept.append(current)

        if len(kept) >= max_det or order.size == 1:
            break

        remaining = order[1:]

        overlaps = _box_iou(
            offset_boxes[current],
            offset_boxes[remaining],
        )

        order = remaining[
            overlaps <= settings.iou_threshold
        ]

    return candidates[np.asarray(kept, dtype=np.int64)]


def _decode_predictions(
    prediction: np.ndarray,
) -> list[tuple[np.ndarray, float, int]]:
    if prediction.ndim != 3 or prediction.shape[0] != 1:
        raise RuntimeError(
            f"Unexpected ONNX output shape: {prediction.shape}"
        )

    if prediction.shape[1] != 6:
        raise RuntimeError(
            f"Expected six output channels, received {prediction.shape[1]}."
        )

    candidates = prediction[0].T

    scores_by_class = candidates[:, 4:6]
    class_ids = np.argmax(scores_by_class, axis=1)
    confidences = np.max(scores_by_class, axis=1)

    mask = confidences > settings.confidence_threshold

    if not np.any(mask):
        return []

    candidates = candidates[mask]
    class_ids = class_ids[mask]
    confidences = confidences[mask]

    centers = candidates[:, :2]
    sizes = candidates[:, 2:4]

    boxes = np.empty((len(candidates), 4), dtype=np.float32)

    boxes[:, 0] = centers[:, 0] - sizes[:, 0] / 2
    boxes[:, 1] = centers[:, 1] - sizes[:, 1] / 2
    boxes[:, 2] = centers[:, 0] + sizes[:, 0] / 2
    boxes[:, 3] = centers[:, 1] + sizes[:, 1] / 2

    keep = _nms(boxes, confidences, class_ids)

    return [
        (
            boxes[index],
            float(confidences[index]),
            int(class_ids[index]),
        )
        for index in keep
    ]


def _scale_boxes(
    boxes: np.ndarray,
    padding: tuple[int, int],
    original_shape: tuple[int, int],
) -> np.ndarray:
    height, width = original_shape
    target = settings.image_size

    gain = min(target / height, target / width)

    new_height = max(round(height * gain), 1)
    new_width = max(round(width * gain), 1)

    gain_y = new_height / height
    gain_x = new_width / width

    scaled = boxes.astype(np.float32, copy=True)

    pad_x, pad_y = padding

    scaled[:, [0, 2]] -= pad_x
    scaled[:, [1, 3]] -= pad_y

    scaled[:, [0, 2]] /= gain_x
    scaled[:, [1, 3]] /= gain_y

    scaled[:, [0, 2]] = np.clip(scaled[:, [0, 2]], 0, width)
    scaled[:, [1, 3]] = np.clip(scaled[:, [1, 3]], 0, height)

    return scaled


def analyze_images(
    items: list[PreparedEvidence],
) -> list[EvidenceResult]:
    if not items:
        return []

    provider.ensure_loaded()
    model_names = provider.names

    output: list[EvidenceResult] = []

    for item in items:
        width = item.validated.width
        height = item.validated.height

        detections: list[Detection] = []
        fire_confidence = 0.0
        smoke_confidence = 0.0

        batch, transformations = _prepare_batch(
            [item.validated.image]
        )

        started = perf_counter()
        prediction = provider.predict(batch)
        inference_time_ms = (perf_counter() - started) * 1000

        decoded = _decode_predictions(prediction)
        padding = transformations[0]

        if decoded:
            raw_boxes = np.stack(
                [entry[0] for entry in decoded],
                axis=0,
            )

            scaled_boxes = _scale_boxes(
                raw_boxes,
                padding,
                (height, width),
            )

            for entry, scaled_coords in zip(decoded, scaled_boxes):
                confidence = entry[1]
                class_id = entry[2]

                label = str(
                    model_names.get(class_id, class_id)
                ).lower().strip()

                if label not in {"fire", "smoke"}:
                    continue

                confidence = max(0.0, min(1.0, confidence))

                x1, y1, x2, y2 = scaled_coords.tolist()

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
                    fire_confidence = max(
                        fire_confidence,
                        confidence,
                    )
                else:
                    smoke_confidence = max(
                        smoke_confidence,
                        confidence,
                    )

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
                inference_time_ms=round(inference_time_ms, 2),
            )
        )

    return output
