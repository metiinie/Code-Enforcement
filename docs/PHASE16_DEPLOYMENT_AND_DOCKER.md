# Phase 16: Production Hardening, Multi-Stage Docker Containerization & CI/CD Pipelines

## 1. Overview & Architecture

Phase 16 packages the entire **Integrated Code Authority Management System (ICAMS / ዴንብ)** into standardized, production-grade OCI container images with multi-stage builds, orchestrated local/staging environments via Docker Compose, and continuous integration via GitHub Actions.

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│                           ICAMS CONTAINER ECOSYSTEM                          │
├──────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│   Host Port: 3000                 Host Port: 3001            Host Port: 8000 │
│          │                               │                          │        │
│          ▼                               ▼                          ▼        │
│  ┌───────────────┐               ┌───────────────┐          ┌──────────────┐ │
│  │ icams-citizen │               │  icams-field  │          │ icams-backend│ │
│  │ (Next.js 16)  │               │  (Vite PWA)   │          │ (PHP 8.3 FPM │ │
│  │ Standalone    │               │  Nginx Alpine │          │  + Nginx)    │ │
│  └───────┬───────┘               └───────┬───────┘          └───────┬──────┘ │
│          │                               │                          │        │
│          └───────────────────────┬───────┴──────────────────────────┘        │
│                                  │                                           │
│                                  ▼                                           │
│                    ┌────────────────────────────┐                            │
│                    │     icams-network (Bridge) │                            │
│                    └──────┬──────────────┬──────┘                            │
│                           │              │                                   │
│                           ▼              ▼                                   │
│                    ┌──────────────┐ ┌──────────────┐                         │
│                    │ icams-mysql  │ │ icams-redis  │                         │
│                    │  (MySQL 8.0) │ │ (Redis 7.2)  │                         │
│                    └──────────────┘ └──────────────┘                         │
└──────────────────────────────────────────────────────────────────────────────┘
```

---

## 2. Containerized Services Matrix

| Service Name | Base Image | Multi-Stage Target | Exposed Port | Purpose |
|---|---|---|---|---|
| `backend` | `php:8.3-fpm-alpine` | `production` | `8000` | Laravel 11/12 API, Filament 3 Backoffice, Nginx FastCGI, Supervisord worker |
| `citizen` | `node:20-alpine` | `runner` | `3000` | Next.js 16 Citizen Portal with Turbopack & standalone server |
| `field` | `nginx:alpine` | `runner` | `3001` | React 19 + Vite Field PWA with Dexie DB v3 & Service Worker |
| `mysql` | `mysql:8.0` | — | `3306` | Municipal relational database (`callcenter`) |
| `redis` | `redis:7.2-alpine` | — | `6379` | In-memory cache, session store, and async queue broker |

---

## 3. Local & Staging Deployment Instructions

### Step 1: Copy Environment Template
```bash
cp .env.docker.example .env.docker
```

### Step 2: Build & Start All Services
```bash
docker compose --env-file .env.docker up -d --build
```

### Step 3: Verify Service Health
```bash
docker compose ps
```
All containers should display status `Up` (with `mysql` and `redis` reporting `healthy`).

### Step 4: Seed Database (Initial Setup)
```bash
docker compose exec backend php artisan migrate --seed
```

### Step 5: Access System Portals
- **Citizen Portal:** [http://localhost:3000](http://localhost:3000)
- **Citizen Transparency Map:** [http://localhost:3000/transparency](http://localhost:3000/transparency)
- **Field Officer PWA:** [http://localhost:3001](http://localhost:3001)
- **Filament Admin Backoffice:** [http://localhost:8000/admin](http://localhost:8000/admin)
- **System Health Endpoint:** [http://localhost:8000/api/v1/health](http://localhost:8000/api/v1/health)
- **Observability Metrics:** [http://localhost:8000/api/v1/metrics](http://localhost:8000/api/v1/metrics)

---

## 4. Production Hardening Checklist

1. **Secret Encryption:** Ensure `APP_KEY` is generated using `php artisan key:generate --show` and stored in a secure secret manager (e.g., AWS Secrets Manager, HashiCorp Vault).
2. **Database Passwords:** Replace default passwords in `.env.docker` with strong random 32-character strings.
3. **SSL/TLS Termination:** Place an external reverse proxy (Cloudflare, AWS ALB, Traefik, or Certbot Nginx) terminating HTTPS on port 443 with HSTS headers.
4. **Volume Backups:** Establish cron backups for `mysql_data` and `storage_uploads` named volumes.
5. **Worker Scaling:** Adjust `numprocs` in `backend/docker/supervisord.conf` for `laravel-worker` to scale queue consumers based on system load.

---

## 5. Continuous Integration (GitHub Actions)

Workflow file: `.github/workflows/ci.yml`
- **`backend-ci`:** Tests Laravel API against live MySQL 8 and Redis service containers (all 59 PHPUnit tests).
- **`frontend-ci`:** Executes unit tests and compiles production builds for all frontend workspaces (19 tests).
- **`docker-validation`:** Validates Dockerfile syntax and Compose configurations on every push and pull request to `main`.
