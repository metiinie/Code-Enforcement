# Integrated Code Authority Management System (ICAMS / ዴንብ)

[![Tests](https://img.shields.io/badge/PHPUnit%20Tests-52%20Passed-brightgreen)](file:///docs/PHASE14_TESTING.md)
[![Frontend Tests](https://img.shields.io/badge/Frontend%20Tests-16%20Passed-brightgreen)](file:///docs/PHASE14_TESTING.md)
[![Architecture](https://img.shields.io/badge/Architecture-Decoupled%20Monorepo-blue)](file:///docs/CURRENT_ARCHITECTURE.md)

Enterprise municipal code enforcement, anonymous public whistleblowing, and paramilitary field operations platform developed for the **Addis Ababa Law Enforcement Authority**.

---

## 📁 Monorepo Structure

```text
Code_Enforcement/
├── backend/                       # Laravel 12 API, Filament 3 Admin & Event Tier
│   ├── app/                       # Domain Actions, Models, Observers, Services
│   ├── bootstrap/                 # Application bootstrap & middleware pipeline
│   ├── config/                    # Application, database, cache & sanctum configs
│   ├── database/                  # Migrations, factories, seeders
│   ├── lang/                      # Amharic (am) and English (en) localization
│   ├── public/                    # Web server entry point & static assets
│   ├── resources/                 # Blade views, emails, legacy assets
│   ├── routes/                    # API v1, web, and console routes
│   ├── storage/                   # Logs, framework cache, file uploads
│   ├── tests/                     # 52 Unit and Feature tests (PHPUnit 11)
│   └── artisan                    # Artisan CLI binary
│
├── frontend/                      # Decoupled TypeScript Client Workspaces
│   ├── citizen/                   # Next.js 16 (Turbopack) Citizen Portal
│   ├── field/                     # React 19 + Vite 6 Offline-First PWA (Dexie.js)
│   ├── shared/                    # @icams/shared: Design tokens & typed API client
│   └── package.json               # Frontend workspace orchestrator
│
├── docs/                          # Technical Specifications & Architecture Plans
│   ├── API_CONTRACTS.md           # REST API endpoints & request/response shapes
│   ├── BASELINE_METRICS.md        # Original performance benchmarks
│   ├── CURRENT_ARCHITECTURE.md    # Multi-tier dual-mode architectural blueprint
│   ├── PHASE13_BENCHMARKS.md      # APM & telemetry comparative analysis
│   ├── PHASE14_TESTING.md         # Comprehensive test matrix & verification
│   └── openapi.yaml               # OpenAPI 3.1 schema specification
│
├── README.md                      # Monorepo documentation
├── plan_step.md                   # Step-by-step master project plan
├── module_one_projectplan.md      # Module 1 project specifications
├── feature_analyse.md             # Feature gap analysis and roadmap
└── package.json                   # Root monorepo orchestrator
```

---

## 🚀 Quickstart & Development

### 1. Unified Monorepo CLI (Root)

Run commands directly from the root repository directory:

```bash
# Run ALL tests across backend and frontend (52 backend + 16 frontend = 68 tests)
npm run test

# Run backend test suite only
npm run test:backend

# Run frontend test suite only
npm run test:frontend

# Build all 3 frontend workspaces (@icams/shared, citizen Next.js, field Vite PWA)
npm run build:frontend
```

### 2. Development Servers

To start the various services locally:

```bash
# 1. Backend Laravel API & Filament Backoffice (port 8000)
npm run dev:backend
# Access admin panel: http://127.0.0.1:8000/admin

# 2. Next.js 16 Citizen Portal (port 3000)
npm run dev:citizen
# Access citizen portal: http://localhost:3000

# 3. Field Officer Offline-First PWA (port 5173)
npm run dev:field
# Access field PWA: http://localhost:5173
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

```bash
npm run test
```

- **Backend:** 52 tests, 322 assertions (100% passing)
- **Frontend:** 16 tests across `@icams/shared`, `citizen`, and `field` (100% passing)
