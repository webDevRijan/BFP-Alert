FROM python:3.11-slim-bookworm

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1 \
    PIP_DISABLE_PIP_VERSION_CHECK=1 \
    AI_MODEL_PATH=models/fire_smoke_yolov8n.onnx \
    AI_MODEL_NAME=rabahdev/fire-smoke-yolov8n \
    AI_MODEL_VERSION=onnx \
    AI_DEVICE=cpu \
    AI_REQUIRE_API_KEY=true \
    PORT=8080

WORKDIR /app

# Install only the system libraries required by OpenCV headless and ONNX Runtime.
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    libglib2.0-0 \
    libgomp1 \
    && rm -rf /var/lib/apt/lists/*

# Install lightweight ONNX inference runtime dependencies.
COPY requirements.txt .
RUN python -m pip install --no-cache-dir --upgrade pip \
    && python -m pip install --no-cache-dir -r requirements.txt

# Copy application source, verification script, and ONNX model.
COPY app/ ./app/
COPY scripts/verify_onnx_model.py ./scripts/verify_onnx_model.py
COPY models/fire_smoke_yolov8n.onnx ./models/fire_smoke_yolov8n.onnx

# Verify model integrity during image build.
RUN python scripts/verify_onnx_model.py

# Run the service as a non-root user.
RUN useradd --create-home --uid 10001 appuser \
    && chown -R appuser:appuser /app

USER appuser

EXPOSE 8080

CMD ["sh", "-c", "exec uvicorn app.main:app --host 0.0.0.0 --port ${PORT:-8080} --workers 1"]
