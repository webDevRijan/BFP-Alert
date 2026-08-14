# BFP-Alert AI Incident Assessment Service

This is the Sprint 1 local AI service for BFP-Alert.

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

Use Python 3.11 or another Python version supported by your installed PyTorch /
Ultralytics release.

```powershell
cd C:\Users\91460\Desktop\bfp-alert\ai-module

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

## Download the selected pretrained model

```powershell
python scripts\download_model.py
python scripts\verify_model.py
```

The downloader checks the checkpoint against the published SHA-256 before it
copies the model into `models\fire_smoke_yolov8n.pt`.

The `.pt` file is intentionally excluded from this package and from Git.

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
python -m unittest discover -s tests
```

## Production note

Sprint 1 is optimized for the capstone/local development environment. Laravel
uses an after-response job so a separate queue worker is not required. For a
production multi-station deployment, move AI analysis to a durable queue worker
and run the AI service behind a private network/service boundary.
