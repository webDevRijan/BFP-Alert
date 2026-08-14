# Sprint 1 pretrained model

BFP-Alert Sprint 1 is configured for:

- Repository: `rabahdev/fire-smoke-yolov8n`
- File: `best.pt`
- Architecture: YOLOv8n
- Classes: `smoke`, `fire`
- Source: https://huggingface.co/rabahdev/fire-smoke-yolov8n
- License: AGPL-3.0
- Published file SHA-256:
  `b91633799ceb052c814b4f8b77a37efc9a40f002d528df97d74463585fa4f28f`

The model card reports test-split metrics including mAP50 0.754, precision
0.766, and recall 0.688 on the D-Fire test split. Those are the model
publisher's results, **not** BFP-Alert's own measured accuracy.

BFP-Alert must validate the model on local/representative evidence before any
real deployment.

## Safety

A `.pt` file is a PyTorch model artifact and should be treated as executable
third-party content. The included download and verification scripts check the
expected SHA-256 before use.

AI output is advisory only. It does not:
- verify a report;
- reject a report;
- create an official incident;
- dispatch BFP personnel;
- override BFP priority or severity decisions.
