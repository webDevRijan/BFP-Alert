from __future__ import annotations

import threading
from pathlib import Path
from typing import Any

import onnxruntime as ort

from .config import settings


class ModelNotConfiguredError(RuntimeError):
    pass


class ModelLoadError(RuntimeError):
    pass


class ModelClassError(RuntimeError):
    pass


class ModelProvider:
    def __init__(self) -> None:
        self._model: ort.InferenceSession | None = None
        self._lock = threading.RLock()
        self._load_error: str | None = None
        self._model_names: dict[int, str] = {}

    @property
    def is_loaded(self) -> bool:
        return self._model is not None

    @property
    def load_error(self) -> str | None:
        return self._load_error

    @property
    def names(self) -> dict[int, str]:
        return self._model_names.copy()

    def ensure_loaded(self) -> ort.InferenceSession:
        if self._model is not None:
            return self._model

        with self._lock:
            if self._model is not None:
                return self._model

            model_path = Path(settings.model_path)

            if not model_path.is_file():
                raise ModelNotConfiguredError(
                    f"ONNX model is missing at {model_path}. "
                    "Configure AI_MODEL_PATH to the ONNX model file."
                )

            try:
                session = ort.InferenceSession(
                    str(model_path),
                    providers=["CPUExecutionProvider"],
                )

                metadata = session.get_modelmeta().custom_metadata_map
                names_value = metadata.get("names")

                if not names_value:
                    raise ModelClassError(
                        "The ONNX model is missing its class-name metadata."
                    )

                import ast

                names_data = ast.literal_eval(names_value)

                if isinstance(names_data, dict):
                    names = {
                        int(key): str(value).lower().strip()
                        for key, value in names_data.items()
                    }
                elif isinstance(names_data, (list, tuple)):
                    names = {
                        index: str(value).lower().strip()
                        for index, value in enumerate(names_data)
                    }
                else:
                    raise ModelClassError(
                        "The ONNX model contains invalid class-name metadata."
                    )

                labels = set(names.values())

                if "fire" not in labels or "smoke" not in labels:
                    raise ModelClassError(
                        "The configured model must contain both fire and smoke classes."
                    )

                inputs = session.get_inputs()
                outputs = session.get_outputs()

                if len(inputs) != 1 or len(outputs) != 1:
                    raise ModelLoadError(
                        "The ONNX model must have exactly one input and one output."
                    )

                self._model_names = names
                self._model = session
                self._load_error = None

                return self._model

            except (ModelClassError, ModelLoadError):
                raise
            except Exception as exc:
                self._load_error = str(exc)
                raise ModelLoadError(
                    "The ONNX fire/smoke model could not be loaded."
                ) from exc

    def predict(self, batch: Any) -> Any:
        session = self.ensure_loaded()

        with self._lock:
            input_name = session.get_inputs()[0].name
            output_name = session.get_outputs()[0].name

            return session.run(
                [output_name],
                {input_name: batch},
            )[0]


provider = ModelProvider()
