from __future__ import annotations

from dataclasses import dataclass

import cv2
import numpy as np

from .config import settings

ALLOWED_MIME_TYPES = {
    "image/jpeg",
    "image/png",
    "image/webp",
}


class ImageValidationError(ValueError):
    pass


@dataclass
class ValidatedImage:
    image: np.ndarray
    width: int
    height: int


def validate_and_decode(data: bytes, mime_type: str | None) -> ValidatedImage:
    if mime_type not in ALLOWED_MIME_TYPES:
        raise ImageValidationError(
            "Only JPEG, PNG, and WebP evidence can be analyzed in Sprint 1."
        )

    if not data:
        raise ImageValidationError("The uploaded evidence file is empty.")

    if len(data) > settings.max_file_bytes:
        raise ImageValidationError(
            "The uploaded image exceeds the AI service size limit."
        )

    array = np.frombuffer(data, dtype=np.uint8)
    image = cv2.imdecode(array, cv2.IMREAD_COLOR)

    if image is None or image.size == 0:
        raise ImageValidationError(
            "The uploaded file could not be decoded as an image."
        )

    height, width = image.shape[:2]
    megapixels = (width * height) / 1_000_000

    if width < 16 or height < 16:
        raise ImageValidationError("The image is too small to analyze.")

    if megapixels > settings.max_megapixels:
        raise ImageValidationError(
            f"The image exceeds the {settings.max_megapixels:g} MP safety limit."
        )

    return ValidatedImage(
        image=image,
        width=int(width),
        height=int(height),
    )
