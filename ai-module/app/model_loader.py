from __future__ import annotations

import threading
from pathlib import Path
from typing import Any

from .config import settings


class ModelNotConfiguredError(RuntimeError):
    pass


class ModelLoadError(RuntimeError):
    pass


class ModelClassError(RuntimeError):
    pass


class ModelProvider:
    def __init__(self) -> None:
        self._model: Any | None = None
        self._lock = threading.RLock()
        self._load_error: str | None = None

    @property
    def is_loaded(self) -> bool:
        return self._model is not None

    @property
    def load_error(self) -> str | None:
        return self._load_error

    def ensure_loaded(self):
        if self._model is not None:
            return self._model

        with self._lock:
            if self._model is not None:
                return self._model

            model_path = Path(settings.model_path)

            if not model_path.is_file():
                raise ModelNotConfiguredError(
                    f"Model weights are missing at {model_path}. "
                    "Run: python scripts/download_model.py"
                )

            try:
                # Imported lazily so health/configuration tests can run even
                # before Ultralytics is installed.
                from ultralytics import YOLO

                model = YOLO(str(model_path))
            except ModelNotConfiguredError:
                raise
            except Exception as exc:
                self._load_error = str(exc)
                raise ModelLoadError(
                    "The YOLO fire/smoke model could not be loaded."
                ) from exc

            names = model.names
            if isinstance(names, dict):
                labels = {str(value).lower().strip() for value in names.values()}
            else:
                labels = {str(value).lower().strip() for value in names}

            if "fire" not in labels or "smoke" not in labels:
                raise ModelClassError(
                    "The configured model must contain both fire and smoke classes."
                )

            self._model = model
            self._load_error = None
            return self._model

    def predict(self, images: list):
        model = self.ensure_loaded()

        # Ultralytics/PyTorch model inference is protected by a lock because
        # this small local service may receive concurrent Laravel requests.
        with self._lock:
            return model.predict(
                source=images,
                conf=settings.confidence_threshold,
                iou=settings.iou_threshold,
                imgsz=settings.image_size,
                device=settings.device,
                verbose=False,
            )


provider = ModelProvider()
