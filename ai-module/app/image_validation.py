from __future__ import annotations

from dataclasses import dataclass
from io import BytesIO
import warnings

import numpy as np
from PIL import Image, UnidentifiedImageError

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

    try:
        with warnings.catch_warnings():
            warnings.simplefilter("error", Image.DecompressionBombWarning)

            with Image.open(BytesIO(data)) as source:
                if source.format not in {"JPEG", "PNG", "WEBP"}:
                    raise ImageValidationError(
                        "The uploaded file format does not match the supported image formats."
                    )

                width, height = source.size
                megapixels = (width * height) / 1_000_000

                if width < 16 or height < 16:
                    raise ImageValidationError(
                        "The image is too small to analyze."
                    )

                if megapixels > settings.max_megapixels:
                    raise ImageValidationError(
                        f"The image exceeds the {settings.max_megapixels:g} MP safety limit."
                    )

                source.load()
                image = np.asarray(source.convert("RGB"), dtype=np.uint8)

    except ImageValidationError:
        raise
    except (
        UnidentifiedImageError,
        OSError,
        ValueError,
        Image.DecompressionBombError,
        Image.DecompressionBombWarning,
    ) as exc:
        raise ImageValidationError(
            "The uploaded file could not be decoded as a valid image."
        ) from exc

    if image.size == 0:
        raise ImageValidationError(
            "The uploaded file could not be decoded as an image."
        )

    return ValidatedImage(
        image=image,
        width=int(width),
        height=int(height),
    )
