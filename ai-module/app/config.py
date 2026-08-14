from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path

from dotenv import load_dotenv

MODULE_ROOT = Path(__file__).resolve().parents[1]
load_dotenv(MODULE_ROOT / ".env")


def _bool(name: str, default: bool) -> bool:
    raw = os.getenv(name)
    if raw is None:
        return default
    return raw.strip().lower() in {"1", "true", "yes", "on"}


@dataclass(frozen=True)
class Settings:
    api_key: str = os.getenv("BFP_AI_API_KEY", "")
    model_path: Path = MODULE_ROOT / os.getenv(
        "AI_MODEL_PATH",
        "models/fire_smoke_yolov8n.pt",
    )
    model_name: str = os.getenv(
        "AI_MODEL_NAME",
        "rabahdev/fire-smoke-yolov8n",
    )
    model_version: str = os.getenv("AI_MODEL_VERSION", "best.pt")
    model_source: str = os.getenv(
        "AI_MODEL_SOURCE",
        "https://huggingface.co/rabahdev/fire-smoke-yolov8n",
    )
    model_license: str = os.getenv("AI_MODEL_LICENSE", "AGPL-3.0")

    confidence_threshold: float = float(
        os.getenv("AI_CONFIDENCE_THRESHOLD", "0.15")
    )
    iou_threshold: float = float(os.getenv("AI_IOU_THRESHOLD", "0.45"))
    image_size: int = int(os.getenv("AI_IMAGE_SIZE", "640"))
    device: str = os.getenv("AI_DEVICE", "cpu")

    max_images: int = int(os.getenv("AI_MAX_IMAGES", "5"))
    max_file_bytes: int = int(
        os.getenv("AI_MAX_FILE_BYTES", str(25 * 1024 * 1024))
    )
    max_megapixels: float = float(os.getenv("AI_MAX_MEGAPIXELS", "30"))
    require_api_key: bool = _bool("AI_REQUIRE_API_KEY", True)


settings = Settings()
