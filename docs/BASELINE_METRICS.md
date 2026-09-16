# Baseline Performance Metrics — ICAMS / Denb

## 1. Initial State Baseline Assessment

Prior to optimization, the application exhibited severe latency characteristics under the default development configuration:

| Metric / Endpoint | Initial State Baseline | Root Cause Diagnosis |
|---|---|---|
| `/health` | **~8,500 ms** (Initial cold boot) | Uncached configuration, filesystem class autoload scanning on each request under `php artisan serve`. |
| `/admin/login` page load | **~29,000 ms** (Cold boot) / **~4,200 ms** (Warm) | Filament discovery scanning 27 resources and multiple widgets, compiling Blade + Livewire assets dynamically. |
| `/admin/login` authentication POST | **~1,800 ms – 3,200 ms** | **Double Bcrypt validation overhead** in `app/Filament/Pages/Auth/Login.php`: when logging in with a username, the guard first attempts email authentication (calculating Bcrypt rounds=12), fails, and then calculates Bcrypt rounds=12 a second time for username. |
| `/admin` dashboard render | **~3,500 ms – 6,000 ms** | 4 heavy widgets (`AwarenessStatsOverview`, `LatestEngagementsWidget`, `StrategyEfficiencyVisual`, `CaseManagementWidget`) mounted simultaneously, executing 12+ unindexed count and aggregate queries. |
| Memory usage per request | **~48 MB – 64 MB** | Heavy in-memory class discovery across 147 routes and 41 models. |

---

## 2. Optimization Targets (Phase 1 Exit Criteria)

1. **Authentication:**
   - Single-attempt credential resolution (Email vs Username pre-flight check).
   - Target POST `/admin/login` duration: **< 600 ms**.
2. **Admin Dashboard:**
   - Eager-loading and index scoping for `AwarenessEngagement` queries.
   - Cache dashboard aggregate statistics with 60–300s TTL.
   - Target `/admin` dashboard load time: **< 1,200 ms** warm.
3. **Framework Optimization:**
   - Pre-compiled routing, configuration, and event manifests via `php artisan optimize`.
   - Target `/health` latency: **< 80 ms**.
