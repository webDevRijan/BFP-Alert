from __future__ import annotations

import hashlib
from pathlib import Path

from ultralytics import YOLO

EXPECTED_SHA256 = "b91633799ceb052c814b4f8b77a37efc9a40f002d528df97d74463585fa4f28f"
ROOT = Path(__file__).resolve().parents[1]
MODEL = ROOT / "models" / "fire_smoke_yolov8n.pt"


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def main() -> None:
    if not MODEL.is_file():
        raise SystemExit(
            f"Model not found: {MODEL}\n"
            "Run: python scripts\\download_model.py"
        )

    actual = sha256(MODEL)
    if actual.lower() != EXPECTED_SHA256.lower():
        raise SystemExit(
            f"Unexpected SHA256.\nExpected: {EXPECTED_SHA256}\nActual: {actual}"
        )

    model = YOLO(str(MODEL))
    names = model.names
    labels = {
        str(value).lower().strip()
        for value in (names.values() if isinstance(names, dict) else names)
    }

    if "fire" not in labels or "smoke" not in labels:
        raise SystemExit(
            f"Unexpected model classes: {sorted(labels)}. "
            "Both fire and smoke are required."
        )

    print("Model is valid.")
    print(f"Classes: {sorted(labels)}")
    print(f"SHA256: {actual}")


if __name__ == "__main__":
    main()
