# BFP-Alert AI Incident Assessment Service

This is the FastAPI-based AI incident assessment service for BFP-Alert. It uses ONNX Runtime on CPU to run YOLOv8 fire and smoke detection.

It accepts compatible report images from the Laravel backend, runs the selected
fire/smoke YOLO model, and returns structured detection data. It does **not**
store citizen images and it does **not** make operational decisions.

## What the AI does

- Detects `fire` and `smoke` classes in JPEG/PNG/WebP evidence.
- Returns per-image fire/smoke confidence.
- Returns normalized bounding boxes for detected regions.
- Builds a report-level **AI visual confidence** from the strongest relevant
  fire/smoke detection across the submitted images.
- Produces an advisory suggested priority.
- Adds citizen-reported severity and `people_at_risk` only to the **priority
  recommendation**, not to the visual confidence number.

## Important score definition

`AI visual confidence` is a model detection-confidence summary. It is **not** a
calibrated probability that a real fire incident exists.

A low score does not prove that there is no fire. A high score does not verify
an incident. BFP personnel make the final determination.

## No-image behavior

A report without a compatible image is still a valid report. Laravel records:

`no_visual_evidence`

The UI displays AI confidence as `N/A`, never `0%`.

## Install on Windows

The currently verified local Windows virtual environment uses Python 3.11.9. The Vercel deployment is configured for Python 3.12. Both environments use ONNX Runtime on CPU. Keep the runtime version aligned with the target
environment when creating or rebuilding its dependencies.

```powershell
Set-Location "D:\System\Projects\bfp-alert\ai-module"

py -m venv .venv
.\.venv\Scripts\Activate.ps1

python -m pip install --upgrade pip
pip install -r requirements.txt

Copy-Item .env.example .env
```

Create a shared secret:

```powershell
python -c "import secrets; print(secrets.token_urlsafe(32))"
```

Put that value in:

`ai-module\.env`

```text
BFP_AI_API_KEY=YOUR_RANDOM_SECRET
```

and put the **same** value in `backend\.env`:

```text
AI_SERVICE_KEY=YOUR_RANDOM_SECRET
```

## Start the service

```powershell
uvicorn app.main:app --host 127.0.0.1 --port 8100 --reload
```

Then open another terminal and check:

```powershell
Invoke-RestMethod http://127.0.0.1:8100/health
```

Expected when configured:

```text
status : ready
ready  : True
```

## Run local unit tests

```powershell
python -m pytest tests -v
```

## Production note

The AI service has been deployed to a protected Vercel Preview environment and successfully exercised through Laravel's authenticated Preview integration test. This validates the Preview integration path only; it does not establish that a production AI endpoint is deployed or ready.

The production AI endpoint, hosting limits, and runtime behavior still require verification before enabling production analysis. Laravel must continue accepting citizen reports if the AI service is unavailable. Before production enablement, implement and verify durable background processing and retry behavior, API-key authentication, an appropriate network boundary, resource limits, and monitoring.
