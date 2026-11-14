from __future__ import annotations

import secrets
from typing import Annotated

from fastapi import (
    Depends,
    FastAPI,
    File,
    Form,
    Header,
    HTTPException,
    UploadFile,
)
from starlette.concurrency import run_in_threadpool

from .confidence import summarize
from .config import settings
from .detector import PreparedEvidence, analyze_images
from .image_validation import ImageValidationError, validate_and_decode
from .model_loader import (
    ModelClassError,
    ModelLoadError,
    ModelNotConfiguredError,
    provider,
)
from .schemas import AnalysisResponse, EvidenceResult, HealthResponse, ModelInfo

app = FastAPI(
    title="BFP-Alert AI Incident Assessment",
    version="1.0.0",
    description=(
        "Internal fire/smoke visual-assessment service. "
        "AI supports BFP review; it never verifies or dispatches an incident."
    ),
)


def require_api_key(
    x_bfp_ai_key: Annotated[str | None, Header()] = None,
) -> None:
    if not settings.require_api_key:
        return

    if not settings.api_key:
        raise HTTPException(
            status_code=503,
            detail={
                "code": "api_key_not_configured",
                "message": "BFP_AI_API_KEY is not configured on the AI service.",
            },
        )

    if not x_bfp_ai_key or not secrets.compare_digest(
        x_bfp_ai_key,
        settings.api_key,
    ):
        raise HTTPException(
            status_code=401,
            detail={
                "code": "invalid_api_key",
                "message": "The AI service key is invalid.",
            },
        )


@app.get("/health", response_model=HealthResponse)
async def health() -> HealthResponse:
    model_exists = settings.model_path.is_file()

    if settings.require_api_key and not settings.api_key:
        return HealthResponse(
            status="configuration_required",
            ready=False,
            model_file_exists=model_exists,
            model_loaded=provider.is_loaded,
            model_name=settings.model_name,
            model_version=settings.model_version,
            device=settings.device,
            message="Set BFP_AI_API_KEY before enabling analysis.",
        )

    if not model_exists:
        return HealthResponse(
            status="model_unavailable",
            ready=False,
            model_file_exists=False,
            model_loaded=False,
            model_name=settings.model_name,
            model_version=settings.model_version,
            device=settings.device,
            message=(
                "The configured ONNX model file is missing from the service."
            ),
        )

    try:
        await run_in_threadpool(provider.ensure_loaded)
    except ModelClassError as exc:
        return HealthResponse(
            status="model_classes_invalid",
            ready=False,
            model_file_exists=True,
            model_loaded=False,
            model_name=settings.model_name,
            model_version=settings.model_version,
            device=settings.device,
            message=str(exc),
        )
    except (ModelLoadError, Exception) as exc:
        return HealthResponse(
            status="model_load_failed",
            ready=False,
            model_file_exists=True,
            model_loaded=provider.is_loaded,
            model_name=settings.model_name,
            model_version=settings.model_version,
            device=settings.device,
            message=str(exc),
        )

    return HealthResponse(
        status="ready",
        ready=True,
        model_file_exists=True,
        model_loaded=True,
        model_name=settings.model_name,
        model_version=settings.model_version,
        device=settings.device,
        message="Fire/smoke model is loaded and ready.",
    )


@app.post(
    "/v1/analyze",
    response_model=AnalysisResponse,
    dependencies=[Depends(require_api_key)],
)
async def analyze(
    images: Annotated[list[UploadFile], File(...)],
    reported_severity: Annotated[str, Form()] = "medium",
    people_at_risk: Annotated[bool, Form()] = False,
    report_reference: Annotated[str | None, Form()] = None,
) -> AnalysisResponse:
    del report_reference  # intentionally not logged/stored by this stateless service

    if not images:
        raise HTTPException(
            status_code=422,
            detail={
                "code": "no_visual_evidence",
                "message": "At least one image is required.",
            },
        )

    if len(images) > settings.max_images:
        raise HTTPException(
            status_code=422,
            detail={
                "code": "too_many_images",
                "message": f"A maximum of {settings.max_images} images may be analyzed.",
            },
        )

    prepared: list[PreparedEvidence] = []
    evidence: list[EvidenceResult] = []

    for index, upload in enumerate(images):
        try:
            data = await upload.read(settings.max_file_bytes + 1)
            validated = validate_and_decode(
                data,
                upload.content_type,
            )
            prepared.append(
                PreparedEvidence(
                    index=index,
                    filename=upload.filename or f"image-{index + 1}",
                    validated=validated,
                )
            )
        except ImageValidationError as exc:
            evidence.append(
                EvidenceResult(
                    index=index,
                    filename=upload.filename or f"image-{index + 1}",
                    status="failed",
                    error_message=str(exc),
                )
            )
        finally:
            await upload.close()

    if prepared:
        try:
            completed = await run_in_threadpool(analyze_images, prepared)
            evidence.extend(completed)
        except ModelNotConfiguredError as exc:
            raise HTTPException(
                status_code=503,
                detail={
                    "code": "model_not_configured",
                    "message": str(exc),
                },
            ) from exc
        except ModelClassError as exc:
            raise HTTPException(
                status_code=503,
                detail={
                    "code": "model_classes_invalid",
                    "message": str(exc),
                },
            ) from exc
        except ModelLoadError as exc:
            raise HTTPException(
                status_code=503,
                detail={
                    "code": "model_load_failed",
                    "message": str(exc),
                },
            ) from exc
        except Exception as exc:
            raise HTTPException(
                status_code=500,
                detail={
                    "code": "inference_failed",
                    "message": "ONNX inference failed.",
                },
            ) from exc

    evidence.sort(key=lambda item: item.index)

    overall = summarize(
        evidence,
        reported_severity=reported_severity,
        people_at_risk=people_at_risk,
    )

    return AnalysisResponse(
        model=ModelInfo(
            name=settings.model_name,
            version=settings.model_version,
            source=settings.model_source,
            license=settings.model_license,
            confidence_threshold=settings.confidence_threshold,
        ),
        overall=overall,
        evidence=evidence,
    )
