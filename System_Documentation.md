# System Documentation

Overview
--------

This repository implements the BFP Alert system. It contains a Laravel backend, a frontend web app, and an AI module for image-based fire/smoke detection. This document describes the repository layout, purpose of folders and important files, database-related locations, deployment and running notes, and quick references for developers.

Repository structure (top-level)
--------------------------------

- `ai-module/` — Python AI service and model artifacts. Contains the model loader, inference app, validation utilities, and tests.
- `backend/` — Laravel backend application (PHP). Implements API routes, services, configuration, database migrations, and web frontend resources.
- `deployment/` — Deployment-related artifacts and notes (if present).
- `frontend/` — Frontend web assets and app (likely a Vite-based SPA). Contains `index.html`, `src/`, and `public/` assets.
- Other top-level files:
  - `FRONTEND_COMPLETE.md` — notes about frontend completion/status.
  - `migration-list.txt` — list of migrations or migration notes.
  - `TODO.md` — project TODOs.

Detailed folder and file descriptions
-----------------------------------

ai-module/
- `MODEL_SOURCE.md` — notes about where the model came from or how it was created.
- `README.md` — project-specific instructions for the AI module.
- `requirements.txt` — Python dependencies required to run the AI service.
- `app/` — Python package for the AI inference application:
  - `__init__.py` — package initializer.
  - `confidence.py` — logic to compute or threshold detection confidences.
  - `config.py` — configuration values for model inference and service behavior.
  - `detector.py` — primary detection logic that calls the model and interprets outputs.
  - `image_validation.py` — utilities to validate input images (size, format, corrupt images).
  - `main.py` — CLI or entrypoint to run inference/service.
  - `model_loader.py` — loads the model file (e.g., YOLOv8) and prepares it for inference.
  - `schemas.py` — Pydantic/serializers for inputs and outputs (if used).
- `models/` — stores model weights and related files:
  - `fire_smoke_yolov8n.pt` — core PyTorch/Ultralytics model weights used for detection.
  - `README.md` — notes about the model file version and usage.
- `scripts/` — helper scripts:
  - `download_model.py` — script to download model weights from remote storage.
  - `verify_model.py` — sanity checks or verification of downloaded model.
- `tests/` — unit tests for the AI module (e.g., `test_confidence.py`).

Notes on AI module operation
- The AI module is a standalone Python app that loads `models/fire_smoke_yolov8n.pt` via `model_loader.py`, validates images, runs detections via `detector.py`, applies confidence thresholds in `confidence.py`, and returns structured outputs defined in `schemas.py`.
- To run locally: create a Python virtual environment, install `requirements.txt`, and run `app/main.py` (or the module's preferred entrypoint). See `ai-module/README.md` for details.

backend/
- Laravel application. Key artifacts:
  - `artisan` — Laravel CLI entrypoint for migrations, queue, and other commands.
  - `composer.json` — PHP dependencies and autoloading.
  - `package.json` — Node/npm dependencies for frontend assets within the Laravel app.
  - `phpunit.xml` — PHP unit test configuration.
  - `README.md` — backend-specific notes.
  - `routes/` — Laravel routes:
    - `api.php` — API routes consumed by external clients (frontend, mobile, AI module callbacks).
    - `web.php` — web routes for server-rendered pages.
  - `app/` — core Laravel app code (Controllers, Models, Services): contains `Http/`, `Console/`, `Events/`, `Jobs/`, `Models/`, `Providers/`, `Services/`, `Support/`.
  - `config/` — configuration files (important ones:
    - `config/database.php` — database connection settings.
    - `config/ai.php` — AI-related runtime config (if present).
    - `config/app.php` and others — standard Laravel config.
  - `database/` — migrations, seeders, and factories:
    - `migrations/` — schema migrations that define tables and columns. Use these to reconstruct the database schema.
    - `seeders/` — sample data for development/testing.
  - `public/` — public entrypoint for the web app (index.php, static assets).
  - `storage/` — logs, cached files, uploads.
  - `tests/` — backend unit and feature tests.

Backend responsibilities and flows
- The backend provides REST API endpoints (see `routes/api.php`) for client apps and for integrations. It holds business logic in `app/Services` and `app/Models` and interacts with the database via Eloquent models.
- Typical flows:
  - Ingesting alerts: API receives a report or an AI inference result, validates it, persists an `Alert` record, and triggers notifications/jobs.
  - User management: authentication, role checks via `config/auth.php` and relevant `Providers`.
  - Queueing: background jobs (notifications, image processing) are handled by `app/Jobs` and configured queue drivers in `config/queue.php`.

frontend/
- Contains the standalone frontend web app (likely using Vite). Important files:
  - `index.html` — single-page app entry.
  - `package.json` — npm dependencies and scripts (dev/build).
  - `vite.config.js` — Vite configuration.
  - `src/` — source code for UI components, pages, and assets.
  - `public/` — static assets used at build time.

deployment/
- Deployment scripts, IaC, or notes used to deploy the backend, frontend, or AI service. Check this folder for CI/CD pipelines or environment templates.

Database
--------

Locations and configuration
- Database configuration lives in `backend/config/database.php` for the Laravel app. Environment-specific credentials are loaded from the `.env` file in the Laravel app root (not committed).
- Database schema is defined by the migration files in `backend/database/migrations/`.

How to inspect the schema
- To inspect the current schema, run the migrations locally against a local DB (MySQL/Postgres/SQLite) using Laravel artisan commands.

Common commands
- Set environment variables in `backend/.env` (create from `.env.example` if present).
- Install PHP dependencies:
  - `composer install` (run in `backend/`).
- Run Laravel migrations:
  - `php artisan migrate` (run in `backend/` with proper DB configured).
- Run backend tests:
  - `php vendor/bin/phpunit` or `php artisan test`.
- Frontend dev server:
  - `npm install` then `npm run dev` (run in `frontend/`).
- AI module setup:
  - `python -m venv .venv && .venv\\Scripts\\activate` (Windows), `pip install -r ai-module/requirements.txt`, then run the module entrypoint.

Key files and how they map to features
-------------------------------------
- AI detection: `ai-module/app/detector.py`, `ai-module/app/model_loader.py`, model in `ai-module/models/fire_smoke_yolov8n.pt`.
- Alert ingestion and persistence: backend controllers in `backend/app/Http/Controllers/` and corresponding Eloquent models in `backend/app/Models/`.
- API surface: `backend/routes/api.php`.
- Web client: `frontend/src/` components and `frontend/index.html`.

Testing and verification
-----------------------
- AI module tests: run `pytest` or the included unit tests in `ai-module/tests/`.
- Backend tests: run `php artisan test` in `backend/`.

Notes on secrets and environment
--------------------------------
- The repository should not contain secrets. Environment variables (DB credentials, API keys, model storage URLs) must be kept in `backend/.env` and in the deployment environment (CI/CD secrets).
- AI module may require access credentials for remote model storage — check `ai-module/scripts/download_model.py` and ensure credentials are stored securely.

How to add or update the model
------------------------------
- Update `ai-module/models/` with new weights (name accordingly), update `ai-module/app/model_loader.py` to point to the correct file, and run `ai-module/scripts/verify_model.py` to sanity-check. Update `ai-module/MODEL_SOURCE.md` with provenance and version.

Developer onboarding checklist
----------------------------
- Install PHP and Composer, Node.js and npm, Python 3.9+.
- Configure `backend/.env` and `frontend/.env` as needed.
- Install backend dependencies: `composer install` inside `backend/`.
- Install frontend dependencies: `npm ci` inside `frontend/`.
- Setup Python environment: `python -m venv .venv` then `pip install -r ai-module/requirements.txt`.
- Run migrations: `php artisan migrate`.
- Start services locally: backend (`php artisan serve`), frontend (`npm run dev`), AI module (run `ai-module/app/main.py` or equivalent).

Where to look next
------------------
- Backend API endpoints: [backend/routes/api.php](backend/routes/api.php)
- Laravel models and services: [backend/app/](backend/app/)
- AI entrypoint and model loader: [ai-module/app/main.py](ai-module/app/main.py) and [ai-module/app/model_loader.py](ai-module/app/model_loader.py)

Maintainers and contacts
------------------------
- Check `README.md` files in each subfolder for author or maintainer hints. For urgent questions, open an issue or contact the dev team owning this repo.

Revision history
----------------
- Created: initial documentation autogenerated by developer assistant.
