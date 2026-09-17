# Phase 17: Final Production Cutover, Monolith Decommissioning & System Launch Readiness

## 1. Executive Summary & Migration Completion

With Phase 17, the migration of the **Integrated Code Authority Management System (ICAMS / ዴንብ)** from a legacy monolith to a modern decoupled micro-modular architecture is **100% complete**.

All 17 roadmap phases have been designed, implemented, tested, and verified across backend and frontend tiers:
- **Core Domain & Backend:** Laravel 11/12 on PHP 8.3 with MySQL 8.0, Redis 7.2, Domain-Driven Design (`app/Domain/`), Filament 3 Backoffice, and APM telemetry.
- **Citizen Experience:** Modern Next.js 16 Citizen Portal with Turbopack, standalone production container, and real-time tracking.
- **Frontline Operations:** React 19 + Vite Field Officer PWA with Dexie DB v3, offline sync engine, biometric signatures, and GIS heatmap analytics.
- **Deployment & QA:** Multi-stage OCI Docker containers, Docker Compose staging orchestration, GitHub Actions CI/CD, and 64 automated backend tests + 19 frontend workspace tests.

---

## 2. Cutover Configuration: Headless vs. Dual-Mode

ICAMS supports two production operational modes configured via environment variables:

```env
# In backend/.env or .env.docker:
HEADLESS_PORTAL=true
CITIZEN_PORTAL_URL=http://localhost:3000
```

### Mode A: Full Headless Cutover (`HEADLESS_PORTAL=true`)
- All legacy monolithic portal URLs (`/`, `/complaint/*`, `/tip/*`, `/transparency`, `/track/*`) automatically issue an HTTP 302 redirect directly to the modern Next.js Citizen Portal.
- Laravel functions exclusively as a high-throughput headless API gateway (`/api/v1/*`) and Filament 3 backoffice (`/admin`).
- Eliminates legacy Blade template maintenance while ensuring zero broken links for bookmarks or search engines.

### Mode B: Dual-Mode Coexistence (`HEADLESS_PORTAL=false`)
- Default mode for phased rollouts or disaster fallback.
- Legacy Blade templates continue to render alongside the decoupled Next.js Citizen Portal and Vite Field PWA with zero data collisions.

---

## 3. Master Database Seeding & Clean-Slate Provisioning

To provision a fresh database instance with all municipal master data, taxonomy, administrative roles, and demo scenarios:

```bash
# In backend/ or inside icams-backend container:
php artisan migrate:fresh --seed
```

The master `DatabaseSeeder` orchestrates all modules in dependency order:
1. `RolesAndPermissionsSeeder`: Global municipal RBAC permissions.
2. `ModuleOneRolesSeeder`: Community awareness roles (`paramilitary`, `coordinator`, `officer`, `admin`).
3. `SiteSettingSeeder`: Amharic and English municipal portal branding and emergency hotlines.
4. Default Test Users: Pre-configured test accounts (`admin`, `supervisor`, `officer`).
5. `ShiftsSeeder`: Morning, Afternoon, and Night municipal shift schedules.
6. `AddisAbabaLocationSeeder`: All 11 Addis Ababa sub-cities and woredas.
7. `PenaltyModuleSeeder`: Violation taxonomy, fine schedules, and baseline enforcement records.

---

## 4. Production Daemon & Schedule Supervision

### 1. Queue Workers (`supervisord`)
In production, queue workers process async SMS notifications, event broadcasts, and activity logging.
Configured in `backend/docker/supervisord.conf`:
```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/html/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
```

### 2. Scheduled Cron Jobs
Add the Laravel schedule runner to the host or cron container:
```bash
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks automatically executed:
- Escalation of overdue penalties (`penalties:escalate`)
- Confiscated asset transfer alerts (`assets:check-transfers`)
- System health & telemetry aggregation (`telemetry:aggregate`)

---

## 5. Production Launch Pre-Flight Checklist

| Check | Target | Verification Command | Status |
|---|---|---|---|
| **PHPUnit Test Suite** | 64 tests / 417 assertions | `php vendor/bin/phpunit` | **PASSED (100%)** |
| **Frontend Workspaces** | 19 tests across 3 packages | `npm test` | **PASSED (100%)** |
| **Next.js Standalone Build** | 13 routes compiled | `npm --workspace=citizen run build` | **PASSED (100%)** |
| **Field Vite PWA Build** | 1,976 modules transformed | `npm --workspace=field run build` | **PASSED (100%)** |
| **Docker Compose Config** | 5 services verified | `powershell scripts\verify-docker-configs.ps1` | **PASSED (100%)** |
| **Root Package Isolation** | 0 root package.json files | `Get-ChildItem -Filter package*.json` | **PASSED (0 Files)** |
| **Observability Telemetry** | APM headers on all requests | `GET /api/v1/health` & `/api/v1/metrics` | **OPERATIONAL** |

---

## 6. Disaster Recovery & Rollback Runbook

### Database Backup
```bash
docker compose exec mysql mysqldump -u root -p callcenter > backup_$(date +%Y%m%d_%H%M%S).sql
```

### Database Restore
```bash
docker compose exec -T mysql mysql -u root -p callcenter < backup_file.sql
```

### Emergency Rollback to Dual-Mode
If an issue occurs on the Next.js frontend during peak municipal hours:
1. Set `HEADLESS_PORTAL=false` in `.env`.
2. Reload backend: `docker compose restart backend`.
3. Legacy Blade portal immediately resumes serving traffic with zero downtime.
