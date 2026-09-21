# Integrated Code Authority Management System (ICAMS / ዴንብ)

ICAMS is a municipal code-enforcement platform for the Addis Ababa Law Enforcement Authority. It connects citizens, administrators, supervisors, and field officers in one workflow for reporting violations, reviewing and assigning cases, coordinating enforcement, recording evidence, and measuring activity by location.

## What Problem Does It Solve?

Municipal enforcement work is difficult to coordinate when reports arrive through disconnected channels and field teams depend on paper or constant connectivity. ICAMS addresses that gap by providing:

- A public channel for complaints and anonymous tips, with tracking tokens and status updates.
- A central case workflow for review, assignment, escalation, investigation, sanctions, and confiscated assets.
- Role-based administration for supervisors, directors, HR, and system operators.
- A field operations application that supports attendance, shifts, awareness campaigns, evidence capture, and assigned complaints.
- Offline-first data collection for field teams working with unreliable connectivity.
- Geographic analytics for comparing complaints, violations, awareness work, and enforcement activity across sub-cities and woredas.
- Amharic, English, and Oromo localization support, including Ethiopian calendar handling and SMS notifications.

## Project Description

The system is a decoupled monorepo with a Laravel backend and a Next.js frontend. The backend owns authentication, authorization, domain rules, persistence, notifications, REST APIs, and the Filament administrative panel. The frontend provides the citizen-facing experience and the authenticated field operations experience.

The domain covers the full enforcement lifecycle:

1. A citizen submits a complaint or anonymous tip, optionally with evidence.
2. The system validates the report, creates a ticket or tracking token, and can send an SMS confirmation.
3. Supervisors review the report, assign it to the correct department or officer, and escalate it when required.
4. Field officers receive alerts and assignments, investigate the situation, record actions, issue warnings or penalties, and upload evidence.
5. The authority tracks payment, confiscated assets, case updates, and resolution status.
6. Dashboards and analytics summarize activity, response progress, awareness reach, and geographic patterns.

## Core Logic

### Case and complaint flow

Complaints are public intake records that become trackable cases. The backend keeps the public status view separate from internal officer notes, while authenticated users receive only the assignments and data allowed by their role and jurisdiction. Status changes, assignments, escalations, and follow-up actions are recorded as part of the case history.

### Anonymous tip flow

Tips can be submitted without exposing the reporter's identity. A secret tracking token is returned to the reporter and is used to retrieve the tip status later. The token replaces an authenticated account for the public tracking workflow.

### Field and offline-sync flow

The field application downloads reference data such as campaigns, sub-cities, woredas, and violation types into browser IndexedDB through Dexie. Officers can create awareness engagements and volunteer tips while offline. Records receive local UUIDs and a draft or pending status; when connectivity returns, the sync queue uploads them in batches, retries failures, and records the server result. Evidence images are compressed before upload to reduce storage and network costs.

### Access control and jurisdiction

Laravel Sanctum authenticates API users, while Spatie Laravel Permission supplies roles and permissions. Backend policies and field endpoints restrict data by role and jurisdiction, including an officer's assigned woreda or operational scope. The frontend uses the authenticated user's roles to route and display the appropriate operational features.

### Administration and operations

Filament provides the `/admin` backoffice for managing users, roles, officers, shifts, attendance, complaints, tips, violations, penalties, campaigns, uniforms, reports, and configuration. Redis supports cache, sessions, and queues. SMS delivery uses the Afromessage gateway with a log driver available for development or fallback behavior.

## Technology Stack

### Backend

- PHP 8.3
- Laravel 12
- Laravel Sanctum for API authentication
- Filament 5 and Livewire 3 for the administration panel
- Spatie Laravel Permission for RBAC
- MySQL 8 for persistent data
- Redis 7.2 for cache, sessions, and queues
- PHPUnit 11 for unit and feature testing
- Nginx and PHP-FPM in the production container

### Frontend

- Next.js 16 with the App Router
- React 19 and TypeScript
- Tailwind CSS 4
- Axios for API communication
- Dexie and IndexedDB for offline field storage
- `lucide-react` for interface icons
- Node's built-in test runner for frontend tests

### Platform and integrations

- Docker Compose for local and production-like orchestration
- GitHub Actions for CI and quality gates
- OpenAPI 3.1 API specification
- Ethiopian calendar conversion and Filament Ethiopian date inputs
- Afromessage SMS gateway with a log-based fallback

## Architecture

```text
Citizen Portal / Field PWA / Admin Panel
                 |
                 v
       Laravel REST API and web routes
                 |
    Domain actions, policies, events, services
          |                    |
          v                    v
       MySQL 8          Redis 7.2 / queues / cache
```

The repository also retains Laravel Blade public routes for the dual-mode portal and legacy compatibility. The Next.js application is the unified frontend for the current citizen and field workflows, while Laravel remains the source of truth for business rules and data.

## Quick Start with Docker

### Requirements

- Docker Desktop with Docker Compose
- Git

### Start the stack

```bash
cp .env.docker.example .env.docker
docker compose --env-file .env.docker up -d --build
docker compose exec backend php artisan migrate --seed
```

On Windows PowerShell, the first command can be written as:

```powershell
Copy-Item .env.docker.example .env.docker
```

Compose starts four services: MySQL, Redis, the Laravel backend, and the Next.js frontend.

### Local URLs

- Frontend: http://localhost:3000
- Field operations: http://localhost:3000/field
- Transparency and heatmap: http://localhost:3000/transparency
- Filament administration: http://localhost:8000/admin
- Health endpoint: http://localhost:8000/api/v1/health
- Metrics endpoint: http://localhost:8000/api/v1/metrics

## Development Commands

Backend:

```bash
cd backend
composer install
php artisan migrate --seed
php artisan serve
```

Frontend:

```bash
cd frontend
npm install
npm run dev
```

The frontend expects the backend API URL configured through the environment values used by the application and Docker Compose.

## Testing

Run the backend suite:

```bash
cd backend
php artisan test
```

Run the frontend test suite:

```bash
cd frontend
npm test
```

Useful frontend checks:

```bash
cd frontend
npm run lint
npm run build
```

Backend tests cover API authentication, portal intake, field synchronization, domain actions, security boundaries, notifications, observability, and admin behavior. Frontend tests cover portal tracking, API/shared utilities, and the offline synchronization state machine.

## Repository Structure

```text
Code_Enforcement/
├── backend/                  # Laravel API, domain layer, Filament admin, migrations, tests
├── frontend/                 # Next.js citizen portal and field operations application
├── docs/                     # Architecture, API contracts, testing, deployment, OpenAPI
├── scripts/                  # Docker and environment verification scripts
├── docker-compose.yml        # MySQL, Redis, backend, and frontend services
└── .env.docker.example       # Docker environment template
```

## API Areas

The versioned API is organized into these functional areas:

- `/api/v1/portal`: public metadata, complaints, tips, announcements, and FAQs.
- `/api/v1/auth`: login, current-user lookup, and logout.
- `/api/v1/field`: authenticated master data, alerts, synchronization, attachments, assignments, and field actions.
- `/api/v1/analytics`: heatmap, correlation, and summary data.
- `/api/v1/health` and `/api/v1/metrics`: service health and operational telemetry.

More request and response examples are available in [docs/API_CONTRACTS.md](docs/API_CONTRACTS.md), and the formal schema is in [docs/openapi.yaml](docs/openapi.yaml).

## Further Documentation

- [Current architecture](docs/CURRENT_ARCHITECTURE.md)
- [Testing and verification](docs/PHASE14_TESTING.md)
- [Docker and deployment](docs/PHASE16_DEPLOYMENT_AND_DOCKER.md)
- [Cutover and launch](docs/PHASE17_CUTOVER_AND_LAUNCH.md)

