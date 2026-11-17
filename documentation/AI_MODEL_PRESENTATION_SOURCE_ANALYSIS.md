# BFP-ALERT AI Model Presentation and Source Analysis

## Scope and evidence standard

This report is based on the BFP-ALERT repository files and the metadata embedded
in the checked-in ONNX artifact. It does not claim that BFP-ALERT trained,
retrained, or fine-tuned the model. Claims about the original model are separated
from claims about BFP-ALERT's integration.

The repository has two relevant artifacts:

- `ai-module/models/fire_smoke_yolov8n.pt`: a PyTorch checkpoint downloaded from
  Hugging Face by `scripts/download_model.py`.
- `ai-module/models/fire_smoke_yolov8n.onnx`: the artifact included in the
  container and Vercel deployment and loaded by the current inference code.

The source contains inconsistent local defaults: `app/config.py` and
`.env.example` default to the `.pt` filename, but the checked-in
`ai-module/.env`, `Dockerfile`, and `vercel.json` select the `.onnx` filename.
The authoritative deployment environment should be confirmed before publication.

## 1. AI Model Overview

| Item | Finding |
|---|---|
| Model identifier | `rabahdev/fire-smoke-yolov8n` |
| Model task | Two-class object detection for fire and smoke |
| Architecture | Ultralytics YOLOv8 nano (`YOLOv8n`), supported by the model name and ONNX metadata (`task=detect`, `head=Detect`) |
| Current inference artifact | `ai-module/models/fire_smoke_yolov8n.onnx` |
| Source checkpoint | `ai-module/models/fire_smoke_yolov8n.pt`, downloaded as `best.pt` |
| Runtime | ONNX Runtime, CPU execution provider |
| BFP-ALERT training | Not found. The repository describes this as a pretrained third-party model. |
| BFP-ALERT fine-tuning | Not found. |
| BFP-ALERT role | Advisory visual evidence assessment; it does not independently verify a report or dispatch responders. |

The repository's `MODEL_SOURCE.md` identifies this as the Sprint 1 pretrained
model and reports publisher metrics. Those metrics must not be presented as
BFP-ALERT experiments.

## 2. Original Model Source and Developer

### Confirmed repository and URLs

- Hugging Face repository: [rabahdev/fire-smoke-yolov8n](https://huggingface.co/rabahdev/fire-smoke-yolov8n)
- Model card/README URL: [https://huggingface.co/rabahdev/fire-smoke-yolov8n](https://huggingface.co/rabahdev/fire-smoke-yolov8n)
- Exact source file requested by the download script: `best.pt`
- Repository ID and filename are hard-coded in `ai-module/scripts/download_model.py`
  (`REPO_ID` and `FILENAME`).

The repository owner/publisher is represented by the Hugging Face namespace
`rabahdev`. The ONNX metadata identifies `Ultralytics` as the artifact author
and links to Ultralytics documentation. These are different facts: the local
source identifies the Hugging Face publisher as `rabahdev` and the export/tool
metadata author as `Ultralytics`; the actual individual or organization that
trained the fire/smoke checkpoint is **Needs verification from the original
model card**.

### License

The project records the model license as `AGPL-3.0` in:

- `ai-module/MODEL_SOURCE.md`
- `ai-module/app/config.py` (`model_license`)
- `backend/config/ai.php`
- ONNX metadata (`license=AGPL-3.0 License`)

The report should cite the exact license text and any model-card attribution
requirements from the original Hugging Face card before redistribution. The
repository does not contain a separate copy of the original model card or a
license file from the model publisher.

### Original paper and date/version

- Original fire/smoke model publication: **Not found in the repository.**
- A YOLOv8 paper or citation specifically attached to this checkpoint:
  **Not found.**
- ONNX exporter metadata version: `8.4.197`.
- ONNX export date in metadata: `2026-11-07T16:54:30.930517+08:00`.
- Original training date, release tag, or model-card version: **Not found.**

The `8.4.197` value is artifact metadata and should not be described as the
checkpoint's training version without confirmation from the model publisher.

## 3. Model Architecture and Specifications

### Architecture and files

The filename and metadata identify an Ultralytics YOLOv8n detection model.
`YOLOv8n` means the nano-sized YOLOv8 variant; the repository does not disclose
the exact layer count, parameter count, or FLOPs of this custom checkpoint.

| Specification | Confirmed value | Evidence |
|---|---|---|
| Format loaded by current service | ONNX | `app/model_loader.py`, `onnxruntime.InferenceSession` |
| ONNX input | `images`, shape `[1, 3, 640, 640]`, `tensor(float)` | ONNX runtime inspection |
| ONNX output | `output0`, shape `[1, 6, 8400]`, `tensor(float)` | ONNX runtime inspection |
| Model metadata task | `detect` | ONNX custom metadata |
| Metadata class names | `{0: 'smoke', 1: 'fire'}` | ONNX custom metadata |
| Image size | 640 x 640 | `AI_IMAGE_SIZE=640`; ONNX metadata `imgsz=[640, 640]` |
| Device | CPU | `AI_DEVICE=cpu`, Docker, and `CPUExecutionProvider` |
| Input channels | 3 | ONNX metadata and preprocessing |
| Input color | RGB | `image_validation.py` converts with `source.convert("RGB")` |
| Tensor preprocessing | Letterbox padding with value 114, CHW transpose, float32, divide by 255 | `app/detector.py`, `_letterbox()` and `_prepare_batch()` |
| Confidence threshold | 0.15 (`>`, not `>=`) | `AI_CONFIDENCE_THRESHOLD`; `_decode_predictions()` |
| IoU threshold | 0.45 | `AI_IOU_THRESHOLD`; `_nms()` |
| Maximum detections after custom NMS | 300 | `_nms()` local constant `max_det` |
| NMS candidate cap | 30,000 | `_nms()` local constant `max_nms` |
| NMS behavior | Class-aware offset boxes and greedy NMS | `_nms()` |
| Maximum images/request | 5 | `AI_MAX_IMAGES` and Laravel client |
| AI service source-image limit | 25 MiB and 30 megapixels | `app/config.py`, `image_validation.py` |

The output has four box coordinates plus two class scores per candidate. The
service transposes the output, selects the larger fire/smoke score, filters
below the confidence threshold, decodes center-width-height boxes, applies
class-aware NMS, scales boxes back to the original image, and normalizes box
coordinates to 0--1.

### Model file sizes and checksums

The checked-in file sizes are:

- `fire_smoke_yolov8n.pt`: 6,229,802 bytes.
- `fire_smoke_yolov8n.onnx`: 12,239,246 bytes.

The recorded SHA-256 values are:

- `.pt`: `b91633799ceb052c814b4f8b77a37efc9a40f002d528df97d74463585fa4f28f`
- `.onnx`: `e0b56eacbd9afbe38d8502bd0de139531ce9b32b11c0573d0425a791e9bc1153`

The `.pt` hash is enforced by `scripts/download_model.py` and
`scripts/verify_model.py`. The `.onnx` hash is enforced by
`scripts/verify_onnx_model.py` and during the Docker image build.

### Which file is actually loaded?

The current ONNX inference path is confirmed by:

1. `app/model_loader.py` importing `onnxruntime` and constructing an
   `InferenceSession` with `providers=["CPUExecutionProvider"]`.
2. `ai-module/.env` setting `AI_MODEL_PATH=models/fire_smoke_yolov8n.onnx`.
3. `Dockerfile` setting the same path, copying only the ONNX file, and excluding
   `models/*.pt`.
4. `vercel.json` including the ONNX file and excluding `models/*.pt`.

The `.pt` file is downloaded and verified by a separate script, but no current
inference code loads it. The older `verify_model.py` uses Ultralytics to inspect
the `.pt` checkpoint; it is a validation utility, not the current runtime.
No checked-in conversion/export script was found. Therefore, whether the
checked-in ONNX file was exported from this exact `.pt` file is **Needs
verification**, even though the names and class metadata indicate the same
model family.

## 4. Original Model Training Information

The repository's `ai-module/MODEL_SOURCE.md` states that the original model card
reports results on the D-Fire test split:

- mAP50: 0.754
- Precision: 0.766
- Recall: 0.688

These are explicitly identified in the project as the publisher's results, not
BFP-ALERT measurements.

The following original-training details are **Not found in the project** and
must not be invented:

- Complete dataset description, collection process, and source citation beyond
  the name “D-Fire”.
- Training/validation/test split sizes.
- Number of epochs.
- Batch size, optimizer, learning-rate schedule, or hardware.
- Training image dimensions.
- Data augmentation settings.
- Full metric table, per-class metrics, confusion matrix, or validation curves.
- Known dataset/model limitations from the original card.
- Original training code or reproducibility instructions.

The ONNX metadata description says
`Ultralytics fire_smoke_YOLOv8n model trained on /Users/rbh/Downloads/archive/data.yaml`.
That local path is not a dataset description or a verifiable public source; it
should be reported only as embedded provenance metadata, not as evidence of the
dataset contents.

## 5. Model Classes and Detection Capabilities

The model contains exactly two class labels in the ONNX metadata:

| Class ID | Label | Meaning in BFP-ALERT |
|---:|---|---|
| 0 | `smoke` | Detected smoke-like region |
| 1 | `fire` | Detected fire/flame-like region |

The loader rejects a model unless both labels exist. The detector also ignores
any label outside `fire` and `smoke`. The service returns, for each accepted
detection:

- class label and class ID;
- confidence score;
- normalized bounding box;
- per-image fire and smoke maximum confidence;
- detection count and inference time.

This is visual object detection only. The model does not establish that an
incident is real, current, intentional, severe, or located at the report
coordinates.

## 6. AI Model Integration in BFP-ALERT

### AI service

`ai-module/app/main.py` exposes:

- `GET /health`: checks configuration, model-file existence, and model loading.
- `POST /v1/analyze`: accepts multipart images plus reported severity and
  `people_at_risk`, validates the API key, analyzes images, and returns
  structured JSON.

The service is stateless with respect to citizen images: `report_reference` is
explicitly discarded and uploaded streams are closed. Results are returned to
Laravel rather than stored by FastAPI.

### Laravel-to-FastAPI communication

`backend/app/Services/AiModuleClient.php`:

1. Checks whether AI is enabled.
2. Limits a request to five images.
3. Reads private report media through `AiImagePreparer`.
4. Converts each compatible image to a temporary JPEG, no larger than 768 KiB
   and at most 1280 pixels on the longest side.
5. Sends multipart `images`, `reported_severity`, and `people_at_risk` to
   `/v1/analyze`.
6. Sends the shared `X-BFP-AI-Key` when configured.
7. Validates the response shape and remaps evidence indexes to original media.
8. Converts service failures into explicit Laravel AI errors.

### Persistence

`AiAssessmentService` creates a current `report_ai_assessments` row with model
metadata, status, summary, scores, suggested priority, reasons, and processing
timestamps. Each analyzed image is stored in
`report_ai_evidence_results` with its media ID, status, fire/smoke scores,
maximum score, detection count, dimensions, inference time, JSON detections,
and error message.

The score called `overall_confidence` is the strongest relevant fire/smoke
detection across compatible images. The code and UI explicitly state that this
is not a calibrated probability that an incident exists.

### Frontend presentation and authorization

Operational BFP users receive assessment data through the admin assessment
routes and `ReportAiAssessmentResource`. The Vue components
`AiAssessmentCard.vue`, `AiAssessmentDetailModal.vue`, `AdminAiAssessments.vue`,
and `AiEvidencePreview.vue` display status, visual/fire/smoke confidence,
suggested priority, reasons, model metadata, evidence count, bounding boxes,
and processing time.

`ReportResource.php` deliberately exposes raw AI assessment details only when
the requester is an operational user. Citizen-facing report responses do not
receive raw confidence scores through this resource.

## 7. AI Image Processing Workflow

The implemented sequence is:

1. A citizen submits a report through the Laravel report workflow. The report
   may include up to five media items; accepted image MIME types are JPEG, PNG,
   and WebP. Video is not analyzed by Sprint 1.
2. After report processing, `ReportWorkflowService` calls
   `queueAiSafely()`, which calls `AiAssessmentService::queueForReport()`.
   AI failures are logged and do not prevent emergency report submission.
3. Laravel creates a queued assessment and dispatches
   `AnalyzeReportEvidence` after the response. A report without compatible
   images receives `no_visual_evidence` instead.
4. The job calls `AiAssessmentService::process()`, which selects compatible
   private media and sends prepared temporary JPEG streams to the FastAPI
   service.
5. FastAPI validates MIME type, file bytes, dimensions, and decodability, then
   converts the image to RGB.
6. `detector._prepare_batch()` letterboxes each image to 640 x 640, pads with
   pixel value 114, changes HWC to CHW, converts to float32, and scales values
   to 0--1.
7. ONNX Runtime executes one batched input on the CPU. The output is decoded
   into fire/smoke class scores and boxes; confidence filtering and custom
   class-aware NMS are applied.
8. The service scales boxes back to source-image coordinates, normalizes them,
   computes per-image scores, and `confidence.summarize()` computes the
   report-level strongest detection score and an advisory suggested priority.
9. Laravel validates the response and persists the assessment and evidence
   result rows.
10. Authorized BFP users retrieve the assessment through admin APIs and view it
    in the report detail or AI assessment screens.
11. BFP personnel independently review the report and retain control over
    verification, official priority/severity, and dispatch decisions.

## 8. Model Limitations

The source code establishes these limitations:

- The score is a detection-confidence summary, not calibrated incident
  probability.
- A low score does not prove that no fire exists; a high score does not verify
  an incident.
- Only the `fire` and `smoke` labels are supported.
- Only JPEG, PNG, and WebP images are analyzed; video is not analyzed.
- Images are resized/letterboxed and compressed before inference, which can
  remove visual detail.
- At most five images are analyzed per request.
- The model and AI service can be unavailable or fail; report submission
  remains available and the assessment can be marked failed or unavailable.
- The repository does not contain a BFP-ALERT validation study or local
  accuracy measurement.
- The original model's dataset and training limitations are not disclosed in
  the inspected project files.

The AI result is advisory. It does not automatically verify or reject a report,
create an official incident, change official BFP priority/severity, or dispatch
responders. The application has separate BFP-controlled verification and
dispatch routes. The frontend advisory text states that “AI supports. BFP
decides,” and the Laravel status history describes completion as assistance for
BFP review.

## 9. License and Attribution

The project records `AGPL-3.0` and the Hugging Face source URL in its AI
configuration and assessment records. A research presentation should:

1. Attribute the model to the original Hugging Face repository
   `rabahdev/fire-smoke-yolov8n`.
2. State that BFP-ALERT integrated a pretrained checkpoint and did not train it.
3. Identify the deployed inference artifact as ONNX Runtime execution of
   `fire_smoke_yolov8n.onnx`.
4. Preserve the original license and consult the original model card for any
   additional attribution or redistribution requirements.

The repository does not include the original model-card text or a separate
publisher license file. **Needs verification:** final attribution wording and
whether the ONNX export carries any additional terms beyond the recorded
AGPL-3.0 value.

## 10. Source Code Evidence

| Claim | Repository evidence |
|---|---|
| Hugging Face repository, `best.pt`, publisher hash | `ai-module/MODEL_SOURCE.md`; `ai-module/scripts/download_model.py` (`REPO_ID`, `FILENAME`, `EXPECTED_SHA256`) |
| ONNX runtime and CPU provider | `ai-module/app/model_loader.py`, `ModelProvider.ensure_loaded()` |
| Runtime model path and metadata | `ai-module/app/config.py`, `Settings`; `ai-module/.env`; `ai-module/Dockerfile`; `ai-module/vercel.json` |
| ONNX input/output and class metadata | Embedded metadata inspected from `ai-module/models/fire_smoke_yolov8n.onnx` |
| RGB validation and supported formats | `ai-module/app/image_validation.py`, `validate_and_decode()` |
| Letterbox, normalization, decoding, NMS, normalized boxes | `ai-module/app/detector.py`, `_letterbox()`, `_prepare_batch()`, `_decode_predictions()`, `_nms()`, `_scale_boxes()`, `analyze_images()` |
| Overall score and priority recommendation | `ai-module/app/confidence.py`, `summarize()` |
| Laravel request preparation and API call | `backend/app/Services/AiImagePreparer.php`; `backend/app/Services/AiModuleClient.php`, `analyze()` |
| Queueing and persistence | `backend/app/Services/ReportWorkflowService.php`, `queueAiSafely()`; `backend/app/Services/AiAssessmentService.php`; `backend/app/Jobs/AnalyzeReportEvidence.php` |
| Database fields | `backend/database/migrations/2026_08_09_000003_create_report_ai_assessments_table.php`; `2026_08_09_000004_create_report_ai_evidence_results_table.php` |
| Admin API authorization and retrieval | `backend/routes/api.php`; `backend/app/Http/Controllers/AiAssessmentController.php`; `ReportAiAssessmentResource.php` |
| Operational-only raw assessment exposure | `backend/app/Http/Resources/ReportResource.php` |
| Advisory presentation | `frontend/src/components/AiAssessmentCard.vue`; `AiAssessmentDetailModal.vue`; `AdminAiAssessments.vue` |
| Publisher metrics and advisory safety statement | `ai-module/MODEL_SOURCE.md` |

## 11. Information That Requires Further Verification

Before finalizing the research paper, obtain and archive the original Hugging
Face model card or a stable citation and verify:

1. The original trainer/developer identity and preferred attribution.
2. The exact model-card title, revision/commit, publication date, and release
   version.
3. Whether `best.pt` is the exact parent of the checked-in ONNX artifact.
4. The complete D-Fire dataset description, source, split sizes, and license.
5. Training epochs, image size, augmentation, optimizer, hardware, and all
   reported metrics.
6. The model card's known limitations and intended use.
7. The exact license obligations for the checkpoint and ONNX export.
8. Which BFP-ALERT environment is authoritative: local `.env`, the Docker
   image, or Vercel. In particular, reconcile `AI_MODEL_VERSION=best.pt` in
   local/backend configuration with `AI_MODEL_VERSION=onnx` in the Docker
   configuration.
9. Whether any production endpoint is currently deployed and whether its
   runtime artifact matches the checked-in ONNX hash.
10. BFP-ALERT-specific validation results on representative local evidence.

Until these items are verified, the paper should use “pretrained
`rabahdev/fire-smoke-yolov8n` model, integrated as a verified ONNX artifact”
and should not claim a BFP-ALERT training process or BFP-ALERT accuracy.
