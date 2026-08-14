# AI model location

Sprint 1 expects:

`models/fire_smoke_yolov8n.pt`

Do not rename arbitrary YOLO weights to this filename. The download script
retrieves the selected fire/smoke model and verifies its published SHA-256.

Run from `ai-module`:

```powershell
python scripts\download_model.py
python scripts\verify_model.py
```
