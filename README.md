# Integrated Code Authority Management System (ICAMS / ዴንብ)

[![Tests](https://img.shields.io/badge/PHPUnit%20Tests-64%20Passed-brightgreen)](file:///docs/PHASE17_CUTOVER_AND_LAUNCH.md)
[![Frontend Tests](https://img.shields.io/badge/Frontend%20Tests-19%20Passed-brightgreen)](file:///docs/PHASE17_CUTOVER_AND_LAUNCH.md)
[![Docker](https://img.shields.io/badge/Docker%20Compose-5%20Services-blue)](file:///docker-compose.yml)
[![Architecture](https://img.shields.io/badge/Architecture-Decoupled%20100%25%20Complete-success)](file:///docs/CURRENT_ARCHITECTURE.md)

Enterprise municipal code enforcement, anonymous public whistleblowing, GIS heatmap analytics, and paramilitary field operations platform developed for the **Addis Ababa Law Enforcement Authority**.

---

## 🚀 One-Command Docker Staging & Production Quickstart

Deploy the entire decoupled ecosystem (MySQL 8, Redis 7.2, Laravel 12 API, Next.js 16 Citizen Portal, and Vite Field PWA) in seconds:

```bash
# 1. Clone & prepare environment
cp .env.docker.example .env.docker

# 2. Build & launch all 5 containerized services
docker compose --env-file .env.docker up -d --build

# 3. Provision clean database with all seeders
docker compose exec backend php artisan migrate --seed
```

### Live Service Portals:
- **Unified Frontend (Citizen Portal & Field Ops):** [http://localhost:3000](http://localhost:3000)
- **Paramilitary Field Officer Operations (PWA):** [http://localhost:3000/field](http://localhost:3000/field)
- **Municipal Transparency & Heatmap:** [http://localhost:3000/transparency](http://localhost:3000/transparency)
- **Filament 3 Backoffice & Admin:** [http://localhost:8000/admin](http://localhost:8000/admin)
- **APM System Health:** [http://localhost:8000/api/v1/health](http://localhost:8000/api/v1/health)
- **Operational Metrics:** [http://localhost:8000/api/v1/metrics](http://localhost:8000/api/v1/metrics)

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
│   ├── docker/                    # Nginx, PHP-FPM, Supervisord & Entrypoint configs
│   ├── lang/                      # Amharic (am) and English (en) localization
│   ├── public/                    # Web server entry point & static assets
│   ├── resources/                 # Blade views, emails, legacy assets
│   ├── routes/                    # API v1, web, and console routes
│   ├── storage/                   # Logs, framework cache, file uploads
│   ├── tests/                     # 64 Unit and Feature tests (PHPUnit 11)
│   ├── Dockerfile                 # Multi-stage production PHP 8.3 FPM + Nginx image
│   ├── composer.json & lock       # PHP dependencies
│   └── phpunit.xml                # PHPUnit configuration
│
├── frontend/                      # Unified Next.js 16 App (Citizen Portal + Field Operations)
│   ├── src/                       # Application source code
│   │   ├── app/                   # App Router pages (/, /login, /field, /complaints, etc.)
│   │   ├── components/            # UI components, layout shells, modals
│   │   ├── field/                 # Field Officer PWA (IndexedDB / Dexie, sync engine)
│   │   ├── shared/                # Design tokens, API client, shared types
│   │   └── context/               # AuthContext (role-based routing)
│   ├── public/                    # Static assets
│   ├── tests/                     # 19 Unit tests (tracking, offline-sync, shared)
│   ├── package.json               # Unified frontend scripts (dev, build, test)
│   └── Dockerfile                 # Standalone production container image
│
├── .github/workflows/             # Continuous Integration & Quality Gates
│   └── ci.yml                     # Multi-job GitHub Actions workflow
│
├── docs/                          # Technical Specifications & Launch Runbooks
│   ├── API_CONTRACTS.md           # REST API endpoints & request/response shapes
│   ├── CURRENT_ARCHITECTURE.md    # Multi-tier dual-mode architectural blueprint
│   ├── PHASE14_TESTING.md         # Comprehensive test matrix & verification
│   ├── PHASE16_DEPLOYMENT_AND_DOCKER.md # Containerization guide
│   ├── PHASE17_CUTOVER_AND_LAUNCH.md    # Final production cutover runbook
│   └── openapi.yaml               # OpenAPI 3.1 schema specification
│
├── scripts/                       # Operational & Validation Tooling
│   └── verify-docker-configs.ps1  # Automated container & port alignment verifier
│
├── docker-compose.yml             # Orchestrates MySQL, Redis, Backend, Citizen, Field
├── .env.docker.example            # Production environment template
└── README.md
```

---

## 🧪 Testing & Verification Matrix

- **Backend (64 tests, 417 assertions):**
  ```bash
  cd backend && php vendor/bin/phpunit
  ```
- **Frontend (19 tests across shared, citizen, field):**
  ```bash
  cd frontend && npm test
  ```
- **Total:** 83 automated tests passing at 100% green. Zero regressions. Zero root lockfiles.

