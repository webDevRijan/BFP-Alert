from dataclasses import replace
from io import BytesIO

import pytest
from fastapi.testclient import TestClient
from PIL import Image
from starlette.datastructures import UploadFile as StarletteUploadFile

from app import image_validation, main
from app.config import settings as default_settings
from app.schemas import EvidenceResult


@pytest.fixture
def client(monkeypatch):
    test_settings = replace(
        default_settings,
        require_api_key=False,
        max_file_bytes=1024 * 1024,
    )

    monkeypatch.setattr(main, "settings", test_settings)
    monkeypatch.setattr(image_validation, "settings", test_settings)

    return TestClient(main.app)


def make_jpeg() -> bytes:
    buffer = BytesIO()
    Image.new("RGB", (64, 64), color="red").save(
        buffer,
        format="JPEG",
    )
    return buffer.getvalue()


def completed_result(item) -> EvidenceResult:
    return EvidenceResult(
        index=item.index,
        filename=item.filename,
        status="completed",
        width=item.validated.width,
        height=item.validated.height,
        fire_confidence=0.75,
        smoke_confidence=0.10,
        max_detection_confidence=0.75,
        detection_count=1,
    )


def test_oversized_upload_reads_only_limit_plus_one_and_closes(
    client,
    monkeypatch,
):
    test_settings = replace(
        default_settings,
        require_api_key=False,
        max_file_bytes=128,
    )
    monkeypatch.setattr(main, "settings", test_settings)
    monkeypatch.setattr(image_validation, "settings", test_settings)

    observed_lengths = []
    original_validate = main.validate_and_decode

    def capture_validate(data, mime_type):
        observed_lengths.append(len(data))
        return original_validate(data, mime_type)

    monkeypatch.setattr(main, "validate_and_decode", capture_validate)

    closed_uploads = []
    original_close = StarletteUploadFile.close

    async def capture_close(upload):
        closed_uploads.append(upload.filename)
        await original_close(upload)

    monkeypatch.setattr(StarletteUploadFile, "close", capture_close)

    response = client.post(
        "/v1/analyze",
        files=[
            ("images", ("oversized.jpg", b"x" * 4096, "image/jpeg")),
        ],
    )

    assert response.status_code == 200
    assert observed_lengths == [129]

    evidence = response.json()["evidence"]
    assert len(evidence) == 1
    assert evidence[0]["status"] == "failed"
    assert "size limit" in evidence[0]["error_message"].lower()
    assert "oversized.jpg" in closed_uploads


def test_valid_image_reaches_inference(client, monkeypatch):
    analyzed_items = []

    def fake_analyze(items):
        analyzed_items.extend(items)
        return [completed_result(item) for item in items]

    monkeypatch.setattr(main, "analyze_images", fake_analyze)

    response = client.post(
        "/v1/analyze",
        files=[
            ("images", ("valid.jpg", make_jpeg(), "image/jpeg")),
        ],
    )

    assert response.status_code == 200
    assert len(analyzed_items) == 1
    assert analyzed_items[0].index == 0

    evidence = response.json()["evidence"]
    assert len(evidence) == 1
    assert evidence[0]["status"] == "completed"
    assert evidence[0]["width"] == 64
    assert evidence[0]["height"] == 64


def test_invalid_image_does_not_prevent_valid_image_analysis(
    client,
    monkeypatch,
):
    analyzed_items = []

    def fake_analyze(items):
        analyzed_items.extend(items)
        return [completed_result(item) for item in items]

    monkeypatch.setattr(main, "analyze_images", fake_analyze)

    response = client.post(
        "/v1/analyze",
        files=[
            ("images", ("invalid.gif", b"not-an-image", "image/gif")),
            ("images", ("valid.jpg", make_jpeg(), "image/jpeg")),
        ],
    )

    assert response.status_code == 200
    assert len(analyzed_items) == 1
    assert analyzed_items[0].index == 1

    evidence = response.json()["evidence"]
    assert len(evidence) == 2
    assert evidence[0]["index"] == 0
    assert evidence[0]["status"] == "failed"
    assert evidence[1]["index"] == 1
    assert evidence[1]["status"] == "completed"


if __name__ == "__main__":
    raise SystemExit(pytest.main([__file__, "-v"]))
