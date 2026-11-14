# BFP-Alert System Documentation

## Linked contents

- [1. Document Information](#1-document-information)
- [2. Executive Summary](#2-executive-summary)
- [3. System Architecture](#3-system-architecture)
- [4. Complete Project Directory Structure](#4-complete-project-directory-structure)
- [5. Technology Stack](#5-technology-stack)
- [6. Installation and Local Development](#6-installation-and-local-development)
- [7. Environment Variables](#7-environment-variables)
- [8. Frontend Documentation](#8-frontend-documentation)
- [9. Backend Documentation](#9-backend-documentation)
- [10. Authentication and Authorization](#10-authentication-and-authorization)
- [11. Roles and Permissions](#11-roles-and-permissions)
- [12. Database Documentation](#12-database-documentation)
- [13. API Reference](#13-api-reference)
- [14. AI Module](#14-ai-module)
- [15. Incident Reporting Lifecycle](#15-incident-reporting-lifecycle)
- [16. Offline and Low-Connectivity Functionality](#16-offline-and-low-connectivity-functionality)
- [17. Realtime Coordination](#17-realtime-coordination)
- [18. Notifications](#18-notifications)
- [19. Maps and GIS](#19-maps-and-gis)
- [20. Announcements](#20-announcements)
- [21. Analytics, Records, and Exports](#21-analytics-records-and-exports)
- [22. Feature Inventory](#22-feature-inventory)
- [23. Security](#23-security)
- [24. Error Handling and Recovery](#24-error-handling-and-recovery)
- [25. Testing](#25-testing)
- [26. Deployment Readiness](#26-deployment-readiness)
- [27. Known Issues, Risks, and Inconsistencies](#27-known-issues-risks-and-inconsistencies)
- [28. Maintenance Guide](#28-maintenance-guide)
- [29. Glossary](#29-glossary)
- [30. File Inventory Appendix](#30-file-inventory-appendix)

## 1. Document Information

| Item                         | Confirmed value                                                                                                                                                                        |
| ---------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| System name                  | BFP-Alert                                                                                                                                                                              |
| Repository name              | `bfp-alert`                                                                                                                                                                            |
| Generation date              | 2026-11-14                                                                                                                                                                             |
| Detected application version | Frontend `0.0.0`; AI service `1.0.0`; no separate backend application version was declared in `backend/composer.json`                                                                  |
| Frameworks                   | Vue `^3.5.24`, Vite `^7.2.4`, Laravel `^12.0`, FastAPI `>=0.115,<1`                                                                                                                    |
| Scope                        | Source-grounded description of the frontend, Laravel backend, database migrations/models, AI service, tests, configuration, assets, and deployment material present in this repository |
| Exclusions                   | Secrets and values from `.env` files, credentials, tokens, generated dependencies, caches, logs, and other generated content are intentionally excluded                                |

Version ranges above are the versions declared by manifests, not necessarily the versions installed in the current machine.

## 2. Executive Summary

BFP-Alert is a Vue single-page application backed by a Laravel 12 HTTP API and a separate FastAPI fire/smoke evidence-assessment service. The source implements citizen and guest report submission, report review and verification, incident and dispatch coordination, station/personnel/truck administration, announcements, notifications, analytics, records, chatbot responses, social authentication, mapping, and offline report synchronization.

The primary workflow is: the frontend collects a report and optional media/location data; Laravel validates and persists the report; Laravel can call the AI module for advisory visual evidence; BFP operational users review and decide the report; verified reports can be associated with incidents and dispatched to stations; the system broadcasts selected updates and creates in-app/push notification records. AI is advisory and does not verify or dispatch incidents. Reports without compatible images are supported by Laravel and are represented as `no_visual_evidence`.

Confirmed users are `citizen`, `bfp_personnel`, municipal/provincial BFP administrator roles, provincial operations administration, and system administration. A guest can submit the public report route, but no persisted guest session is confirmed. MySQL is the configured production-style database option, while a repository `backend/database/database.sqlite` file exists and the default Laravel SQLite configuration is available. Firebase Cloud Messaging, Google/Facebook Socialite, Gemini, Nominatim/OpenStreetMap geocoding, Laravel Reverb/Echo/Pusher-compatible realtime, private/public filesystem disks, and browser storage are present in code/configuration. Exact production availability of each service depends on environment configuration.

## 3. System Architecture

### High-level design

- `frontend/` is a Vite-built Vue application. `frontend/src/services/api.js` provides Axios calls to Laravel; views and components consume service modules.
- `backend/` is a Laravel application. `backend/routes/api.php` currently resolves to 125 non-vendor routes; controllers validate requests and delegate domain work to services/models/resources.
- `backend/database/migrations/` defines users, reports, incidents, dispatch, stations, announcements, notifications, AI results, settings, audit/login records, and supporting tables.
- `ai-module/` is a stateless FastAPI service. Laravel prepares compatible report images and uploads them to `/v1/analyze`; the service validates images, runs an ONNX Runtime CPU model, and returns advisory structured scores.
- Realtime events are defined in `backend/app/Events/` and consumed through `frontend/src/realtime/echo.js` where configured.
- Firebase browser messaging is configured in `frontend/src/firebase.js` and `frontend/public/firebase-messaging-sw.js`; server-side Firebase credentials are not present in readable documentation.
- Media is stored through Laravel filesystem disks. Report evidence is private and served through `ReportMediaController`; announcement images use public storage paths.

```mermaid
flowchart LR
  Browser[Vue 3 frontend] -->|Axios JSON multipart| API[Laravel API]
  Browser -->|Echo/Pusher-compatible subscriptions| RT[Laravel Reverb or configured broadcaster]
  Browser -->|FCM SDK and service worker| Firebase[Firebase Cloud Messaging]
  API --> DB[(MySQL or configured SQLite)]
  API --> Private[(Private report media)]
  API --> Public[(Public announcement media)]
  API -->|multipart images and advisory fields| AI[FastAPI AI module]
  AI --> Model[ONNX fire/smoke YOLO model]
  API -->|configured geocoding request| Geo[Nominatim/OpenStreetMap endpoint]
  API -->|configured LLM request| Gemini[Google Gemini endpoint]
  API --> RT
  API --> Firebase
```

### Communication and timing

| Path                           | Behavior confirmed in source                                                                                                                                                                                  |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Browser to Laravel             | Synchronous HTTP requests through Axios; multipart is used for report/media operations where applicable                                                                                                       |
| Laravel to database/filesystem | Synchronous request handling and Eloquent/filesystem operations, with transactions in workflow services where implemented                                                                                     |
| Laravel to AI                  | HTTP client request with configured timeout/retry behavior in `backend/app/Services/AiModuleClient.php`; AI work is initiated by `AnalyzeReportEvidence`                                                      |
| Laravel to geocoder/Gemini     | External HTTP integrations in services; exact availability is configuration-dependent                                                                                                                         |
| Laravel to realtime            | Event broadcasting via event classes and `RealtimeService`; delivery is asynchronous from the browser perspective                                                                                             |
| Notifications                  | Database notification records are persisted; Firebase delivery is optional/configuration-dependent                                                                                                            |
| Queue                          | `backend/composer.json` development script runs `queue:listen`; report AI assessment is dispatched with `dispatchAfterResponse`, so it runs after the HTTP response in the current workflow rather than requiring a queue worker for that path |

When AI is unavailable, report persistence and the no-image/report-review path are supported; the exact queued assessment status and UI behavior are implemented in `AiAssessmentService` and should be checked with configured runtime tests. Realtime, Firebase, geocoding, Gemini, and internet-dependent map tiles are not guaranteed offline. The offline report store can preserve drafts and retry submission, but authenticated API access and remote synchronization still require connectivity.

## 4. Complete Project Directory Structure

The following tree includes project-owned source/configuration/documentation/assets. Dependency and generated directories are listed only as exclusions in [26](#26-deployment-readiness) and below. Shortcut files are repository artifacts and are not application code.

```text
bfp-alert/
|-- SYSTEM_DOCUMENTATION.md
|-- FRONTEND_COMPLETE.md
|-- TODO.md
|-- migration-list.txt
|-- backend - Shortcut.lnk
|-- backend - Shortcut (2).lnk
|-- backend - Shortcut (3).lnk
|-- .vscode/settings.json
|-- ai-module/
|   |-- .env.example, .env, .gitignore, .python-version, .vercelignore, README.md, MODEL_SOURCE.md, requirements.txt, vercel.json
|   |-- app/{__init__.py,config.py,confidence.py,detector.py,image_validation.py,main.py,model_loader.py,schemas.py}
|   |-- models/{.gitkeep,README.md,fire_smoke_yolov8n.onnx,fire_smoke_yolov8n.pt}
|   |-- scripts/{download_model.py,verify_model.py,verify_onnx_model.py}
|   `-- tests/{test_api.py,test_confidence.py}
|-- backend/
|   |-- .editorconfig, .env, .gitattributes, .gitignore, .phpunit.result.cache, AI_ENV_SNIPPET.txt
|   |-- artisan, composer.json, composer.lock, package.json, phpunit.xml, vite.config.js
|   |-- public/{.htaccess,favicon.ico,index.php,robots.txt}
|   |-- app/{Console,Events,Exceptions,Http,Jobs,Models,Providers,Services,Support}
|   |-- bootstrap/{app.php,providers.php,cache/.gitignore}
|   |-- config/{ai.php,app.php,auth.php,bfp_alert.php,broadcasting.php,cache.php,cors.php,database.php,filesystems.php,logging.php,mail.php,queue.php,reverb.php,sanctum.php,services.php,session.php}
|   |-- database/{.gitignore,database.sqlite,factories, migrations,seeders}
|   |-- resources/{css,js,views}
|   |-- routes/{api.php,channels.php,console.php,web.php}
|   |-- storage/app/{.gitignore,private/.gitignore,private/report-media/*,public/.gitignore,public/announcements/*}
|   |-- tests/{TestCase.php,Feature/*,Unit/*}
|   `-- test_login.php, test_register.php
|-- deployment/
|-- frontend/
|   |-- .env, .env.reverb.example, .gitignore, .vscode/extensions.json, index.html, package.json, package-lock.json, README.md, vite.config.js
|   |-- public/{bfp-alert-icon.png,bfp-alert-icon-192.png,bfp-alert-icon-512.png,facebook-logo.svg,firebase-messaging-sw.js,google-logo.svg,manifest.webmanifest,sw.js,vite.svg}
|   `-- src/{App.vue,AdminNotifications.vue,main.js,firebase.js,package.json,preferences.css,style.css,assets,components,composables,constants,data,layouts,realtime,routes,services,styles,utils,views}
```

### Directory responsibilities

| Directory                  | Purpose and relationship                                                                                                                                                 |
| -------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `frontend/src/views`       | Route-level Vue pages for home, authentication, citizen workflows, operations, administration, safety content, and error/OAuth screens.                                  |
| `frontend/src/components`  | Reusable forms, maps, cards, modals, notification/offline/push UI, and layout support used by views.                                                                     |
| `frontend/src/services`    | HTTP clients and browser persistence/synchronization modules.                                                                                                            |
| `frontend/src/composables` | Shared reactive authentication, connectivity, offline form, push, timeout, theme, and i18n behavior.                                                                     |
| `backend/app/Http`         | Controllers, middleware, requests, and API resources at the HTTP boundary.                                                                                               |
| `backend/app/Services`     | Domain workflows and external-service adapters.                                                                                                                          |
| `backend/app/Models`       | Eloquent models and relationships for the database tables.                                                                                                               |
| `backend/app/Events`       | Broadcastable operational/public/user notification events.                                                                                                               |
| `backend/database`         | Schema history, factory, seeders, and the checked-in SQLite file.                                                                                                        |
| `ai-module/app`            | FastAPI API, image validation, model loading/inference, and response schemas.                                                                                            |
| `deployment`               | Present in the workspace, but no project-owned files were detected in the repository scan; deployment procedure is therefore configuration-based rather than file-based. |
| `backend/storage`          | Runtime media and storage placeholders; private report evidence and public announcement assets are present.                                                              |

### Important file groups

- Frontend entry/configuration: `frontend/index.html`, `frontend/src/main.js`, `frontend/src/App.vue`, `frontend/src/routes/index.js`, `frontend/src/services/api.js`, `frontend/package.json`, `frontend/vite.config.js`.
- Frontend domain surfaces: the views listed in section 8, reusable components in `frontend/src/components/`, service modules in `frontend/src/services/`, and composables in `frontend/src/composables/`.
- Backend boundaries: `backend/routes/api.php`, `backend/routes/web.php`, `backend/routes/channels.php`, controllers under `backend/app/Http/Controllers/`, middleware under `backend/app/Http/Middleware/`, resources under `backend/app/Http/Resources/`.
- Backend domain: services under `backend/app/Services/`, events under `backend/app/Events/`, job `backend/app/Jobs/AnalyzeReportEvidence.php`, and models under `backend/app/Models/`.
- AI: `ai-module/app/main.py`, `config.py`, `schemas.py`, `image_validation.py`, `model_loader.py`, `detector.py`, `confidence.py`; the deployed ONNX asset is `ai-module/models/fire_smoke_yolov8n.onnx`, while the original `.pt` asset is retained for provenance/local conversion.
- Tests: `ai-module/tests/test_confidence.py` and all PHP tests under `backend/tests/Feature/` and `backend/tests/Unit/`.
- Documentation/source notes: `FRONTEND_COMPLETE.md`, `TODO.md`, `migration-list.txt`, `backend/README.md`, `frontend/README.md`, `ai-module/README.md`, `ai-module/MODEL_SOURCE.md`, and `ai-module/models/README.md`.

## 5. Technology Stack

### Frontend

| Name/version                                                    | Purpose                                                                               | Evidence                                                    |
| --------------------------------------------------------------- | ------------------------------------------------------------------------------------- | ----------------------------------------------------------- |
| Vue `^3.5.24`                                                   | SPA UI and reactive components                                                        | `frontend/package.json`                                     |
| Vue Router `^4.6.4`                                             | Client-side navigation and guards                                                     | `frontend/src/routes/index.js`                              |
| Pinia                                                           | Not confirmed from current source code; no Pinia dependency or store files were found | `frontend/package.json`                                     |
| Axios `^1.13.4`                                                 | Laravel API client                                                                    | `frontend/src/services/api.js`                              |
| Vite `^7.2.4` and plugin `^6.0.1`                               | Development server and production build                                               | `frontend/package.json`, `frontend/vite.config.js`          |
| Leaflet `^1.9.4`, Vue Leaflet `^0.1.0`                          | Maps and markers                                                                      | `frontend/src/components/*Map.vue`, `frontend/package.json` |
| Chart.js `^4.5.1`                                               | Analytics charts                                                                      | `frontend/src/components/AnalyticsChart.vue`                |
| `lucide-vue-next` `^0.564.0`                                    | UI icons                                                                              | views/components                                            |
| jsPDF `^4.2.1`, autotable `^5.0.8`, `write-excel-file` `^4.1.1` | Client-side exports                                                                   | `frontend/package.json`, records/analytics views/services   |
| Firebase JS SDK `^12.8.0`                                       | Browser messaging                                                                     | `frontend/src/firebase.js`                                  |
| Laravel Echo `^2.4.0`, Pusher JS `^8.6.0`                       | Realtime subscriptions                                                                | `frontend/src/realtime/echo.js`                             |

### Backend, database, AI, and operations

| Area           | Technology/version                                                                                         | Purpose                                    | Evidence                                                               |
| -------------- | ---------------------------------------------------------------------------------------------------------- | ------------------------------------------ | ---------------------------------------------------------------------- |
| Backend        | PHP `^8.2`; Laravel `^12.0`                                                                                | API/application framework                  | `backend/composer.json`                                                |
| Authentication | Sanctum `^4.3`                                                                                             | API bearer tokens and authenticated routes | `backend/config/auth.php`, `backend/routes/api.php`                    |
| Social auth    | Socialite `^5.23`                                                                                          | Google/Facebook OAuth                      | `backend/composer.json`, `backend/app/Services/SocialAuth*`/controller |
| Realtime       | Laravel Reverb `^1.11`, Echo/Pusher-compatible frontend                                                    | Broadcast operational/public/user updates  | `backend/config/reverb.php`, event classes                             |
| Database       | MySQL driver configuration; SQLite file exists                                                             | Persistent domain data                     | `backend/config/database.php`, migrations                              |
| AI             | FastAPI `>=0.115,<1`; Uvicorn `>=0.30,<1`; ONNX Runtime `>=1.20,<2`; NumPy `>=2,<3`; OpenCV headless `>=4.10,<5`; Pillow `>=10,<14`; Pydantic `>=2.8,<3` | Fire/smoke image assessment | `ai-module/requirements.txt` |
| Geocoding      | Nominatim/OpenStreetMap default endpoint                                                                   | Report location lookup when enabled        | `backend/config/services.php`, `ReportLocationGeocoder.php`            |
| LLM            | Gemini model setting default `gemini-3.1-flash-lite`                                                       | Chatbot integration when configured        | `backend/config/services.php`, `GeminiService.php`                     |
| Notifications  | Firebase Cloud Messaging configuration; database notifications                                             | Push and in-app notifications              | `backend/config/bfp_alert.php`, frontend Firebase files                |
| Testing        | PHPUnit `^11.5.3`, Laravel test runner, Faker, Mockery                                                     | Backend feature/unit tests                 | `backend/composer.json`, `backend/tests/`                              |
| Build/dev      | npm, Vite, Composer scripts, `concurrently` in backend dev script                                          | Local servers/builds                       | `backend/composer.json`, frontend manifest                             |
| Deployment     | No deployment files detected under `deployment/`                                                           | Not confirmed from current source code     | repository scan                                                        |

## 6. Installation and Local Development

### Confirmed commands

Backend setup is defined by `backend/composer.json`:

```powershell
Set-Location D:\System\Projects\bfp-alert\backend
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
php artisan migrate --force
npm install
npm run build
```

`backend/.env.example` provides non-secret local defaults and integration variable names. Do not copy secret values into documentation.

Frontend:

```powershell
Set-Location D:\System\Projects\bfp-alert\frontend
npm install
npm run dev
# production build
npm run build
npm run preview
```

AI module instructions are confirmed in `ai-module/README.md`:

```powershell
Set-Location D:\System\Projects\bfp-alert\ai-module
py -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
pip install -r requirements.txt
Copy-Item .env.example .env
python scripts\download_model.py
python scripts\verify_model.py
python scripts\verify_onnx_model.py
uvicorn app.main:app --host 127.0.0.1 --port 8100 --reload
Invoke-RestMethod http://127.0.0.1:8100/health
python -m unittest discover -s tests
```

Laravel's declared composite development script runs `php artisan serve`, `php artisan queue:listen --tries=1 --timeout=0`, `php artisan pail --timeout=0`, and frontend Vite through `composer run dev` from `backend/`. A separate scheduler command is not declared in `routes/console.php`; scheduler operation is therefore **Not confirmed from the current source code**. Storage-link use is referenced by Laravel conventions/configuration, but an explicit repository script or verified `php artisan storage:link` dependency was not confirmed.

Migrations and seeders: `php artisan migrate` is declared/used by setup; `backend/database/seeders/DatabaseSeeder.php` and `EmergencyResponseSeeder.php` exist. The repository does not prove that production seed data is required beyond the seeder contents. Realtime, Firebase, Google/Facebook OAuth, MySQL, and AI require their respective environment configuration. No deployment-specific process, health-check route, backup script, or production process manager file was detected.

## 7. Environment Variables

Only names and purposes are recorded here. Values from `backend/.env`, `frontend/.env`, and `ai-module/.env` were intentionally not displayed.

### Frontend variables

| Variable                                              | Purpose                                                | Required                | Safe format                  | Evidence                                                                                   |
| ----------------------------------------------------- | ------------------------------------------------------ | ----------------------- | ---------------------------- | ------------------------------------------------------------------------------------------ |
| `VITE_API_BASE_URL`                                   | Laravel API base URL if used by frontend configuration | Configuration-dependent | `https://api.example.test`   | frontend env/service scan; exact usage should be checked in `frontend/src/services/api.js` |
| `VITE_FIREBASE_*`                                     | Firebase web project/configuration values              | Optional for push       | `<firebase-web-placeholder>` | `frontend/src/firebase.js`/`.env`                                                          |
| `VITE_REVERB_*`                                       | Realtime host/key/port/scheme values                   | Optional for realtime   | `<realtime-placeholder>`     | `frontend/src/realtime/echo.js`, `frontend/.env.reverb.example`                            |
| `VITE_*` not documented in a tracked frontend example | Any additional names referenced by source              | Not confirmed           | `<placeholder>`              | No `frontend/.env.example` was found                                                       |

### Backend variables

| Variable                                                                                                                                           | Purpose                                       | Required                                                                | Safe format                                                        | Evidence                                                            |
| -------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------- | ----------------------------------------------------------------------- | ------------------------------------------------------------------ | ------------------------------------------------------------------- |
| `APP_KEY`, `APP_URL`, `APP_ENV`, `APP_DEBUG`                                                                                                       | Laravel application/runtime                   | `APP_KEY` required for normal operation; others configuration-dependent | `base64:<generated-key>` / `https://api.example.test`              | `backend/config/app.php`, Laravel setup script                      |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`                                                                 | Database connection                           | Required for selected database                                          | `<driver>` / `<host>` / `<database>` / `<username>` / `<password>` | `backend/config/database.php`                                       |
| `FRONTEND_URL`                                                                                                                                     | OAuth redirect/frontend origin                | Required for deployed social flow                                       | `https://app.example.test`                                         | `backend/config/services.php`                                       |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`                                                                                  | Google Socialite                              | Optional                                                                | `<oauth-client-id>` / `<secret>` / `<callback-url>`                | `backend/config/services.php`                                       |
| `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET`, `FACEBOOK_REDIRECT_URI`                                                                            | Facebook Socialite                            | Optional                                                                | `<oauth-client-id>` / `<secret>` / `<callback-url>`                | `backend/config/services.php`                                       |
| `AI_SERVICE_URL`, `AI_SERVICE_KEY`                                                                                                                 | Laravel-to-AI endpoint and shared key         | Optional for AI                                                         | `http://127.0.0.1:8100` / `<shared-secret>`                        | `backend/config/ai.php`, `AiModuleClient.php`, `AI_ENV_SNIPPET.txt` |
| `GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_BASE_URL`                                                                                                | Gemini chatbot                                | Optional                                                                | `<api-key>` / `<model>` / `https://...`                            | `backend/config/services.php`                                       |
| `GEOCODING_ENABLED`, `GEOCODING_BASE_URL`, `GEOCODING_CONTACT_EMAIL`, `GEOCODING_USER_AGENT`, `GEOCODING_TIMEOUT`, `GEOCODING_REQUESTS_PER_MINUTE` | Report reverse/geocoding integration          | Optional/configuration-dependent                                        | `true` / `https://...` / `<email>` / `<user-agent>` / `6` / `4`    | `backend/config/services.php`                                       |
| `FIREBASE_PROJECT_ID`, `FIREBASE_WEB_VAPID_KEY`                                                                                                    | Backend/runtime Firebase integration settings | Optional                                                                | `<project-id>` / `<vapid-key>`                                     | `backend/config/bfp_alert.php`                                      |
| `SMS_PROVIDER`, `SMS_API_KEY`                                                                                                                      | SMS integration settings                      | Optional; sending implementation not confirmed                          | `<provider>` / `<api-key>`                                         | `backend/config/bfp_alert.php`                                      |
| `REVERB_*`, `BROADCAST_*`                                                                                                                          | Realtime server/broadcaster settings          | Optional                                                                | `<placeholder>`                                                    | `backend/config/reverb.php`, `broadcasting.php`                     |
| `QUEUE_CONNECTION`, `CACHE_STORE`, `SESSION_DRIVER`, mail variables                                                                                | Laravel infrastructure                        | Configuration-dependent                                                 | `<driver>` / `<host>`                                              | corresponding `backend/config/*.php`                                |
| `BFP_REVIEW_CLAIM_MINUTES`, `BFP_DISPATCH_CLAIM_MINUTES`                                                                                           | Operational claim expiry defaults             | Optional                                                                | `15` / `20`                                                        | `backend/config/bfp_alert.php`                                      |

The backend source references environment-driven integrations beyond the sanitized example template. Exact frontend variable names beyond the tracked reverb example are **Not confirmed from the current source code** without exposing `.env` values.

### AI variables

| Variable                                | Purpose                                                    | Required                                 | Safe format                    | Evidence                                                    |
| --------------------------------------- | ---------------------------------------------------------- | ---------------------------------------- | ------------------------------ | ----------------------------------------------------------- |
| `BFP_AI_API_KEY`                        | Protects `/v1/analyze` when API-key enforcement is enabled | Required if `AI_REQUIRE_API_KEY=true`    | `<random-url-safe-secret>`     | `ai-module/app/config.py`, `main.py`, `ai-module/README.md` |
| `AI_REQUIRE_API_KEY`                    | Enables AI API-key enforcement                             | Optional                                 | `true`                         | `config.py`                                                 |
| `AI_MODEL_PATH`                         | ONNX model path loaded by the service                     | Required for the current ONNX deployment | `models/fire_smoke_yolov8n.onnx` | `config.py`, `Dockerfile`, `vercel.json`                 |
| `AI_MODEL_NAME`, `AI_MODEL_VERSION`, `AI_MODEL_SOURCE`, `AI_MODEL_LICENSE` | Model metadata returned by health/analysis | Optional | `<name>` / `<version>` / `<url>` / `<license>` | `config.py`, `main.py` |
| `AI_CONFIDENCE_THRESHOLD`, `AI_IOU_THRESHOLD`, `AI_IMAGE_SIZE`, `AI_DEVICE` | Inference preprocessing/NMS/device settings | Optional | `0.15` / `0.45` / `640` / `cpu` | `config.py`, `detector.py` |
| `AI_MAX_IMAGES`, `AI_MAX_FILE_BYTES`, `AI_MAX_MEGAPIXELS` | Request and image safety limits | Optional | `5` / `26214400` / `30` | `config.py`, `main.py`, `image_validation.py` |

## 8. Frontend Documentation

### Entry, routing, state, and layouts

`frontend/src/main.js` initializes Vue, the router, and the root `App` component. `frontend/src/App.vue` is the application shell and renders router content/global UI. `frontend/src/routes/index.js` defines public, citizen, operational, administrative, OAuth, safety, and fallback routes, with authentication/role checks based on `useAuth` and role constants. `frontend/src/composables/useAuth.js` restores `localStorage` session state, exposes computed role/permission helpers, synchronizes browser-tab changes, and clears invalid token/user pairs. `frontend/src/services/session.js` implements token/user replacement, expected-token protection, session-change events, and service-worker cache cleanup hooks.

The project does not contain Pinia dependency or Pinia store files. Shared state is implemented through composables, module-level Vue refs, browser storage, and service modules. `frontend/src/layouts/MainLayout.vue`, `CitizenLayout.vue`, and `AdminLayout.vue` provide page shells; `Navbar.vue`, `CitizenSidebar.vue`, and `Sidebar.vue` provide navigation. `useTheme.js`, `useI18n.js`, `useSessionTimeout.js`, and `useConnectivity.js` provide cross-page behavior.

### Views

The following route-level views were found. Access is determined by route configuration and backend response authorization; where a role cannot be proven from the view alone, it is stated as route-guard/configuration-dependent.

| File                                                                                                                                                                                              | Purpose and important behavior                                                                                                      |
| ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| `frontend/src/views/Home.vue`                                                                                                                                                                     | Public landing/dashboard entry; public announcements/incidents and report entry points.                                             |
| `frontend/src/views/Login.vue`                                                                                                                                                                    | Email/password and Google/Facebook login UI; calls `AuthService`, validates form, stores session, redirects by role.                |
| `frontend/src/views/Register.vue`                                                                                                                                                                 | Citizen registration and social-registration initiation; client validation and notification states.                                 |
| `frontend/src/views/OAuthCallback.vue`                                                                                                                                                            | Receives one-time social exchange result/error and completes frontend session.                                                      |
| `frontend/src/views/Report.vue`                                                                                                                                                                   | Public/guest report entry surface.                                                                                                  |
| `frontend/src/views/TermsPrivacy.vue`                                                                                                                                                             | Terms/privacy content.                                                                                                              |
| `frontend/src/views/NotFound.vue`                                                                                                                                                                 | Router fallback.                                                                                                                    |
| `frontend/src/views/CitizenDashboard.vue`                                                                                                                                                         | Citizen dashboard; report summaries, nearby/current data, notifications and realtime user updates.                                  |
| `frontend/src/views/CitizenReportIncident.vue`                                                                                                                                                    | Citizen multi-section report form with type, severity, description, risk details, location, media, validation, and offline support. |
| `frontend/src/views/CitizenMyReports.vue`                                                                                                                                                         | Citizen report list/tracking; user API and realtime updates.                                                                        |
| `frontend/src/views/CitizenReportDetails.vue`                                                                                                                                                     | Citizen-owned report details, status history, media, AI/status information as returned by API.                                      |
| `frontend/src/views/CitizenIncidentDetails.vue`                                                                                                                                                   | Citizen view of a linked verified incident.                                                                                         |
| `frontend/src/views/CitizenNearbyIncidents.vue`                                                                                                                                                   | Public/nearby incident map/list using location and public incident service.                                                         |
| `frontend/src/views/CitizenAnnouncements.vue`                                                                                                                                                     | Public announcements, comments/likes interaction.                                                                                   |
| `frontend/src/views/CitizenNotifications.vue`                                                                                                                                                     | In-app notification list/read state.                                                                                                |
| `frontend/src/views/CitizenProfile.vue`                                                                                                                                                           | Citizen profile updates.                                                                                                            |
| `frontend/src/views/CitizenSettings.vue`                                                                                                                                                          | Personal preferences, account/session/security settings and deletion request.                                                       |
| `frontend/src/views/CitizenLoginHistory.vue`                                                                                                                                                      | Citizen own login history.                                                                                                          |
| `frontend/src/views/CitizenHistory.vue`                                                                                                                                                           | Citizen history surface; exact distinction from report list is implementation-defined in the view.                                  |
| `frontend/src/views/CitizenHelp.vue`                                                                                                                                                              | Help/instructions.                                                                                                                  |
| `frontend/src/views/CitizenSafetyTips.vue`                                                                                                                                                        | Safety tip index using local data.                                                                                                  |
| `frontend/src/views/SafetyTipEmergencyKit.vue`, `SafetyTipEvacuation.vue`, `SafetyTipFireEscape.vue`, `SafetyTipFireExtinguisher.vue`, `SafetyTipMeetingPlace.vue`, `SafetyTipSmokeDetectors.vue` | Individual local safety articles.                                                                                                   |
| `frontend/src/views/AdminDashboard.vue`                                                                                                                                                           | Operational dashboard for BFP operational roles.                                                                                    |
| `frontend/src/views/AdminReports.vue`                                                                                                                                                             | Operational report queue/list, filtering, claim/review actions and realtime report updates.                                         |
| `frontend/src/views/AdminReportDetails.vue`                                                                                                                                                       | Review report details, evidence, AI assessment, information/reject/verify/attach actions.                                           |
| `frontend/src/views/AdminManualReport.vue`                                                                                                                                                        | Provincial decision-role manual report creation.                                                                                    |
| `frontend/src/views/AdminAiAssessments.vue`                                                                                                                                                       | AI assessment queue/list and health/status view.                                                                                    |
| `frontend/src/views/AdminIncidentDetails.vue`                                                                                                                                                     | Operational incident detail, status and dispatch-related information.                                                               |
| `frontend/src/views/AdminIncidents.vue`                                                                                                                                                           | Active/admin incident list and status updates.                                                                                      |
| `frontend/src/views/AdminIncidentRecords.vue`                                                                                                                                                     | Historical records, filters, record details, PDF/Excel export actions.                                                              |
| `frontend/src/views/AdminAnalytics.vue`                                                                                                                                                           | Dashboard metrics, date/station filters, charts and empty/error states.                                                             |
| `frontend/src/views/ProvincialDispatch.vue`                                                                                                                                                       | Provincial dispatch queue, claim/release/take-over/recommendation/station assignment actions.                                       |
| `frontend/src/views/StationAssignments.vue`                                                                                                                                                       | Municipal/provincial station assignment acceptance, decline, response composition.                                                  |
| `frontend/src/views/AdminStations.vue`                                                                                                                                                            | Station and resource management/readiness.                                                                                          |
| `frontend/src/views/AdminPersonnel.vue`                                                                                                                                                           | Personnel and truck management/readiness.                                                                                           |
| `frontend/src/views/AdminBarangays.vue`                                                                                                                                                           | Provincial barangay master-data management.                                                                                         |
| `frontend/src/views/AdminAnnouncements.vue`                                                                                                                                                       | Admin announcement CRUD, activation, media, comments/replies/likes.                                                                 |
| `frontend/src/views/BfpCommunication.vue`                                                                                                                                                         | Operational incident threads/messages.                                                                                              |
| `frontend/src/views/AdminNotifications.vue`                                                                                                                                                       | Admin notification surface.                                                                                                         |
| `frontend/src/views/AdminUsers.vue`                                                                                                                                                               | Scoped user management, role assignment, active status.                                                                             |
| `frontend/src/views/AdminLogs.vue`                                                                                                                                                                | Operational/security log browsing.                                                                                                  |
| `frontend/src/views/AdminProfile.vue`                                                                                                                                                             | Admin profile.                                                                                                                      |
| `frontend/src/views/AdminSettings.vue`                                                                                                                                                            | Personal, operational, system, and integration setting surfaces based on role.                                                      |
| `frontend/src/views/EasterEgg.vue`                                                                                                                                                                | Local interactive view using browser storage for theme/high score; not a system workflow.                                           |

Important reactive state, methods, child components, and API calls are local to each SFC and are delegated to the service modules below. All views use Vue `script setup`; no class-based component pattern was found.

### Components, composables, services, and utilities

| Area               | Files and responsibility                                                                                                                                                                                                                                                                                                                                                                   |
| ------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| AI UI              | `AdminAiAssessments.vue`, `AiAssessmentCard.vue`, `AiAssessmentDetailModal.vue`, `AiEvidencePreview.vue`; render queue, scores, evidence and detail/error states.                                                                                                                                                                                                                          |
| Reporting/maps     | `IncidentForm.vue`, `IncidentLocationPicker.vue`, `IncidentMap.vue`, `PublicIncidentMap.vue`, `OfflineLocationSelector.vue`, `Map.vue`, `IncidentCard.vue`, `EvidencePreviewModal.vue`, `SecureReportMedia.vue`, `PendingReportUploads.vue`.                                                                                                                                               |
| Announcements/chat | `AnnouncementCommentsModal.vue`, `AnnouncementComposerModal.vue`, `ChatBot.vue`, `SafetyTipArticle.vue`.                                                                                                                                                                                                                                                                                   |
| Layout/feedback    | `Navbar.vue`, `Sidebar.vue`, `CitizenSidebar.vue`, `PageHeaderBar.vue`, `PageSkeleton.vue`, `StatusBadge.vue`, `NotificationModal.vue`, `ConfirmationModal.vue`, `Modal.vue`, `ConnectivityIndicator.vue`.                                                                                                                                                                                 |
| Push               | `PushNotificationHost.vue`, `PushSettingsCard.vue`, `usePushNotifications.js`, `firebase.js`, `frontend/public/firebase-messaging-sw.js`.                                                                                                                                                                                                                                                  |
| Composables        | `useAuth.js`, `useConnectivity.js`, `useI18n.js`, `useOfflineReportForm.js`, `usePushNotifications.js`, `useSessionTimeout.js`, `useTheme.js`.                                                                                                                                                                                                                                             |
| Services           | `api.js`, `auth.js`, `reports.js`, `incidents.js`, `dashboard.js`, `analytics.js`, `incidentRecords.js`, `operations.js`, `directory.js`, `users.js`, `logs.js`, `announcements.js`, `notifications.js`, `userNotifications.js`, `notificationDevices.js`, `settings.js`, `barangays.js`, `chatbot.js`, `aiAssessments.js`, `offlineReportStore.js`, `offlineReportSync.js`, `session.js`. |
| Utilities          | `validators.js`, `helpers.js`, `incidentUi.js`.                                                                                                                                                                                                                                                                                                                                            |
| Styling/data       | `style.css`, `preferences.css`, `styles/bfpTypography.css`, `data/orientalMindoroLocations.json`, `data/safetyTips.js`, `data/sampleIncidents.js`, `assets/*`.                                                                                                                                                                                                                             |

### API, forms, loading, errors, and offline UI

`frontend/src/services/api.js` centralizes Axios base URL and auth headers. `auth.js` implements login/register/social redirect/exchange/profile/password/logout calls. Report services use JSON or multipart payloads and `offlineReportStore.js`/`offlineReportSync.js` preserve pending drafts/media and retry synchronization. Validators are in `utils/validators.js`. Views generally expose reactive `loading`, `errors`, notifications, and empty states; exact per-view behavior is in the corresponding SFC.

Role-based navigation is implemented in `Sidebar.vue`, `CitizenSidebar.vue`, `routes/index.js`, and `constants/roles.js`. `constants/roles1.js` is an older conflicting role definition and appears unused by the current imports; it is retained in the file inventory as a risk. `frontend/src/realtime/echo.js` provides `subscribeUser`, `subscribeOperations`, and `subscribePublicIncidents`; listeners are present in dashboard/report/incident/nearby/notification/dispatch/communication views.

## 9. Backend Documentation

### Application structure

Laravel bootstrapping is in `backend/bootstrap/app.php` and `providers.php`; route files are under `backend/routes/`; configuration is under `backend/config/`; the HTTP boundary is under `backend/app/Http/`; Eloquent models are under `backend/app/Models/`; workflows/external integrations are under `backend/app/Services/`; events/jobs/exceptions/providers/support are under their respective directories.

### Controllers and services

| Class/file                                                                                                        | Responsibility and important collaborators                                                                                                                                                           |
| ----------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `AuthController`                                                                                                  | Register, login, BFP login, current user, profile/password changes, logout; Sanctum tokens, `User`, logs, role/user response data.                                                                   |
| `SocialAuthController`                                                                                            | Google/Facebook redirect/callback and one-time exchange; Socialite, sessions, `SocialAccount`, citizen-only registration safeguards.                                                                 |
| `PublicReportController`, `CitizenReportController`, `AdminReportController`                                      | Guest/public, citizen-owned, and operational report creation/list/detail/update/submit and review decisions. Delegate to report workflow, geocoder, media, AI, incident workflow.                    |
| `AiAssessmentController`                                                                                          | AI assessment list/detail/health/report view/reanalysis; `AiAssessmentService`, `AiModuleClient`, security logs.                                                                                     |
| `IncidentController`, `IncidentRecordsController`                                                                 | Public/citizen/admin incident access, status updates, records and exports.                                                                                                                           |
| `DispatchController`, `StationOperationsController`                                                               | Dispatch claims/release/takeover/recommendations/station assignment and station/personnel/truck/resource operations.                                                                                 |
| `DashboardController`, `AnalyticsController`                                                                      | Operational dashboard and metrics/filter scopes.                                                                                                                                                     |
| `AnnouncementController`                                                                                          | Public/admin announcement CRUD, activation, image, comments, replies, likes.                                                                                                                         |
| `UserManagementController`, `UserSettingsController`, `SystemSettingsController`, `OperationalSettingsController` | Role-scoped account administration and settings.                                                                                                                                                     |
| `NotificationDeviceController`, `UserNotificationController`                                                      | FCM device registration/revocation and persisted notifications/read state.                                                                                                                           |
| `ReportMediaController`                                                                                           | Authorization-protected private report media response.                                                                                                                                               |
| `BfpCommunicationController`                                                                                      | Operational threads, messages, and incident communications.                                                                                                                                          |
| `OperationalDirectoryController`, `BarangayController`, `LogController`                                           | Directory, barangay master data, security/operational logs.                                                                                                                                          |
| `ChatbotController`                                                                                               | Validates and delegates chatbot requests to `ChatbotService`.                                                                                                                                        |
| `Api/Admin/*`, `Api/Guest/*`, `Api/User/*` controllers                                                            | Additional namespaced controller surfaces present in source; their route usage should be reviewed because primary `routes/api.php` uses non-namespaced counterparts for many same-domain operations. |

Services: `ReportWorkflowService`, `IncidentWorkflowService`, and `DispatchWorkflowService` implement lifecycle transitions; `AiAssessmentService` and `AiModuleClient` integrate AI; `GeoService`/`ReportLocationGeocoder` geocode; `RealtimeService` broadcasts; `UserNotificationService` persists/delivers notification work; `StationReadinessService` computes readiness; `DispatchAdvisorService` recommends; `ChatbotService`, `EmergencyIntentService`, and `GeminiService` implement chatbot behavior; `SettingsService` handles settings; `SecurityLogService` records security events.

Middleware includes `RequireRole.php` (active-account and exact role checks), `AdminMiddleware.php`, and `UserMiddleware.php`. Requests include `SendChatMessageRequest.php`; no complete set of dedicated Form Request classes was found. API resources include `IncidentResource`, `ReportResource`, `ReportAiAssessmentResource`, and `UserNotificationResource`.

Events are `OperationsIncidentUpdated`, `OperationsReportUpdated`, `PublicIncidentUpdated`, and `UserNotificationCreated`. Job `AnalyzeReportEvidence` performs queued/after-response AI processing. Console command `BackfillAiAssessments` repairs/backfills assessment state. `AiModuleException` represents integration failures. `AppServiceProvider` supplies application bindings/boot behavior.

### Models

Models are `AccountDeletionRequest`, `Announcement`, `AnnouncementComment`, `AnnouncementCommentLike`, `AnnouncementLike`, `AuditLog`, `Barangay`, `ChatConversation`, `ChatMessage`, `DispatchRecommendation`, `EmergencyResponse`, `FireTruck`, `Incident`, `IncidentAssignment`, `IncidentMessage`, `IncidentStationAssignment`, `IncidentStatusHistory`, `LoginLog`, `NotificationDevice`, `Report`, `ReportAiAssessment`, `ReportAiEvidenceResult`, `ReportMedia`, `ReportStatusHistory`, `SocialAccount`, `Station`, `StationResource`, `SystemSetting`, `User`, `UserNotification`, and `UserSetting`. Their relationships are defined in model files and mirror the migration tables in section 12. `User` uses Sanctum tokens, hashed passwords, hidden password/token fields, role labels, and appended permissions. `Report` stores ownership, location, evidence, lifecycle, offline, review, and decision snapshot fields.

## 10. Authentication and Authorization

### Flows

1. Traditional citizen registration uses `POST /api/auth/register`; email/password login uses `POST /api/auth/login`.
2. BFP login uses `POST /api/auth/bfp-login` and role checks in `AuthController`.
3. Social redirect/callback routes are `/auth/social/{provider}/redirect` and `/auth/social/{provider}/callback`; provider values are controlled by `SocialAuthController`.
4. Social registration creates citizen accounts only under the callback/session intent rules. Existing BFP email addresses are not automatically linked according to `SocialCitizenAuthTest`.
5. The callback redirects to the frontend with a one-time code; `POST /api/auth/social/exchange` exchanges it once for a Sanctum token. Reuse is rejected in tests.
6. `GET /api/auth/user` restores current server-side user data after refresh. Frontend stores token/user in local storage and validates the pair in `session.js`.
7. Logout calls `POST /api/auth/logout` and clears stored frontend state. Password change is `PUT /api/auth/password`.

```mermaid
sequenceDiagram
  participant U as User
  participant V as Vue frontend
  participant L as Laravel
  participant O as Google/Facebook
  U->>V: Submit login or social intent
  V->>L: Password login or redirect request
  L->>O: OAuth authorization
  O-->>L: Provider callback
  L->>L: Validate intent, provider identity, terms, account rules
  L-->>V: One-time exchange code or error redirect
  V->>L: POST /api/auth/social/exchange
  L-->>V: Sanctum token and user
  V->>L: GET /api/auth/user after refresh
  L-->>V: Current active user and permissions
```

### Role matrix

| Role identifier                | Frontend scope                                                                             | Backend scope confirmed                                                                                                                |
| ------------------------------ | ------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------- |
| `guest`                        | Public routes/report entry only                                                            | No authenticated role; public report/chatbot/announcements/incidents                                                                   |
| `citizen`                      | Citizen dashboard, reports, incidents, announcements, notifications, settings, safety      | Own reports/settings/deletion/interactions; no admin routes                                                                            |
| `bfp_personnel`                | Operational dashboard, assigned/read-only operations, records/analytics/maps/notifications | Operational read access and assigned incident updates; no report verification/dispatch decisions                                       |
| `municipal_bfp_administrator`  | Station management, station assignments, local announcements, operational pages            | Station personnel/trucks/resources, accept/decline/compose station response, local announcements, scoped users/settings as implemented |
| `provincial_operations_admin`  | Report verification and provincial dispatch                                                | Claim/review/verify/reject/request information/merge/encode and dispatch coordination                                                  |
| `provincial_bfp_administrator` | Provincial supervision, stations, barangays, users, announcements, settings                | Supervises provincial operations, takeovers, station/barangay management, announcements, operational settings                          |
| `system_administrator`         | Users, system settings, logs                                                               | Technical user/system/security/integration/backups permissions in `Roles`; route/controller enforcement is role-scoped                 |
| `bfp_administrator`            | Legacy/current compatibility value differs by file                                         | `Roles::BFP_ADMINISTRATOR` aliases municipal; legacy literal is retained for old tokens/routes                                         |

The backend uses `auth:sanctum` and `role:*` groups. `RequireRole` deletes tokens for inactive users and returns 401/403. `User` methods include `hasRole`, `hasAnyRole`, `hasPermission`, and role-specific helpers. Frontend route guards are not a security boundary; backend authorization is authoritative.

Protection confirmed: stored user/token mismatch cleanup, expected-token replacement, inactive-account token deletion, exact role middleware, one-time social exchange, ownership/scoped queries in tested workflows, hashed passwords, hidden password/remember token, and throttles on public report, citizen report, chatbot, and social exchange routes. Missing/not confirmed: comprehensive rate limiting on all authentication endpoints, documented CSRF strategy for bearer-token SPA use, verified token expiry enforcement in frontend, and a single canonical role module.

## 11. Roles and Permissions

`backend/app/Support/Roles.php` is canonical on the backend. It defines `CITIZEN`, `BFP_PERSONNEL`, `MUNICIPAL_BFP_ADMINISTRATOR`, `PROVINCIAL_OPERATIONS_ADMIN`, `PROVINCIAL_BFP_ADMINISTRATOR`, `SYSTEM_ADMINISTRATOR`, compatibility alias `BFP_ADMINISTRATOR`, and `LEGACY_BFP_ADMINISTRATOR`. Permission arrays include account permissions, citizen reporting/drafts/alerts/chatbot, operational viewing/updates, report review decisions, dispatch, station/resource management, announcement management, analytics/logs/records, technical users/settings/integrations/backups/security.

| Capability                         | Citizen  | BFP personnel  | Municipal admin     | Provincial operations                 | Provincial BFP admin             | System admin                     |
| ---------------------------------- | -------- | -------------- | ------------------- | ------------------------------------- | -------------------------------- | -------------------------------- |
| Own profile/settings               | Yes      | Yes            | Yes                 | Yes                                   | Yes                              | Yes                              |
| Create/manage own reports          | Yes      | No confirmed   | No confirmed        | Manual report route                   | Manual report route              | No operational report permission |
| View operational reports/incidents | No       | Yes            | Yes                 | Yes                                   | Yes                              | Not via operational role group   |
| Verify/reject/request information  | No       | No             | No                  | Yes                                   | Yes                              | No                               |
| Provincial dispatch                | No       | No             | No                  | Yes                                   | Yes                              | No                               |
| Station/team/resources             | No       | Readiness only | Own station scope   | Readiness                             | Province-wide station management | Not confirmed                    |
| Announcements                      | Interact | No confirmed   | Local               | No confirmed                          | Province-wide                    | No confirmed                     |
| User management                    | No       | No             | BFP personnel scope | No direct user-management route group | Admin scopes                     | Technical/system scope           |
| Global settings                    | No       | No             | No                  | No                                    | No                               | Yes                              |

Station/province restrictions are enforced in controller/service queries and tested for analytics/records. Exact access for every page must follow `frontend/src/routes/index.js` and backend route middleware; guest has no server role record confirmed.

## 12. Database Documentation

### Entity relationship diagram

```mermaid
erDiagram
  USERS ||--o{ REPORTS : submits
  USERS ||--o{ SOCIAL_ACCOUNTS : has
  USERS ||--o{ LOGIN_LOGS : creates
  USERS ||--o{ AUDIT_LOGS : creates
  USERS ||--o{ USER_NOTIFICATIONS : receives
  USERS ||--o{ NOTIFICATION_DEVICES : owns
  USERS }o--|| STATIONS : belongs_to
  REPORTS ||--o{ REPORT_MEDIA : contains
  REPORTS ||--o{ REPORT_STATUS_HISTORIES : records
  REPORTS ||--o{ REPORT_AI_ASSESSMENTS : assesses
  REPORTS }o--o| INCIDENTS : attaches
  INCIDENTS ||--o{ INCIDENT_STATUS_HISTORIES : records
  INCIDENTS ||--o{ INCIDENT_STATION_ASSIGNMENTS : dispatches
  INCIDENTS ||--o{ INCIDENT_ASSIGNMENTS : assigns
  INCIDENTS ||--o{ INCIDENT_MESSAGES : discusses
  STATIONS ||--o{ FIRE_TRUCKS : operates
  STATIONS ||--o{ STATION_RESOURCES : owns
  ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_COMMENTS : has
  ANNOUNCEMENTS ||--o{ ANNOUNCEMENT_LIKES : has
  ANNOUNCEMENT_COMMENTS ||--o{ ANNOUNCEMENT_COMMENT_LIKES : has
  CHAT_CONVERSATIONS ||--o{ CHAT_MESSAGES : contains
```

### Tables and model mapping

| Table                                                           | Purpose; model; key fields/statuses                                                                       |
| --------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `users`                                                         | Accounts, role/profile/station/activation/login fields; `User`; roles in `Roles.php`.                     |
| `password_reset_tokens`, `sessions`                             | Laravel auth/session support; framework-managed; no custom model.                                         |
| `cache`, `cache_locks`                                          | Laravel cache support.                                                                                    |
| `jobs`, `job_batches`, `failed_jobs`                            | Queue support.                                                                                            |
| `personal_access_tokens`                                        | Sanctum tokens.                                                                                           |
| `incidents`                                                     | Official incidents, priority/severity/status/location/station data; `Incident`.                           |
| `reports`                                                       | Guest/citizen/manual reports, location, evidence, verification, offline and decision snapshots; `Report`. |
| `stations`                                                      | Fire stations, geographic scope, operating status and administrator.                                      |
| `announcements`                                                 | Public/admin announcements, activation, priority, media.                                                  |
| `announcement_comments`                                         | Comments/replies via `parent_id`.                                                                         |
| `announcement_likes`, `announcement_comment_likes`              | User likes and uniqueness constraints.                                                                    |
| `chat_conversations`, `chat_messages`, `emergency_responses`    | Chat history and database-controlled emergency responses.                                                 |
| `login_logs`, `audit_logs`                                      | Security and operational audit history.                                                                   |
| `user_settings`, `system_settings`, `account_deletion_requests` | Personal/system settings and citizen deletion workflow.                                                   |
| `notification_devices`, `user_notifications`                    | FCM/browser device association and in-app notification persistence/read state.                            |
| `report_media`, `report_status_histories`                       | Private evidence metadata and report lifecycle history.                                                   |
| `report_ai_assessments`, `report_ai_evidence_results`           | Current/versioned AI summary and per-image results.                                                       |
| `fire_trucks`, `station_resources`                              | Station response resources.                                                                               |
| `incident_station_assignments`, `incident_assignments`          | Dispatch station/team and personnel assignment chains.                                                    |
| `incident_status_histories`, `incident_messages`                | Incident audit/status and BFP communication.                                                              |
| `social_accounts`                                               | Provider identities linked to users.                                                                      |
| `barangays`                                                     | Province/municipality/barangay coverage master data and active status.                                    |

### Migration history

| Migration family            | Effect                                                                                                      |
| --------------------------- | ----------------------------------------------------------------------------------------------------------- |
| `0001_01_01_*`              | Users, cache, jobs framework tables                                                                         |
| `2026_01_29_061859`         | Sanctum personal access tokens                                                                              |
| `2026_01_29_061915`         | Incidents                                                                                                   |
| `2026_01_29_061916`         | Reports and stations                                                                                        |
| `2026_01_29_061917`         | Announcements                                                                                               |
| `2026_04_25_000001..000003` | User/announcement expansion and comments                                                                    |
| `2026_08_03_000001..000003` | Chat conversations/messages and emergency responses                                                         |
| `2026_08_04_000001..000004` | Roles/profile, login logs, audit logs                                                                       |
| `2026_08_06_000001..000003` | User/system settings and deletion requests                                                                  |
| `2026_08_07_000001`         | Notification devices                                                                                        |
| `2026_08_08_000001..000011` | Station/users/incidents/reports expansion, media, histories, assignments, notifications, announcement likes |
| `2026_08_09_000001..000004` | Comment nesting/likes and AI assessment/evidence                                                            |
| `2026_08_10_000001..000005` | Provincial roles/decision snapshots/station dispatch/messages/role constraint                               |
| `2026_08_12_000001`         | Social accounts                                                                                             |
| `2026_08_14_000001`         | Offline report synchronization fields                                                                       |
| `2026_08_15_000001..000002` | Structured report location and password-login flag                                                          |
| `2026_08_24_000001`         | Barangays                                                                                                   |

Important constraints include foreign keys/indexes declared in migrations, unique provider identities, unique likes, indexed statuses/geography/timestamps, and role check synchronization. A complete per-column type/null/default transcription is available directly in each migration; this documentation records the domain inventory without copying every migration line. Any model property not represented by the migration chain is a review risk; no additional missing field was conclusively proven by the repository scan beyond inconsistencies listed in section 27.

## 13. API Reference

Laravel inspection command executed: `php artisan route:list --except-vendor` on 2026-11-14; it reported 125 routes. Middleware shown below is inherited from route groups unless stated.

### Public and authentication routes

| Method   | URI                                | Handler                               | Middleware/roles                      |
| -------- | ---------------------------------- | ------------------------------------- | ------------------------------------- |
| POST     | `/api/auth/register`               | `AuthController@register`             | public; throttling not shown on route |
| POST     | `/api/auth/login`                  | `AuthController@login`                | public                                |
| POST     | `/api/auth/bfp-login`              | `AuthController@bfpLogin`             | public                                |
| POST     | `/api/auth/social/exchange`        | `SocialAuthController@exchange`       | `throttle:10,1`                       |
| POST     | `/api/chatbot/message`             | `ChatbotController@message`           | `throttle:20,1`                       |
| GET      | `/api/announcements`               | `AnnouncementController@index`        | public                                |
| POST     | `/api/reports`                     | `PublicReportController@store`        | `throttle:5,10`                       |
| GET      | `/api/public/incidents`            | `PublicReportController@incidents`    | public                                |
| GET      | `/api/public/incidents/{incident}` | `PublicReportController@showIncident` | public                                |
| GET/HEAD | `/auth/social/{provider}/redirect` | `SocialAuthController@redirect`       | web route                             |
| GET/HEAD | `/auth/social/{provider}/callback` | `SocialAuthController@callback`       | web route                             |
| GET/HEAD | `/`, `/login`, `/register`         | `routes/web.php`                      | web routes                            |

### Authenticated account/notification/settings routes

All rows in this table use `auth:sanctum`; deletion-request rows additionally use `role:citizen`.

| Method          | URI                                      | Handler                                                                |
| --------------- | ---------------------------------------- | ---------------------------------------------------------------------- |
| GET             | `/api/auth/user`                         | `AuthController@user`                                                  |
| PUT             | `/api/auth/profile`                      | `AuthController@updateProfile`                                         |
| PUT             | `/api/auth/password`                     | `AuthController@changePassword`                                        |
| POST            | `/api/auth/logout`                       | `AuthController@logout`                                                |
| GET             | `/api/auth/my-login-history`             | `LogController@myLoginHistory`                                         |
| GET             | `/api/report-media/{media}`              | `ReportMediaController@show`                                           |
| GET             | `/api/notifications`                     | `UserNotificationController@index`                                     |
| PATCH           | `/api/notifications/{notification}/read` | `UserNotificationController@markRead`                                  |
| POST            | `/api/notifications/read-all`            | `UserNotificationController@markAllRead`                               |
| GET/POST        | `/api/notification-devices`              | `NotificationDeviceController@index/store`                             |
| DELETE          | `/api/notification-devices/current`      | `NotificationDeviceController@revokeCurrentByToken`                    |
| GET/PUT/DELETE  | `/api/settings/me`                       | `UserSettingsController@show/update/reset`                             |
| GET             | `/api/settings/runtime`                  | `UserSettingsController@runtime`                                       |
| POST            | `/api/settings/sign-out-other-devices`   | `UserSettingsController@signOutOtherDevices`                           |
| GET             | `/api/settings/export`                   | `UserSettingsController@export`                                        |
| GET/POST/DELETE | `/api/settings/account-deletion-request` | `UserSettingsController@deletionStatus/requestDeletion/cancelDeletion` |

### Citizen routes

All use `auth:sanctum` and `role:citizen`; citizen report creation also has `throttle:10,10`.

| Method      | URI                                         | Handler                               |
| ----------- | ------------------------------------------- | ------------------------------------- |
| GET         | `/api/citizen/dashboard`                    | `CitizenReportController@dashboard`   |
| GET         | `/api/citizen/reports`                      | `CitizenReportController@index`       |
| POST        | `/api/citizen/reports`                      | `CitizenReportController@store`       |
| GET         | `/api/citizen/reports/{report}`             | `CitizenReportController@show`        |
| POST        | `/api/citizen/reports/{report}`             | `CitizenReportController@update`      |
| POST        | `/api/citizen/reports/{report}/submit`      | `CitizenReportController@submitDraft` |
| DELETE      | `/api/citizen/reports/{report}`             | `CitizenReportController@destroy`     |
| GET         | `/api/citizen/incidents/{incident}`         | `IncidentController@citizenShow`      |
| POST/DELETE | `/api/announcements/{announcement}/like`    | `AnnouncementController@like/unlike`  |
| POST        | `/api/announcements/{announcement}/comment` | `AnnouncementController@addComment`   |

### Operational/admin routes

All rows use `auth:sanctum` and an operational `role` group unless a narrower role is stated.

| Method   | URI                                                            | Handler                                                   |
| -------- | -------------------------------------------------------------- | --------------------------------------------------------- |
| GET      | `/api/admin/dashboard`                                         | `DashboardController@admin`                               |
| GET      | `/api/admin/analytics`                                         | `AnalyticsController@index`                               |
| GET      | `/api/admin/records`                                           | `IncidentRecordsController@index`                         |
| GET      | `/api/admin/records/export`                                    | `IncidentRecordsController@export`                        |
| GET      | `/api/admin/records/{incident}`                                | `IncidentRecordsController@show`                          |
| GET      | `/api/admin/reports`                                           | `AdminReportController@index`                             |
| GET/POST | `/api/admin/reports/{report}`                                  | `AdminReportController@show` / report method routes below |
| GET      | `/api/admin/ai-assessments`                                    | `AiAssessmentController@index`                            |
| GET      | `/api/admin/ai-assessments/health`                             | `AiAssessmentController@health`                           |
| GET      | `/api/admin/ai-assessments/{assessment}`                       | `AiAssessmentController@show`                             |
| GET      | `/api/admin/reports/{report}/ai-assessment`                    | `AiAssessmentController@showForReport`                    |
| GET      | `/api/admin/incidents`                                         | `IncidentController@adminIndex`                           |
| GET      | `/api/admin/incidents/{incident}`                              | `IncidentController@adminShow`                            |
| PATCH    | `/api/admin/incidents/{incident}/status`                       | `IncidentController@updateStatus`                         |
| GET      | `/api/admin/directory/stations`                                | `OperationalDirectoryController@stations`                 |
| GET      | `/api/admin/directory/personnel`                               | `OperationalDirectoryController@personnel`                |
| GET      | `/api/admin/operations/stations`                               | `StationOperationsController@index`                       |
| GET      | `/api/admin/operations/stations/{station}/personnel`           | `StationOperationsController@personnel`                   |
| GET      | `/api/admin/operations/stations/{station}/trucks`              | `StationOperationsController@trucks`                      |
| GET      | `/api/admin/operations/stations/{station}/resources`           | `StationOperationsController@resources`                   |
| GET      | `/api/admin/communications/threads`                            | `BfpCommunicationController@threads`                      |
| GET/POST | `/api/admin/communications/incidents/{incident}/messages`      | `BfpCommunicationController@messages/send`                |
| GET/POST | `/api/admin/dispatch`                                          | `DispatchController@index` / related action routes        |
| GET      | `/api/admin/dispatch/{incident}`                               | `DispatchController@show`                                 |
| POST     | `/api/admin/dispatch/{incident}/claim`                         | `DispatchController@claim`                                |
| POST     | `/api/admin/dispatch/{incident}/release`                       | `DispatchController@release`                              |
| POST     | `/api/admin/dispatch/{incident}/recommendations`               | `DispatchController@recommend`                            |
| POST     | `/api/admin/dispatch/{incident}/stations`                      | `DispatchController@assignStations`                       |
| GET      | `/api/admin/station-assignments`                               | `StationOperationsController@assignments`                 |
| POST     | `/api/admin/station-assignments/{assignment}/accept`           | `DispatchController@acceptStation`                        |
| POST     | `/api/admin/station-assignments/{assignment}/decline`          | `DispatchController@declineStation`                       |
| POST     | `/api/admin/station-assignments/{assignment}/compose-response` | `DispatchController@composeResponse`                      |

### Narrow role routes

| Role                                                                                      | Routes                                                                                                                                                                       |
| ----------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `provincial_operations_admin`, `provincial_bfp_administrator`                             | `POST /api/admin/reports/manual`; reanalyze/start-review/release-review/request-information/reject/verify/attach; dispatch index/show/claim/release/recommendations/stations |
| `provincial_bfp_administrator`                                                            | report/dispatch take-over; station create/update; all barangay CRUD; operational settings                                                                                    |
| `municipal_bfp_administrator`, `provincial_bfp_administrator`                             | station assignment accept/decline/compose; personnel/truck/resource writes                                                                                                   |
| `municipal_bfp_administrator`, legacy `bfp_administrator`, `provincial_bfp_administrator` | admin announcement CRUD/toggle/comment reply/comment likes                                                                                                                   |
| `municipal_bfp_administrator`, `provincial_bfp_administrator`, `system_administrator`     | user list/create/show/update/toggle-active and logs                                                                                                                          |
| `system_administrator`                                                                    | system settings show/update/reset                                                                                                                                            |

Request validation, responses, and error statuses are implemented in each controller/service; no single OpenAPI contract exists. Common confirmed errors are 401 unauthenticated, 403 role/inactive, 404 scoped resource not found, 422 validation/business rejection, 502 invalid AI response, and 503 unavailable/configuration-dependent AI.

## 14. AI Module

`ai-module/app/main.py` creates FastAPI application `BFP-Alert AI Incident Assessment`, version `1.0.0`, with `GET /health` and protected `POST /v1/analyze`. Requests contain multipart `images`, `reported_severity`, `people_at_risk`, and optional `report_reference`. The reference is intentionally discarded and not logged/stored. Images are decoded/validated by `image_validation.py`; `detector.py` performs letterbox preprocessing, ONNX Runtime inference, class-aware NMS, and normalized bounding-box conversion; `schemas.py` defines `HealthResponse`, `AnalysisResponse`, `EvidenceResult`, `OverallResult`, and `ModelInfo`; `confidence.py` summarizes strongest fire/smoke detection.

The service accepts JPEG/PNG/WebP evidence, returns per-image status/confidences/normalized boxes and overall visual/fire/smoke confidence, positive evidence count, reasons, summary, and suggested priority. Thresholds in `confidence.py` are `0.25` evidence, `0.35` medium, `0.65` high, and `0.80` fire critical; reported severity and `people_at_risk` can raise suggested priority. The score is not calibrated incident probability and does not verify or dispatch.

Laravel `AiImagePreparer` reads private report media, validates dimensions and formats, and converts supported evidence to bounded JPEG streams before `AiModuleClient` uploads at most five images to `config('ai.url')/v1/analyze`. The client sends the shared `X-BFP-AI-Key` when configured, validates response indexes, preserves per-image preparation failures, and translates connection/HTTP/invalid-payload failures into `AiModuleException`. `AiAssessmentService` persists assessment/evidence rows and broadcasts completion/failure updates. `AnalyzeReportEvidence` is dispatched after the response; admin pages use `AiAssessmentController` and frontend AI components.

Without compatible images, Laravel records `no_visual_evidence`; the UI uses `N/A`, not 0%. AI availability is not a prerequisite for storing a report according to the AI README and workflow code. The current service uses CPU ONNX Runtime and the bundled `fire_smoke_yolov8n.onnx`; the Docker/Vercel deployment explicitly includes that file. The model's original `.pt` artifact and provenance remain in the repository, but inference does not use PyTorch/Ultralytics. Model limitations are explicitly the fire/smoke class scope, image quality dependence, non-calibrated score, and advisory nature.

## 15. Incident Reporting Lifecycle

| Stage                                     | Confirmed source responsibility                                                                                                                           |
| ----------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1. Open form                              | `Home.vue`, `Report.vue`, `CitizenReportIncident.vue`, route config                                                                                       |
| 2-4. Location/map/validation              | `IncidentLocationPicker.vue`, `OfflineLocationSelector.vue`, `validators.js`, report services; backend `ReportLocationGeocoder` and controller validation |
| 5. Media capture/upload                   | `IncidentForm.vue`, evidence preview/upload components, `reports.js`, `ReportMediaController`, `ReportMedia`                                              |
| 6-8. Offline draft/browser storage        | `useOfflineReportForm.js`, `offlineReportStore.js`, `offlineReportSync.js`, service worker and local storage/IndexedDB code as implemented                |
| 9. Idempotency                            | report offline fields include `client_submission_id`/`upload_identifier` references in source; backend synchronization tests cover duplicate behavior     |
| 10. Backend validation                    | public/citizen/admin report controllers, request/service validation                                                                                       |
| 11. Media persistence                     | Laravel private `report-media` disk and `ReportMedia` model                                                                                               |
| 12. AI                                    | `AnalyzeReportEvidence`, `AiAssessmentService`, AI FastAPI service                                                                                        |
| 13-15. Review                             | `AdminReports.vue`, `AdminReportDetails.vue`, `AdminReportController`, `ReportWorkflowService`                                                            |
| 16. Conversion/linking                    | report verify/attach and `IncidentWorkflowService`; exact transition depends on controller action                                                         |
| 17-19. Dispatch/assignment/status         | dispatch/station controllers/services, incident/assignment models/events                                                                                  |
| 20-22. Resolution/notifications/analytics | incident status, `UserNotificationService`, notification models/events, analytics/records controllers/views                                               |

```mermaid
sequenceDiagram
  participant C as Guest/Citizen
  participant F as Vue report form
  participant S as Offline store
  participant L as Laravel
  participant A as AI service
  participant B as BFP reviewer
  participant D as Dispatch
  C->>F: Enter incident, location, severity, media
  alt Offline
    F->>S: Save draft and original timestamp
    S-->>F: Pending/failed status
    F->>L: Retry when connectivity returns
  else Online
    F->>L: Submit report and media
  end
  L->>L: Validate, persist, geocode/media
  L->>A: Analyze compatible evidence
  A-->>L: Advisory assessment or failure/no evidence
  L-->>B: Queue/report update
  B->>L: Claim, verify/reject/request information/attach
  L->>D: Create/update dispatch work for verified incident
  D->>L: Assign station, personnel, truck, status
  L-->>C: In-app/push/realtime status where configured
```

## 16. Offline and Low-Connectivity Functionality

`frontend/public/sw.js` caches only the application shell/assets for the frontend origin and explicitly excludes requests with `Authorization` or `/api/`, `/auth/`, `/sanctum/` paths. It removes legacy caches and sensitive entries. `frontend/public/manifest.webmanifest` and icons support installable PWA behavior. The service worker cannot provide authenticated API data offline.

`offlineReportStore.js` uses IndexedDB database `bfp-alert-offline-reports` with a `reports` object store keyed by `clientSubmissionId`; `offlineReportSync.js` and `useOfflineReportForm.js` implement draft/pending/uploading/failed states, exponential retry scheduling, and online/service-worker-triggered synchronization. The repository contains report fields for `client_submission_id`, `offline_created_at`, `synced_at`, and `original_reported_at` as used by synchronization code/tests. Guest, citizen, and authorized BFP manual-report drafts have separate owner keys; authenticated synchronization still requires a valid session when the backend route requires it.

Confirmed protections include exclusion of auth/API requests from service-worker caching, session cleanup on logout/account replacement, and backend duplicate/idempotency tests. Exact browser database technology and every retry timing must be read from the implementation; no claim of offline map tiles or offline AI is made. Offline submissions cannot complete remote validation, media persistence, AI, realtime, Firebase, or geocoding until connectivity returns.

## 17. Realtime Coordination

Backend events: `OperationsIncidentUpdated`, `OperationsReportUpdated`, `PublicIncidentUpdated`, and `UserNotificationCreated`. Channel authorization is in `backend/routes/channels.php`; broadcaster configuration is in `backend/config/broadcasting.php`/`reverb.php`. Frontend subscriptions are in `frontend/src/realtime/echo.js` and are used by operational report/incident/dispatch/communication pages, citizen dashboards/history/details/notifications/nearby incidents, and `Sidebar.vue`.

| Event                       | Backend source                                        | Frontend listener surface                                                      |
| --------------------------- | ----------------------------------------------------- | ------------------------------------------------------------------------------ |
| `OperationsIncidentUpdated` | event class dispatched by incident/dispatch workflows | `AdminIncidents.vue`, incident detail/dispatch views via `subscribeOperations` |
| `OperationsReportUpdated`   | report/review/AI workflow                             | `AdminReports.vue`, report details/sidebar                                     |
| `PublicIncidentUpdated`     | public incident workflow                              | `CitizenNearbyIncidents.vue`, public incident components                       |
| `UserNotificationCreated`   | notification service                                  | citizen/admin notification views and `subscribeUser`                           |

Reconnection/fallback behavior is not fully confirmed from the current source; ordinary HTTP refresh/list fetching exists, so realtime loss is not the only data path. Presence channels were not confirmed.

## 18. Notifications

The frontend includes Firebase SDK integration (`frontend/src/firebase.js`), service worker handling (`frontend/public/firebase-messaging-sw.js`), permission/token logic (`usePushNotifications.js`, `PushSettingsCard.vue`, `PushNotificationHost.vue`), and device registration calls (`notificationDevices.js`). Laravel persists devices in `notification_devices`, notifications in `user_notifications`, emits `UserNotificationCreated`, and exposes list/read/read-all/revoke routes. Browser permission, token refresh, and failures are handled only where implemented in the push composable. The checked-in messaging worker contains public Firebase web configuration; server credentials remain environment/configuration-dependent and are not documented here.

Nearby alerts and role-specific delivery depend on `UserNotificationService`, operational settings, incident workflows, and configured Firebase. Database notifications support unread/read and read-all behavior; deletion behavior is endpoint/model dependent. SMS configuration names exist, but a working SMS provider implementation is not confirmed.

## 19. Maps and GIS

Leaflet/Vue Leaflet components (`Map.vue`, `IncidentMap.vue`, `PublicIncidentMap.vue`, `IncidentLocationPicker.vue`) render maps/markers. `orientalMindoroLocations.json` provides local location data; backend report fields include latitude, longitude, address, province, municipality/city, barangay, PSGC codes, landmark, source, accuracy, geocoding status/provider/query/time. `ReportLocationGeocoder` and `GeoService` use the configured Nominatim endpoint when enabled. Default operational map coordinates are in `backend/config/bfp_alert.php`.

Public and administrative incident maps use backend public/admin incident data and frontend filters. Browser geolocation/manual marker selection are present in location components. Tile provider details beyond Leaflet and the configured geocoder are **Not confirmed from the current source code**. Offline map tiles are not confirmed and should be treated as unavailable.

## 20. Announcements

`AnnouncementController` provides public list, admin CRUD/toggle, citizen comments/likes, admin replies/comment likes. Frontend pages are `CitizenAnnouncements.vue` and `AdminAnnouncements.vue`; composer/comments components handle forms and media. Tables are `announcements`, `announcement_comments`, `announcement_likes`, and `announcement_comment_likes`. Public files are stored under Laravel public announcements storage and URLs are generated by backend media handling. Image placeholders/error handling exists in frontend components where implemented; exact fallback behavior is view-local.

Municipal administrators manage local announcements and provincial BFP administrators manage province-wide announcements according to comments/routes. `bfp_administrator` is also present in the admin announcement middleware as a legacy identifier, while current backend constants alias it to municipal.

## 21. Analytics, Records, and Exports

`AnalyticsController` and `AdminAnalytics.vue` provide scoped/date/station metrics and `AnalyticsChart.vue` renders charts. Tests confirm provincial scope and municipal station restrictions plus BFP personnel read-only station analytics. `IncidentRecordsController`, `AdminIncidentRecords.vue`, and `AdminIncidentDetails.vue` provide records, relationship chains, summaries, and export endpoints. Frontend dependencies include jsPDF/autotable and `write-excel-file`; the backend also exposes `/api/admin/records/export`. Exact PDF versus Excel division and response formats are implemented in the service/view code; no unsupported metric claims are made. Empty/loading/error states are present in the admin views.

## 22. Feature Inventory

| Feature                           | Frontend                               | Backend/database                                         | Roles                      | External dependency          | Offline                    | Status                                                   |
| --------------------------------- | -------------------------------------- | -------------------------------------------------------- | -------------------------- | ---------------------------- | -------------------------- | -------------------------------------------------------- |
| Citizen registration/login        | `Login.vue`, `Register.vue`, `auth.js` | `AuthController`, `users`, Sanctum                       | Citizen                    | None                         | No                         | Implemented                                              |
| Google/Facebook auth              | `Login.vue`, `OAuthCallback.vue`       | `SocialAuthController`, `social_accounts`                | Citizen social flow        | OAuth provider               | No                         | Partially implemented/configuration required             |
| Guest reporting                   | `Report.vue`, report components        | `PublicReportController`, `reports`, media               | Guest                      | Filesystem/geocoder optional | Draft only                 | Implemented with configuration-dependent media/geocoding |
| Citizen reporting/tracking        | citizen report views/services          | `CitizenReportController`, `ReportWorkflowService`       | Citizen                    | Filesystem, optional AI      | Draft/sync                 | Implemented                                              |
| AI visual assessment              | AI admin views/services                | `AiAssessmentController`, `AiAssessmentService`, job     | Operational roles          | FastAPI/model                | No                         | Implemented, configuration required                      |
| Report review/verification        | admin report views                     | `AdminReportController`, workflow/history                | Provincial roles           | Realtime optional            | No                         | Implemented                                              |
| Dispatch/station assignment       | dispatch/station views                 | dispatch services/models/routes                          | Provincial/municipal roles | Realtime optional            | No                         | Implemented                                              |
| Station/personnel/truck/resources | station/personnel views                | station operations/models                                | Municipal/provincial       | None                         | No                         | Implemented                                              |
| Announcements/comments/likes      | citizen/admin announcements            | announcement controller/tables                           | Citizen/admin subsets      | Public media                 | Read shell only            | Implemented                                              |
| In-app notifications              | notification views/components          | notification controller/tables/events                    | Authenticated              | None                         | No remote sync             | Implemented                                              |
| Firebase push                     | push components/service worker         | device controller/config                                 | Authenticated              | Firebase                     | No                         | Configuration required                                   |
| Realtime                          | Echo consumers                         | events/channels/Reverb config                            | Role/channel dependent     | Reverb/Pusher                | No; HTTP fallback partial  | Configuration required                                   |
| Maps/geocoding                    | Leaflet/map components                 | report location/geocoder                                 | Public/operational         | Tiles/Nominatim              | No offline tiles confirmed | Partially implemented/configuration required             |
| Chatbot/emergency intent          | `ChatBot.vue`, `chatbot.js`            | chatbot services/emergency responses/Gemini              | Public/auth per route      | Gemini optional              | No                         | Implemented with optional Gemini                         |
| Analytics/records/exports         | admin analytics/records                | controllers/resources                                    | Operational roles          | Client export libs           | No                         | Implemented                                              |
| Settings/account deletion         | settings views/services                | settings/deletion models/controllers                     | Role-scoped                | None                         | No                         | Implemented                                              |
| SMS                               | Admin settings labels/config           | config only                                              | Not confirmed              | SMS provider                 | No                         | Not confirmed                                            |
| Scheduler                         | None confirmed                         | `routes/console.php` no custom scheduled tasks confirmed | N/A                        | N/A                          | N/A                        | Not confirmed                                            |

## 23. Security

### Confirmed measures

- Laravel hashed password cast in `User`; password and remember token are hidden.
- Sanctum bearer tokens protect authenticated API groups; logout and inactive-account handling revoke tokens in source.
- `RequireRole` checks active state and exact role values.
- Controllers/services apply ownership, province, station, and dispatch scopes; access tests confirm important examples.
- Validation exists in controllers/services and `SendChatMessageRequest`; report media is private and served through an authorization controller.
- Public report, citizen report, chatbot, and social exchange throttles are defined.
- Social auth uses session intent and one-time exchange code; tests verify no silent BFP linking and code reuse rejection.
- Eloquent query builders and parameter binding are used in inspected domain code; no raw user SQL injection path was confirmed.
- Service worker excludes API/auth/authorization-bearing requests from caching.
- Secrets are read from environment/config and are intentionally not reproduced here.

### Confirmed risks and improvements

| Severity | Evidence/impact                                                                                                            | Recommended improvement                                                                                      |
| -------- | -------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| High     | `.env` files exist in workspace and `backend/.env.example`/frontend example coverage is incomplete                         | Ensure secrets are ignored, rotate exposed credentials if applicable, and maintain sanitized examples.       |
| High     | Frontend stores bearer token in `localStorage`                                                                             | Prefer an appropriately protected cookie/session architecture where compatible, and harden XSS defenses/CSP. |
| Medium   | Duplicate role definitions in `frontend/src/constants/roles.js` and `roles1.js`; backend retains legacy role route literal | Remove/archive legacy constants after migration and use one canonical mapping.                               |
| Medium   | Realtime/Firebase/geocoding/AI behavior depends on configuration and external availability                                 | Add explicit health checks, timeouts, retry/backoff, and operational runbooks.                               |
| Medium   | No deployment files, backup scripts, or scheduler definition were found                                                    | Add deployment/backup/monitoring artifacts outside this documentation task.                                  |
| Low      | Checked-in runtime media and SQLite file exist                                                                             | Review repository hygiene and data retention/access policy before production use.                            |

Rate limiting breadth, CSP/headers, CSRF deployment behavior, file size limits, and sensitive logging policy require further operational review; they are not claimed here without direct confirmation.

## 24. Error Handling and Recovery

Validation errors generally return 422 JSON and frontend forms display field/general errors. Authentication failures return 401; role/inactive failures return 403; scoped missing resources commonly return 404. AI connection errors become `service_unavailable`/503, invalid payloads become `invalid_ai_response`/502, model/configuration failures become 503 statuses. Offline synchronization records pending/failed states and retries through its sync service. Service-worker failure leaves the basic shell available. Notification/Firebase and realtime failure handling is partial and HTTP refresh remains the practical fallback.

Known incomplete areas: no universal documented retry policy for every external service, no confirmed database-failure user experience, no confirmed expired-social-token recovery beyond callback error paths, no universal stale API response invalidation, and no confirmed scheduler-based retry. Missing images are handled with frontend placeholders and private media authorization, but exact behavior varies by component.

## 25. Testing

### AI

`ai-module/tests/test_confidence.py`, `ConfidenceTests`: no-detection low score/non-rejection, strong fire critical priority, and people-at-risk priority escalation. `ai-module/tests/test_api.py` covers bounded upload reads, upload cleanup, valid-image inference delegation, and mixed valid/invalid images. The API tests mock inference and do not require a model/network call.

### Backend feature tests

| File                                            | Coverage                                                                         |
| ----------------------------------------------- | -------------------------------------------------------------------------------- |
| `backend/tests/Feature/AnalyticsAccessTest.php` | Province/station scope and read-only BFP analytics.                              |
| `ChatbotEmergencyTest.php`                      | Seeded emergency response and prevention intent distinction.                     |
| `ExampleTest.php`                               | Laravel example smoke test.                                                      |
| `IncidentRecordsAccessTest.php`                 | Province/station record access and report-dispatch-personnel-truck chain.        |
| `IncidentWorkflowTest.php`                      | Incident lifecycle workflow.                                                     |
| `LoginLoggingTest.php`                          | Login/security logging.                                                          |
| `NotificationDeviceTest.php`                    | Device registration/revocation.                                                  |
| `OfflineReportSynchronizationTest.php`          | Offline report idempotency/synchronization.                                      |
| `ProvincialOperationsWorkflowTest.php`          | Provincial review/dispatch workflow.                                             |
| `ReportWorkflowTest.php`                        | Report submission/review lifecycle.                                              |
| `MunicipalExternalReportWorkflowTest.php`       | Municipal external-report verification, station scope, backup requests, and dispatch boundaries. |
| `RoleAccessTest.php`                            | Citizen/admin/system role access and manageable roles.                           |
| `SettingsRoleAccessTest.php`                    | Personal/operational/system settings role boundaries.                            |
| `SocialCitizenAuthTest.php`                     | Social registration/login, one-time exchange, account linking/password behavior. |
| `UserSettingsTest.php`                          | User settings/account actions.                                                   |
| `backend/tests/Unit/AiImagePreparerTest.php`    | Image format conversion, size/dimension limits, and malformed/missing evidence.  |
| `backend/tests/Unit/AiModuleClientTest.php`     | AI multipart preparation, response validation, preview opt-in header, and error translation. |
| `backend/tests/Unit/MediaStorageTest.php`       | R2-preferred and local/public media-disk fallback behavior.                       |
| `backend/tests/Feature/AiPreviewIntegrationTest.php` | Opt-in preview endpoint analysis persistence; skipped unless explicitly enabled. |

`backend/tests/TestCase.php` is the base test case; factories include `database/factories/UserFactory.php`; tests use RefreshDatabase, Sanctum, Faker, HTTP fakes, and mocked providers where needed. `backend/tests/Unit/ExampleTest.php` is the Laravel unit smoke test. This documentation pass inspected the added AI tests but does not claim a fresh full-suite result. Do not interpret `backend/.phpunit.result.cache` as a fresh test run.

## 26. Deployment Readiness

Frontend hosting requires a static host serving the Vite build output and SPA fallback to `index.html`; API base URL, Firebase web configuration, OAuth frontend callback, and realtime values must be configured. Laravel hosting requires PHP 8.2+, Composer dependencies, writable storage/cache, a configured database, `APP_KEY`, CORS/Sanctum settings, private/public media storage, and HTTPS for production authentication/push/OAuth. MySQL is supported by configuration; the checked-in SQLite database is local/runtime data and is not a production backup plan.

AI hosting requires Python dependencies, model weights, a reachable private service URL, shared API key if enabled, sufficient CPU/GPU/memory, and a process manager. Reverb/realtime requires broadcaster/server configuration and frontend matching values. Firebase requires project/VAPID/browser setup and backend/device registration configuration. Google/Facebook require registered callback URLs matching `GOOGLE_REDIRECT_URI`/`FACEBOOK_REDIRECT_URI` and `FRONTEND_URL`.

Queues: the Composer `dev` script starts `queue:listen`; production queue requirements depend on workflow configuration. Scheduler, health-check, backup, and rollback automation are **Not confirmed from the current source code**. Local defaults assume `localhost` in Laravel service config and AI README; filesystem media paths are local by default. HTTPS, CORS, Sanctum state/token policy, migrations, seed data, log retention, and backups must be decided for deployment.

## 27. Known Issues, Risks, and Inconsistencies

| Severity      | Evidence                                                                                                                                     | Impact/recommendation                                                                                             |
| ------------- | -------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Medium        | No `frontend/.env.example` found; only the Reverb example and runtime `.env` are present                                      | New developers cannot reproduce all frontend integration settings safely; add a sanitized frontend template.       |
| Medium        | `ai-module/app/config.py` defaults `AI_MODEL_PATH` to the `.pt` filename, while the ONNX loader, Dockerfile, and Vercel config use `fire_smoke_yolov8n.onnx` | Set `AI_MODEL_PATH=models/fire_smoke_yolov8n.onnx` in local/deployed AI environments or align the default before deployment. |
| Medium        | `ai-module/.env.example` still uses the older `.pt` model path while deployment files use the ONNX path | Keep the example file synchronized with the ONNX deployment and current variable defaults.                              |
| Medium        | `frontend/src/constants/roles1.js` conflicts with current provincial role model                                                              | Legacy imports could expose incorrect navigation/labels; remove or document migration.                            |
| Medium        | Backend announcement middleware includes literal `bfp_administrator` while canonical current value aliases municipal                         | Role compatibility may be inconsistent during migration; standardize after old tokens expire.                     |
| Medium        | Extra namespaced controllers under `backend/app/Http/Controllers/Api/` are present but primary route file uses parallel controllers          | Potential dead/unused code or duplicate behavior; verify route ownership before changes.                          |
| Medium        | `deployment/` contains no detected project-owned deployment files                                                                            | Deployment is not reproducible from repository artifacts.                                                         |
| Low           | `backend/storage/app/private/report-media/*`, public announcement assets, `.sqlite`, `.phpunit.result.cache`, and Python `__pycache__` exist | Runtime/generated/data artifacts may be accidentally committed or expose retention concerns; review ignore rules. |
| Low           | `backend/test_login.php` and `test_register.php` are ad hoc root scripts                                                                     | They may bypass the formal test suite and should be reviewed before operational use.                              |
| Not confirmed | Exact frontend/backend API call parity for every service, every model-field mismatch, and all TODO/FIXME markers                             | Requires a maintained static contract check; no unsupported defect is asserted here.                              |

No hard-coded secret values were printed. Hard-coded localhost defaults are present in `backend/config/services.php` and AI documentation/config defaults and must be replaced for deployment. No route mismatch was proven by the successful route list alone.

## 28. Maintenance Guide

- Add a frontend page in `frontend/src/views/`, add a route and guard in `frontend/src/routes/index.js`, use an existing layout, and call a service in `frontend/src/services/`.
- Add an API route in `backend/routes/api.php`, apply `auth:sanctum` and the narrowest `role` middleware, then implement/controller-test it under `backend/app/Http/Controllers/`.
- Add a controller/service following existing dependency injection and Eloquent workflow patterns; return a resource/JSON shape consumed by the matching frontend service.
- Add schema changes as a timestamped migration in `backend/database/migrations/`, update the model fillable/casts/relationships, and add factory/feature coverage.
- Add role permission in `backend/app/Support/Roles.php`, update frontend `constants/roles.js` and route/navigation logic, and test both server authorization and UI access.
- Add notifications through `UserNotificationService`, persist `user_notifications`, and emit `UserNotificationCreated` when realtime delivery is intended.
- Add realtime events under `backend/app/Events/`, authorize channels in `routes/channels.php`, dispatch from the owning workflow, and subscribe in `frontend/src/realtime/echo.js`/view lifecycle.
- Extend announcements through `AnnouncementController`, announcement models/migrations, public/admin views, and media authorization/storage conventions.
- Modify offline sync only with coordinated changes to `offlineReportStore.js`, `offlineReportSync.js`, `useOfflineReportForm.js`, report API payloads, migration fields, and `OfflineReportSynchronizationTest.php`.
- Modify AI through `ai-module/app/` schemas/validation/detector/confidence, then update Laravel client/service persistence and AI frontend displays. Preserve the advisory/non-verification contract.
- Add tests under `backend/tests/Feature` or `Unit`, or `ai-module/tests`, use existing factories/RefreshDatabase/mocks, and run only against a disposable test database.
- Build with `npm run build` in `frontend/`; Laravel Composer setup/build scripts are in `backend/composer.json`.
- Clear Laravel configuration/cache with `php artisan config:clear` and other cache commands only when appropriate to the environment; no production cache procedure is defined in repository deployment files.
- Deploy migrations with `php artisan migrate` after backup; rollback with `php artisan migrate:rollback` only after verifying migration ownership and backup. Database backup commands are not provided by this repository and are therefore **Not confirmed**.

## 29. Glossary

| Term                                     | Meaning in source                                                                                          |
| ---------------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| BFP                                      | Bureau of Fire Protection, the operational organization represented by the application.                    |
| Report                                   | A citizen/guest/manual submitted account of a possible incident.                                           |
| Incident                                 | An official operational record associated with verified reports.                                           |
| Verification                             | BFP decision workflow; AI does not perform it.                                                             |
| AI visual confidence                     | Strongest relevant fire/smoke model detection confidence, not incident probability.                        |
| `no_visual_evidence`                     | Assessment status for no successfully analyzed compatible image.                                           |
| Dispatch                                 | Provincial coordination and station/team assignment workflow.                                              |
| Station assignment                       | Incident-to-station dispatch record, including selected personnel/trucks.                                  |
| Review claim                             | Temporary ownership of report review work with configured expiry.                                          |
| Sanctum                                  | Laravel token authentication package used by API routes.                                                   |
| Reverb/Echo                              | Backend broadcaster and frontend subscription tooling.                                                     |
| FCM                                      | Firebase Cloud Messaging browser push service.                                                             |
| Offline synchronization                  | Browser persistence and later submission of report drafts.                                                 |
| `client_submission_id`/upload identifier | Client-side identity used to prevent duplicate offline submissions/uploads.                                |
| Operational roles                        | BFP personnel, municipal administrator, provincial operations administrator, provincial BFP administrator. |
| `bfp_administrator`                      | Legacy role identifier retained for compatibility; current municipal constant aliases it.                  |
| PSGC                                     | Philippine Standard Geographic Code fields used for structured location.                                   |

## 30. File Inventory Appendix

Every non-dependency project-owned path detected in the repository is represented below. Repeated runtime media files and shortcut artifacts are grouped only where their individual names are not application symbols; their paths are shown where relevant.

| Relative path/group                                                                                                                          | Category                 | Purpose / important symbols                                                                                                | Referenced by / section |
| -------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------ | -------------------------------------------------------------------------------------------------------------------------- | ----------------------- |
| `SYSTEM_DOCUMENTATION.md`                                                                                                                    | Documentation            | This source-grounded system document                                                                                       | All sections            |
| `FRONTEND_COMPLETE.md`, `TODO.md`, `migration-list.txt`                                                                                      | Documentation            | Frontend notes, TODOs, migration notes                                                                                     | 4, 27                   |
| `.vscode/settings.json`                                                                                                                      | Configuration            | Workspace settings                                                                                                         | Development             |
| `ai-module/README.md`, `MODEL_SOURCE.md`, `models/README.md`                                                                                 | Documentation            | AI setup/model provenance/limitations                                                                                      | 5, 6, 14                |
| `ai-module/requirements.txt`                                                                                                                 | Configuration            | Python dependency ranges                                                                                                   | 5, 6                    |
| `ai-module/.env`, `.env.example`, `.gitignore`                                                                                               | Configuration            | AI environment/ignore policy                                                                                               | 7                       |
| `ai-module/app/__init__.py`                                                                                                                  | AI source                | Package marker                                                                                                             | 14                      |
| `ai-module/app/main.py`                                                                                                                      | AI source                | FastAPI app `/health`, `/v1/analyze`, API-key dependency                                                                   | 3, 14                   |
| `ai-module/app/config.py`                                                                                                                    | AI configuration         | Settings/model/API-key configuration                                                                                       | 7, 14                   |
| `ai-module/app/schemas.py`                                                                                                                   | AI source                | Pydantic request/response models                                                                                           | 14                      |
| `ai-module/app/image_validation.py`                                                                                                          | AI source                | Image validation/decoding                                                                                                  | 14, 24                  |
| `ai-module/app/model_loader.py`                                                                                                              | AI source                | Model provider/load/errors                                                                                                 | 14                      |
| `ai-module/app/detector.py`                                                                                                                  | AI source                | Prepared evidence and inference                                                                                            | 14                      |
| `ai-module/app/confidence.py`                                                                                                                | AI source/tested         | Confidence and priority summarization                                                                                      | 14, 25                  |
| `ai-module/scripts/download_model.py`, `verify_model.py`                                                                                     | AI tooling               | Download/check model weights                                                                                               | 6, 14                   |
| `ai-module/models/.gitkeep`, `fire_smoke_yolov8n.onnx`, `fire_smoke_yolov8n.pt`                                                              | Asset/binary             | ONNX inference artifact and retained original YOLO/PyTorch artifact; contents not reproduced                             | 14                      |
| `ai-module/tests/test_confidence.py`                                                                                                         | Test                     | Confidence unit tests                                                                                                      | 25                      |
| `backend/composer.json`, `composer.lock`                                                                                                     | Backend configuration    | Laravel/PHP dependencies/scripts/lock data                                                                                 | 5, 6                    |
| `backend/package.json`, `vite.config.js`                                                                                                     | Backend tooling          | Laravel-side asset/dev manifest                                                                                            | 5, 6                    |
| `backend/.env`, `.editorconfig`, `.gitattributes`, `.gitignore`, `phpunit.xml`, `AI_ENV_SNIPPET.txt`                                         | Configuration/docs       | Runtime/test/AI setup metadata; values excluded                                                                            | 6, 7                    |
| `backend/artisan`, `public/index.php`, `public/.htaccess`, `public/robots.txt`, `public/favicon.ico`                                         | Backend entry/asset      | Laravel CLI/web entry/web-server/favicon                                                                                   | 4, 6                    |
| `backend/bootstrap/*`                                                                                                                        | Backend bootstrap        | Application/provider/cache bootstrap                                                                                       | 9                       |
| `backend/config/*.php`                                                                                                                       | Backend configuration    | Auth, database, filesystems, queue, CORS, Sanctum, Reverb, services, app settings                                          | 5, 7, 9, 26             |
| `backend/routes/api.php`                                                                                                                     | Backend routes           | 125 resolved non-vendor API routes and role groups                                                                         | 10, 13                  |
| `backend/routes/web.php`                                                                                                                     | Backend routes           | Web root/auth/social callback routes                                                                                       | 10, 13                  |
| `backend/routes/channels.php`                                                                                                                | Backend realtime         | Broadcast channel authorization                                                                                            | 17                      |
| `backend/routes/console.php`                                                                                                                 | Backend routes           | Console route file; no custom scheduler confirmed                                                                          | 26, 27                  |
| `backend/app/Http/Controllers/*.php`                                                                                                         | Backend controllers      | Auth, reports, incidents, dispatch, settings, users, announcements, analytics, AI, notifications, logs, chatbot, directory | 9, 13                   |
| `backend/app/Http/Controllers/Api/**/*.php`                                                                                                  | Backend controllers      | Namespaced admin/guest/user controller files                                                                               | 9, 27                   |
| `backend/app/Http/Middleware/*.php`                                                                                                          | Backend security         | Admin/user/role middleware                                                                                                 | 10, 23                  |
| `backend/app/Http/Requests/SendChatMessageRequest.php`                                                                                       | Backend validation       | Chat message request validation                                                                                            | 9, 13                   |
| `backend/app/Http/Resources/*.php`                                                                                                           | Backend serialization    | Incident/report/AI/notification API resources                                                                              | 9, 13                   |
| `backend/app/Services/*.php`                                                                                                                 | Backend domain           | Workflow, AI preparation/client/assessment, dispatch, geocoding, Gemini, settings, notification, realtime, logging, readiness | 3, 9, 14-24             |
| `backend/tests/Unit/AiImagePreparerTest.php`, `AiModuleClientTest.php`, `backend/tests/Feature/AiPreviewIntegrationTest.php`                 | AI integration tests     | Image safety/preparation, multipart client behavior, and opt-in preview integration coverage                              | 14, 25                  |
| `backend/app/Events/*.php`                                                                                                                   | Backend realtime         | Four broadcast event classes                                                                                               | 17, 18                  |
| `backend/app/Jobs/AnalyzeReportEvidence.php`                                                                                                 | Backend async            | AI evidence analysis job                                                                                                   | 3, 14, 15               |
| `backend/app/Console/Commands/BackfillAiAssessments.php`                                                                                     | Backend command          | AI assessment backfill                                                                                                     | 9, 28                   |
| `backend/app/Exceptions/AiModuleException.php`                                                                                               | Backend error            | AI integration exception                                                                                                   | 14, 24                  |
| `backend/app/Providers/AppServiceProvider.php`                                                                                               | Backend provider         | App service registration/boot                                                                                              | 9                       |
| `backend/app/Support/Roles.php`                                                                                                              | Backend authorization    | Role identifiers/labels/permissions                                                                                        | 10, 11, 23              |
| `backend/app/Models/*.php`                                                                                                                   | Backend/database         | All domain Eloquent models listed in section 9/12                                                                          | 9, 12                   |
| `backend/database/migrations/*.php`                                                                                                          | Database                 | 47 framework/domain schema migrations listed in section 12                                                                 | 12                      |
| `backend/database/factories/UserFactory.php`                                                                                                 | Test/database            | User factory states                                                                                                        | 25                      |
| `backend/database/seeders/DatabaseSeeder.php`, `EmergencyResponseSeeder.php`                                                                 | Database                 | Seed orchestration/emergency responses                                                                                     | 6, 25                   |
| `backend/database/database.sqlite`                                                                                                           | Database asset           | Checked-in SQLite database file; binary/data contents not reproduced                                                       | 12, 26, 27              |
| `backend/database/.gitignore`                                                                                                                | Configuration            | Database ignore marker                                                                                                     | 4                       |
| `backend/resources/js/*.js`, `resources/css/app.css`, `resources/views/welcome.blade.php`                                                    | Backend asset/tooling    | Laravel resource/bootstrap/view files                                                                                      | 4, 9                    |
| `backend/storage/app/private/.gitignore`, `public/.gitignore`, `.gitignore`                                                                  | Runtime config           | Storage placeholders                                                                                                       | 3, 26                   |
| `backend/storage/app/private/report-media/*.jpg`, `*.png`, `*.webp`                                                                          | Binary/media             | Private report evidence assets; contents not reproduced                                                                    | 3, 19, 30               |
| `backend/storage/app/public/announcements/*.png`, `*.jpg`                                                                                    | Binary/media             | Public announcement images; contents not reproduced                                                                        | 20, 30                  |
| `backend/tests/TestCase.php`                                                                                                                 | Test                     | Laravel base test case                                                                                                     | 25                      |
| `backend/tests/Feature/*.php`                                                                                                                | Test                     | Feature tests listed in section 25                                                                                         | 25                      |
| `backend/tests/Unit/ExampleTest.php`                                                                                                         | Test                     | Unit smoke test                                                                                                            | 25                      |
| `backend/test_login.php`, `test_register.php`                                                                                                | Test/tooling             | Ad hoc auth scripts                                                                                                        | 27                      |
| `frontend/package.json`, `package-lock.json`, `vite.config.js`, `index.html`                                                                 | Frontend configuration   | Dependency/build/HTML entry                                                                                                | 5, 6                    |
| `frontend/.env`, `.env.reverb.example`, `.gitignore`, `.vscode/extensions.json`                                                              | Frontend configuration   | Runtime/realtime example/ignore/editor settings; values excluded                                                           | 7                       |
| `frontend/public/sw.js`                                                                                                                      | Frontend PWA/security    | Shell cache and sensitive-request exclusion                                                                                | 16, 23                  |
| `frontend/public/firebase-messaging-sw.js`                                                                                                   | Frontend notifications   | FCM background messaging worker                                                                                            | 18                      |
| `frontend/public/manifest.webmanifest`                                                                                                       | Frontend PWA             | Install metadata                                                                                                           | 16                      |
| `frontend/public/bfp-alert-icon.png`, `bfp-alert-icon-192.png`, `bfp-alert-icon-512.png`, `facebook-logo.svg`, `google-logo.svg`, `vite.svg` | Binary/vector assets     | App/provider/build icons; contents not reproduced                                                                          | 8, 30                   |
| `frontend/src/main.js`, `App.vue`, `firebase.js`, `AdminNotifications.vue`                                                                   | Frontend entry/root      | Vue bootstrap, root shell, Firebase setup, notification component                                                          | 8, 18                   |
| `frontend/src/routes/index.js`                                                                                                               | Frontend routing         | Route definitions/guards                                                                                                   | 8, 10                   |
| `frontend/src/layouts/*.vue`                                                                                                                 | Frontend layout          | Main/citizen/admin shells                                                                                                  | 8                       |
| `frontend/src/views/*.vue`                                                                                                                   | Frontend pages           | Complete view inventory in section 8                                                                                       | 8, 30                   |
| `frontend/src/components/*.vue`                                                                                                              | Frontend components      | Complete reusable component inventory in section 8                                                                         | 8, 30                   |
| `frontend/src/composables/*.js`                                                                                                              | Frontend reactive logic  | Auth/connectivity/i18n/offline/push/theme/session                                                                          | 8, 16, 18               |
| `frontend/src/services/*.js`                                                                                                                 | Frontend services        | API, auth, domain, persistence, offline services                                                                           | 8, 13, 16               |
| `frontend/src/realtime/echo.js`                                                                                                              | Frontend realtime        | Echo initialization/subscription helpers                                                                                   | 17                      |
| `frontend/src/constants/roles.js`, `roles1.js`                                                                                               | Frontend authorization   | Current and legacy role constants/helpers                                                                                  | 10, 11, 27              |
| `frontend/src/data/orientalMindoroLocations.json`, `safetyTips.js`, `sampleIncidents.js`                                                     | Frontend data            | Geographic/safety/sample data                                                                                              | 8, 19                   |
| `frontend/src/utils/*.js`                                                                                                                    | Frontend utilities       | Validators/helpers/incident UI mapping                                                                                     | 8                       |
| `frontend/src/style.css`, `preferences.css`, `styles/bfpTypography.css`                                                                      | Frontend styling         | Global/preferences/typography styles                                                                                       | 8                       |
| `frontend/src/assets/bfp-home-mockup.jpg`, `assets/branding/*.png`, `assets/vue.svg`                                                         | Frontend assets          | Home mockup/branding/Vue asset; contents not reproduced                                                                    | 8, 30                   |
| `frontend/src/package.json`                                                                                                                  | Frontend nested metadata | Project-local package metadata found under `src`                                                                           | 4, 27                   |
| `frontend/src - Shortcut*.lnk`, `backend/* - Shortcut*.lnk`                                                                                  | Shortcut artifacts       | Windows Explorer shortcuts, not application modules                                                                        | 4, 30                   |
| `frontend/README.md`                                                                                                                         | Documentation            | Frontend setup/notes                                                                                                       | 4, 6                    |
| `deployment/`                                                                                                                                | Deployment directory     | No project-owned files detected                                                                                            | 26, 27                  |

### Excluded directories

The repository contains `.git/`, `.venv/`, `backend/vendor/`, and framework/runtime/generated content such as `backend/bootstrap/cache/`, `backend/storage/framework/`, `backend/storage/logs/`, Python `__pycache__`, and dependency lock/install contents. `node_modules/`, `dist/`, `build/`, and coverage output were excluded if present/not enumerated. These contents were not documented file-by-file. Their existence or expected role is mentioned only to make the inventory boundary explicit.

### Second-pass verification

The repository was rescanned after the documentation inventory was assembled for route definitions, environment access, API URLs, role constants, database migration/table names, event/broadcast symbols, service-worker rules, and external SDK references. `php artisan route:list --except-vendor` independently reported 125 routes on 2026-11-14. No secret values were copied into this document. Areas that remain unconfirmed are explicitly labeled, especially deployment artifacts, scheduler configuration, complete frontend environment example coverage, exact per-view route-call parity, map tile provider, and comprehensive production security controls.
