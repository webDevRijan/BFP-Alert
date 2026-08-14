from __future__ import annotations

from typing import Literal

from pydantic import BaseModel, Field


class BoundingBox(BaseModel):
    x1: float = Field(ge=0, le=1)
    y1: float = Field(ge=0, le=1)
    x2: float = Field(ge=0, le=1)
    y2: float = Field(ge=0, le=1)


class Detection(BaseModel):
    label: Literal["fire", "smoke"]
    class_id: int
    confidence: float = Field(ge=0, le=1)
    bbox: BoundingBox


class EvidenceResult(BaseModel):
    index: int
    filename: str
    status: Literal["completed", "failed"] = "completed"
    width: int | None = None
    height: int | None = None
    fire_confidence: float = Field(default=0, ge=0, le=1)
    smoke_confidence: float = Field(default=0, ge=0, le=1)
    max_detection_confidence: float = Field(default=0, ge=0, le=1)
    detection_count: int = 0
    detections: list[Detection] = Field(default_factory=list)
    inference_time_ms: float | None = None
    error_message: str | None = None


class ModelInfo(BaseModel):
    name: str
    version: str
    source: str
    license: str
    confidence_threshold: float = Field(ge=0, le=1)


class OverallResult(BaseModel):
    visual_confidence: float = Field(ge=0, le=1)
    fire_confidence: float = Field(ge=0, le=1)
    smoke_confidence: float = Field(ge=0, le=1)
    suggested_priority: Literal["low", "medium", "high", "critical"]
    positive_evidence_count: int
    reasons: list[str]
    summary: str


class AnalysisResponse(BaseModel):
    model: ModelInfo
    overall: OverallResult
    evidence: list[EvidenceResult]


class HealthResponse(BaseModel):
    service: str = "bfp-alert-ai"
    status: str
    ready: bool
    model_file_exists: bool
    model_loaded: bool
    model_name: str
    model_version: str
    device: str
    message: str
