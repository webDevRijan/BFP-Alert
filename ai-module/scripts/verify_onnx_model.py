from __future__ import annotations

import hashlib
from pathlib import Path

MODEL_PATH = (
    Path(__file__).resolve().parents[1]
    / "models"
    / "fire_smoke_yolov8n.onnx"
)

EXPECTED_SHA256 = (
    "e0b56eacbd9afbe38d8502bd0de139531ce9b32b11c0573d0425a791e9bc1153"
)


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def main() -> None:
    if not MODEL_PATH.is_file():
        raise SystemExit(f"ONNX model not found: {MODEL_PATH}")

    actual = sha256(MODEL_PATH)

    if actual.lower() != EXPECTED_SHA256:
        raise SystemExit(
            "ONNX model checksum mismatch.\n"
            f"Expected: {EXPECTED_SHA256}\n"
            f"Actual:   {actual}"
        )

    print(f"Model: {MODEL_PATH.name}")
    print(f"SHA256: {actual}")
    print("ONNX model checksum verified.")


if __name__ == "__main__":
    main()
