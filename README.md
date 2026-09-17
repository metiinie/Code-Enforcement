# Integrated Code Authority Management System (ICAMS / ዴንብ)

[![Tests](https://img.shields.io/badge/PHPUnit%20Tests-52%20Passed-brightgreen)](file:///docs/PHASE14_TESTING.md)
[![Frontend Tests](https://img.shields.io/badge/Frontend%20Tests-16%20Passed-brightgreen)](file:///docs/PHASE14_TESTING.md)
[![Architecture](https://img.shields.io/badge/Architecture-Decoupled%20Monorepo-blue)](file:///docs/CURRENT_ARCHITECTURE.md)

Enterprise municipal code enforcement, anonymous public whistleblowing, and paramilitary field operations platform developed for the **Addis Ababa Law Enforcement Authority**.

---

## 📁 Repository Structure

The codebase is organized into cleanly isolated tiers with dedicated package management for each layer:

```text
Code_Enforcement/
├── backend/                       # Laravel 12 API, Filament 3 Admin & Event Tier
│   ├── app/                       # Domain Actions, Models, Observers, Services, Filament
│   ├── bootstrap/                 # Application bootstrap & middleware pipeline
│   ├── config/                    # Application, database, cache & sanctum configs
│   ├── database/                  # Migrations, factories, seeders
│   ├── lang/                      # Amharic (am) and English (en) localization
│   ├── public/                    # Web server entry point & static assets
│   ├── resources/                 # Blade views, emails, legacy assets
│   ├── routes/                    # API v1, web, and console routes
│   ├── storage/                   # Logs, framework cache, file uploads
│   ├── tests/                     # 52 Unit and Feature tests (PHPUnit 11)
│   ├── .env & .env.example        # Environment configuration
│   ├── .gitignore                 # Backend-specific ignore rules
│   ├── artisan                    # Artisan CLI binary
│   ├── composer.json & lock       # PHP dependencies
│   ├── package.json               # Backend Vite & Tailwind scripts
│   └── phpunit.xml                # PHPUnit configuration
│
├── frontend/                      # TypeScript Client Workspaces Monorepo
│   ├── citizen/                   # Next.js 16 (Turbopack) Citizen Portal
│   ├── field/                     # React 19 + Vite 6 Offline-First PWA (Dexie.js)
│   ├── shared/                    # @icams/shared: Design tokens & typed API client
│   ├── .gitignore                 # Frontend-specific ignore rules
│   ├── package.json               # Workspace configuration (shared, citizen, field)
│   └── package-lock.json          # Frontend dependency lockfile
│
├── docs/                          # Technical Specifications & Architecture Plans
│   ├── API_CONTRACTS.md           # REST API endpoints & request/response shapes
│   ├── BASELINE_METRICS.md        # Original performance benchmarks
│   ├── CURRENT_ARCHITECTURE.md    # Multi-tier dual-mode architectural blueprint
│   ├── PHASE13_BENCHMARKS.md      # APM & telemetry comparative analysis
│   ├── PHASE14_TESTING.md         # Comprehensive test matrix & verification
│   └── openapi.yaml               # OpenAPI 3.1 schema specification
│
├── README.md                      # Project documentation
├── plan_step.md                   # Step-by-step master project plan
├── module_one_projectplan.md      # Module 1 project specifications
├── feature_analyse.md             # Feature gap analysis and roadmap
├── .gitignore                     # Root repository ignore rules
└── .gitattributes
```

---

## 🚀 Quickstart & Development

Both `backend/` and `frontend/` manage their own dependencies and scripts independently.

### 1. Backend (Laravel API & Filament Backoffice)

Navigate into the `backend/` directory:

```bash
cd backend

# Install PHP dependencies
composer install

# Install JS dependencies (Vite / Tailwind)
npm install

# Run database migrations
php artisan migrate

# Start Laravel development server (http://127.0.0.1:8000)
php artisan serve

# Start Vite asset compilation
npm run dev

# Run automated tests (52 tests, 322 assertions)
php vendor/bin/phpunit
# or
npm test
```

- **Filament Admin Backoffice:** [http://127.0.0.1:8000/admin](http://127.0.0.1:8000/admin)
- **API Health Check:** [http://127.0.0.1:8000/api/v1/health](http://127.0.0.1:8000/api/v1/health)

---

### 2. Frontend (Client Workspaces)

Navigate into the `frontend/` directory:

```bash
cd frontend

# Install all workspace dependencies
npm install

# Start Next.js 16 Citizen Portal (http://localhost:3000)
npm run dev:citizen

# Start Field Officer Offline-First PWA (http://localhost:5173)
npm run dev:field

# Run all frontend tests (16 tests across shared, citizen, field)
npm test

# Build all frontend applications for production
npm run build:all
```

---

## 🏛 Architecture & Personas

1. **Next.js 16 Citizen Portal (`frontend/citizen`):**
   - 12 responsive routes optimized with Next.js Turbopack.
   - Public complaint submission with photo evidence.
   - 100% confidential anonymous tips with cryptographic tracking tokens.
   - Live complaint tracking polling every 8s with conditional caching (`If-Modified-Since` / 304).

2. **Field Officer Mobile PWA (`frontend/field`):**
   - Built on React 19, Vite 6, Tailwind CSS v4.
   - Client-side IndexedDB storage using Dexie.js v4.
   - Full offline resilience with automatic sync queue and exponential retry backoff.
   - Camera capture for on-site violation photos and urgency alerts feed.

3. **Filament 3 Backoffice (`backend/app/Filament`):**
   - Paramilitary shift management, complaint escalation, and case assignment.
   - Confiscated assets tracking with valuation and handover workflows.
   - Scoped dashboard widgets with lazy-loading and automated `WidgetCacheManager` invalidation.

4. **Unified Domain & Event Bus Tier (`backend/app/Domain`):**
   - Centralized domain actions and model observers.
   - Automated synchronous Amharic SMS generation via `CitizenNotifier`.
   - APM telemetry headers on all API responses (`X-Request-Id`, `X-Response-Time-Ms`, `X-Query-Count`, `X-Memory-Peak-Mb`).

---

## 🧪 Testing & Verification

For full test suite details, see [docs/PHASE14_TESTING.md](file:///docs/PHASE14_TESTING.md).

- **Backend (52 tests, 322 assertions):**
  ```bash
  cd backend && php vendor/bin/phpunit
  ```
- **Frontend (16 tests across shared, citizen, field):**
  ```bash
  cd frontend && npm test
  ```
- **Total:** 68 automated tests passing at 100% green.
