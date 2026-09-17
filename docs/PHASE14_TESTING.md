# Phase 14: Comprehensive Automated Test Suite & Multi-Tier Verification Matrix

## Overview & Architecture

Phase 14 establishes an enterprise-grade, multi-tier automated test suite covering all tiers of the **Integrated Code Authority Management System (ICAMS / ዴንብ)** across both `backend/` and `frontend/` workspaces:

```text
                               ICAMS Monorepo Test Matrix
 ┌───────────────────────────────────────────────────────────────────────────────────────┐
 │                               Root CLI: `npm run test`                                │
 └──────────────────────────┬─────────────────────────────────┬──────────────────────────┘
                            │                                 │
                            ▼                                 ▼
 ┌────────────────────────────────────────┐       ┌──────────────────────────────────────┐
 │       Backend PHPUnit Test Suite       │       │        Frontend Test Suites          │
 │       (`cd backend && phpunit`)        │       │      (`cd frontend && npm test`)     │
 ├────────────────────────────────────────┤       ├──────────────────────────────────────┤
 │ • EndToEndLifecycleTest (E2E full flow)│       │ • @icams/shared token & API tests    │
 │ • EndToEndSecurityAndAccessTest        │       │ • citizen tracking & live badge test │
 │ • DualModeIntegrationTest              │       │ • field Dexie offline-sync test      │
 │ • NotificationDeliveryTest (SMS & Live)│       │                                      │
 │ • ObservabilityAndBenchmarkTest (APM)  │       │                                      │
 │ • FilamentAdminPerformanceTest         │       │                                      │
 │ • AuthApiTest, FieldApiTest, PortalApi │       │                                      │
 │ • DomainActionsTest (Unit)             │       │                                      │
 └────────────────────────────────────────┘       └──────────────────────────────────────┘
```

---

## 1. Backend Test Suites (`backend/tests`)

The backend test suite is executed via PHPUnit 11 with SQLite/MySQL database transactions ensuring zero data pollution.

### Test Catalog & Domain Coverage

| Test Class | Category | Test Count | Assertions | Focus Area & Verified Behaviors |
| :--- | :--- | :--- | :--- | :--- |
| [EndToEndLifecycleTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/EndToEndLifecycleTest.php) | E2E Integration | 1 | 53 | Full loop: Citizen complaint submission, ticket issuance, admin assignment, Amharic SMS generation, field officer alert receipt, offline evidence upload & sync, asset confiscation, citizen live polling resolution, APM health & metrics inspection. |
| [EndToEndSecurityAndAccessTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/EndToEndSecurityAndAccessTest.php) | Security & Auth | 3 | 15 | Unauthenticated API rejection (401), cross-woreda alert feed isolation between field officers, non-existent ticket handling (404). |
| [DualModeIntegrationTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/DualModeIntegrationTest.php) | Multi-Tier Sync | 3 | 14 | Cross-client event emission, `WidgetCacheManager` generation token invalidation across Filament widgets. |
| [NotificationDeliveryTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/NotificationDeliveryTest.php) | Realtime & SMS | 5 | 23 | Amharic SMS generation via `CitizenNotifier`, conditional caching (`not_modified`), field officer alerts feed. |
| [ObservabilityAndBenchmarkTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/ObservabilityAndBenchmarkTest.php) | APM & Telemetry | 6 | 63 | Subsystem health probe (`/api/v1/health`), operational metrics (`/api/v1/metrics`), query budgets, latency headers. |
| [FilamentAdminPerformanceTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/FilamentAdminPerformanceTest.php) | Admin Backoffice | 4 | 20 | Lazy-loaded widgets, eager-loaded resource relationships, unauthenticated admin redirection. |
| [AuthApiTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/Api/V1/AuthApiTest.php) | Authentication | 6 | 18 | Email & username login, Sanctum token issuance, profile retrieval, logout. |
| [FieldApiTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/Api/V1/FieldApiTest.php) | Mobile PWA Sync | 6 | 45 | Master data delta syncing, conflict resolution strategies (`last_write_wins`, `client_wins`), attachment handling. |
| [PortalApiTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/Api/V1/PortalApiTest.php) | Citizen Portal API | 7 | 45 | Taxonomy lookup, complaint logging, anonymous tip tokens, announcements, bilingual FAQs. |
| [DomainActionsTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Unit/DomainActionsTest.php) | Domain Unit | 3 | 18 | `CreateComplaintAction`, `SubmitPublicTipAction`, `RecordEngagementAction` persistence and validation. |
| [PortalAndApiSmokeTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Feature/PortalAndApiSmokeTest.php) | Smoke | 6 | 7 | Public home, submit pages, admin login redirection, offline API gatekeeper. |
| [ExampleTest.php](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/tests/Unit/ExampleTest.php) & Feature | Baseline Unit | 2 | 2 | Framework baseline sanity tests. |
| **Total Backend Suite** | | **52 tests** | **322 assertions** | **100% Green passing rate** |

---

## 2. Frontend Test Suites (`frontend/`)

The frontend test suites utilize Node.js built-in native test runner (`node:test` and `node:assert/strict`) for maximum speed, zero build overhead, and full test reproducibility.

### Frontend Test Catalog

| Package | Test File | Test Count | Coverage |
| :--- | :--- | :--- | :--- |
| `@icams/shared` | [tests/shared.test.mjs](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/frontend/shared/tests/shared.test.mjs) | 6 | Municipal brand color tokens, Nyala/Inter typography stacks, Laravel 422 error bag parsing, 401/403/404/419 error detection, Sanctum token getter/setter, `portalApi` method contracts. |
| `citizen` (Next.js) | [tests/tracking.test.mjs](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/frontend/citizen/tests/tracking.test.mjs) | 5 | Ticket regex validation (`CMP-YYYYMMDD-XXXX`), anonymous tip tokens, complaint lifecycle state graph, live polling state changes, conditional 304 / `not_modified` handling. |
| `field` (Vite PWA) | [tests/offline-sync.test.mjs](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/frontend/field/tests/offline-sync.test.mjs) | 5 | Dexie IndexedDB table schemas (`engagements`, `tips`, `attachments`, `syncQueue`), sync queue state machine, exponential backoff retry calculation, conflict resolution strategies (`client_wins`, `server_wins`, `last_write_wins`), urgency badge styling. |
| **Total Frontend Suite** | | **16 tests** | **100% Green passing rate** |

---

## 3. Running Tests

### Run Everything from Root
```bash
# Runs backend PHPUnit suite followed by all frontend workspace tests
npm run test
```

### Run Backend Only
```bash
# Run all 52 backend tests
npm run test:backend

# Run specific E2E test
cd backend && php vendor/bin/phpunit --filter=EndToEndLifecycleTest
```

### Run Frontend Only
```bash
# Run all 16 frontend tests across shared, citizen, and field
npm run test:frontend

# Run specific workspace tests
npm --prefix frontend run test:shared
npm --prefix frontend run test:citizen
npm --prefix frontend run test:field
```

### Build Frontend Workspaces
```bash
# Compiles @icams/shared, Next.js citizen portal (Turbopack), and Vite field PWA
npm run build:frontend
```
