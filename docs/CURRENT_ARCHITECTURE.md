# Current Architecture Document — ICAMS / Denb

## 1. System Identity & Context
- **Name:** Integrated Code Authority Management System (ICAMS) / ዴንብ (Denb)
- **Organization:** Addis Ababa City Administration — Law Enforcement Authority
- **Framework & Runtime:** Laravel Framework 12.56.0 on PHP 8.3.30
- **Database:** MySQL 8.x (`callcenter` database)
- **Git Branch:** `migration/denb-modernization`

---

## 2. Core Modules & Domain Model Matrix

The application coordinates municipal enforcement across 11 Sub-Cities and their respective Woredas.
Total Eloquent Models: **41 Models**

| Domain Category | Models | Functional Responsibility |
|---|---|---|
| **Awareness & Community** | `Campaign`, `AwarenessEngagement`, `EngagementAttendee`, `VolunteerTip` | Block-level house-to-house (*ቤት ለቤት*), coffee ceremony (*ቡና ጠጡ*), and community org (*በአደረጃጀት*) campaigns; volunteer tip collection. |
| **Citizen Complaints & Tips** | `Complaint`, `Tip`, `CaseAssignment`, `CaseUpdate`, `Escalation` | Public intake of law enforcement violations; ticket generation, supervisor/director reviews, case assignment to officers. |
| **Enforcement & Sanctions** | `ViolationRecord`, `ViolationType`, `Violator`, `PenaltyReceipt`, `PenaltySchedule`, `PenaltyType`, `PenaltyAssignment`, `WarningLetter`, `ConfiscatedAsset` | Tracking violators, penalty schedules, fine issuance, receipt issuance, warning letters, and seized illegal inventory. |
| **Workforce & Operations** | `Officer`, `Employee`, `Department`, `Shift`, `ShiftAssignment`, `ShiftSwap`, `Attendance`, `DailyShiftReport`, `IncidentReport`, `LeaveRequest`, `EmployeeDisciplineHistory` | Paramilitary police officer deployment, shift rotas, geolocated attendance, incident reports, and uniform inventory/distribution. |
| **Jurisdiction & System** | `SubCity`, `Woreda`, `User`, `SiteSetting`, `SmsMessage`, `ActivityLog`, `Announcement`, `QuarterlyReport` | Geographic boundary hierarchy, RBAC, SMS history, dynamic portal CMS. |

---

## 3. Backoffice Admin Panel (Filament PHP)
- **Panel ID:** `admin` (Route prefix: `/admin`)
- **Version:** Filament PHP 5.3 / Livewire 3
- **Registered Resources (27 total):**
  - `ActionTypeResource`, `AttendanceResource`, `AwarenessEngagementResource`, `CampaignResource`, `CaseAssignmentResource`, `ComplaintResource`, `EscalationResource`, `IncidentReportResource`, `LeaveRequestResource`, `OfficerResource`, `PenaltyScheduleResource`, `PenaltyTypeResource`, `PermissionResource`, `QuarterlyReportResource`, `RoleResource`, `ShiftAssignmentResource`, `ShiftReportResource`, `ShiftResource`, `ShiftSwapResource`, `SiteSettingResource`, `SmsMessageResource`, `TipResource`, `UniformDistributionResource`, `UniformInventoryResource`, `UserResource`, `ViolationRecordResource`, `ViolatorResource`.
- **Global Dashboard Widgets:**
  - `AwarenessStatsOverview`: Scoped campaign, approval, and reach statistics.
  - `LatestEngagementsWidget`: Recent 10 engagement logs table.
  - `StrategyEfficiencyVisual`: Chart visual of engagement reach by strategy.
  - `CaseManagementWidget`: Aggregates for pending complaints, supervisor queue, open violations, overdue payments, and transfers.
- **Custom Auth Page:**
  - `App\Filament\Pages\Auth\Login`: Custom login with rate limiting and dual email/username authentication.

---

## 4. Public Citizen Portal (Blade + Bootstrap)
- **Layout:** `resources/views/layouts/portal.blade.php` with Arsha Bootstrap 5 theme.
- **Key Routes:**
  - `/` -> `HomeController@index`
  - `/announcements` & `/announcements/{id}` -> `AnnouncementController`
  - `/faq` -> `FaqController@index`
  - `/complaint/submit`, `/complaint/track`, `/complaint/status/{ticket}` -> `ComplaintController`
  - `/tip/submit`, `/tip/track/{token}` -> `TipController`
  - `/contact` -> `HomeController@contact`
  - `/locale/{locale}` -> Dynamic language switcher (`en` <-> `am`)

---

## 5. Offline Field PWA & Sync Architecture
- **PWA Assets:**
  - `public/manifest.json`: Web application manifest
  - `public/sw.js`: Service worker caching static assets and offline fallback
  - `public/offline.html`: Offline status screen
- **Offline Sync Endpoints:**
  - `GET /api/offline/master-data`: Returns active campaigns, sub-cities, woredas, and violation types for local caching.
  - `POST /api/offline/sync`: Accepts batches of locally created UUID-keyed records (`awareness_engagement` and `volunteer_tip`) with base64 evidence photos and touch signatures.

---

## 6. SMS & External Integrations
- **SMS Gateway Driver:** `App\Services\Sms\Drivers\AfromessageSmsGateway`
  - Sends transactional SMS notifications to violators and citizens submitting complaints/tips.
  - Fallback driver: `LogSmsGateway`.
- **Calendar & Localization:**
  - `andegna/calender` for Ethiopian calendar conversion.
  - `agelgil/filament-ethiopic-calendar` for Filament Ethiopian date inputs.
