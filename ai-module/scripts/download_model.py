from __future__ import annotations

import hashlib
import shutil
from pathlib import Path

from huggingface_hub import hf_hub_download

REPO_ID = "rabahdev/fire-smoke-yolov8n"
FILENAME = "best.pt"
EXPECTED_SHA256 = "b91633799ceb052c814b4f8b77a37efc9a40f002d528df97d74463585fa4f28f"

ROOT = Path(__file__).resolve().parents[1]
DESTINATION = ROOT / "models" / "fire_smoke_yolov8n.pt"


def sha256(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def main() -> None:
    print(f"Downloading {REPO_ID}/{FILENAME} ...")
    cached = Path(
        hf_hub_download(
            repo_id=REPO_ID,
            filename=FILENAME,
        )
    )

    actual = sha256(cached)
    if actual.lower() != EXPECTED_SHA256.lower():
        raise SystemExit(
            "Checksum mismatch. The downloaded model does not match the "
            "published Sprint 1 checkpoint.\n"
            f"Expected: {EXPECTED_SHA256}\n"
            f"Actual:   {actual}"
        )

    DESTINATION.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy2(cached, DESTINATION)

    print(f"Saved: {DESTINATION}")
    print(f"SHA256: {actual}")
    print("Model download verified.")


if __name__ == "__main__":
    main()
