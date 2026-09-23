# ICAMS — Complete App Flow & Role-Based Access Analysis

> **Integrated Code Authority Management System** for Addis Ababa city-wide code enforcement, awareness campaigns, violation tracking, and paramilitary shift management.

---

## 1. High-Level Architecture

```mermaid
graph TB
    subgraph "Public Layer (No Auth)"
        A["🌐 Next.js Citizen Portal<br/>(frontend, port 3000)"]
        B["🌐 Laravel Blade Portal<br/>(backend /complaint, /tip, /faq)"]
    end

    subgraph "Admin Layer (Auth Required)"
        C["🛡️ Filament Admin Panel<br/>(backend /admin)"]
    end

    subgraph "Field API (Sanctum Auth)"
        D["📱 REST API v1<br/>(/api/v1/field/*)"]
    end

    subgraph "Backend Core"
        E["Laravel 11 + Filament 4"]
        F["MySQL Database"]
        G["Spatie Permissions"]
    end

    A -->|"API calls"| E
    B -->|"Server-side"| E
    C -->|"Filament"| E
    D -->|"Sanctum tokens"| E
    E --> F
    E --> G
```

| Layer | Tech Stack | Purpose |
|-------|-----------|---------|
| **Backend** | Laravel 11 + Filament 4 + Spatie Permission | Admin panel, API, business logic |
| **Frontend** | Next.js (TypeScript) | Citizen portal (complaints, tips, announcements, transparency) |
| **Auth** | Sanctum (SPA + API tokens) | Session auth for admin, token auth for field API |
| **Permissions** | Spatie `HasRoles` trait | 8 roles, 60+ granular permissions |
| **i18n** | English, Amharic, Oromo, Tigrinya | Session/cookie-based locale switching |

---

## 2. The 8 Core Roles (Hierarchy)

```mermaid
graph TD
    SA["🔴 super_admin<br/>ALL permissions<br/>(minus approve/reject/verify)"]
    A["🟠 admin<br/>Sub-City Admin"]
    S["🟡 supervisor<br/>Operations Supervisor"]
    WC["🟢 woreda_coordinator<br/>QA & Verification"]
    FO["🔵 field_officer<br/>Field Patrol Officer"]
    EO["🟣 enforcement_officer<br/>Enforcement & Seizures"]
    CCA["⚪ call_center_agent<br/>Hotline Intake"]
    CCM["⬜ call_center_manager<br/>Hotline Oversight"]

    SA --> A
    A --> S
    A --> WC
    WC --> FO
    S --> EO
    S --> FO
    A --> CCM
    CCM --> CCA
```

> [!IMPORTANT]
> **Separation of Duty**: `approve_engagements`, `reject_engagements`, and `verify_tips` are **exclusive to `woreda_coordinator`**. These are explicitly revoked from `super_admin` and `admin` via [`StrictSeparationOfDutySeeder.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/database/seeders/StrictSeparationOfDutySeeder.php).

---

## 3. Public Portal (No Auth Required)

Citizens interact with the system through **two parallel frontends** connected by a headless cutover middleware:

### 3.1 Next.js Citizen Portal (frontend)

| Page | Route | Purpose |
|------|-------|---------|
| Home | `/` | Landing page with site info |
| Submit Complaint | `/complaints` | File a grievance against officers/services |
| Track Complaint | `/track` | Lookup status by ticket number |
| Submit Tip | `/tips` | Anonymous violation report |
| Announcements | `/announcements` | Public news & campaigns |
| FAQs | `/faqs` | Frequently asked questions |
| Transparency | `/transparency` | Public accountability data |
| Contact | `/contact` | Contact form |

### 3.2 Laravel Blade Portal (backend web routes)

| Route | Controller | Action |
|-------|-----------|--------|
| `GET /` | [`HomeController`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Http/Controllers/Public/HomeController.php) | Landing page |
| `GET/POST /complaint/submit` | [`ComplaintController`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Http/Controllers/Public/ComplaintController.php) | Submit complaint |
| `GET/POST /complaint/track` | `ComplaintController` | Track by ticket |
| `GET /complaint/status/{ticket}` | `ComplaintController` | View complaint status |
| `GET/POST /tip/submit` | [`TipController`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Http/Controllers/Public/TipController.php) | Submit anonymous tip |
| `GET /tip/track/{token}` | `TipController` | Track tip by token |
| `GET /announcements` | [`AnnouncementController`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Http/Controllers/Public/AnnouncementController.php) | List announcements |
| `GET /faq` | [`FaqController`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Http/Controllers/Public/FaqController.php) | FAQ page |
| `GET/POST /contact` | `HomeController` | Contact form |

### 3.3 Public REST API (no auth)

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/v1/portal/complaints` | POST | Submit complaint |
| `/api/v1/portal/complaints/{ticket}` | GET | Track complaint |
| `/api/v1/portal/complaints/{ticket}/live` | GET | Live complaint updates |
| `/api/v1/portal/tips` | POST | Submit anonymous tip |
| `/api/v1/portal/tips/{token}` | GET | Track tip status |
| `/api/v1/portal/announcements` | GET | List announcements |
| `/api/v1/portal/faqs` | GET | FAQs |
| `/api/v1/portal/meta` | GET | Site metadata |

---

## 4. Authenticated Field API (Sanctum)

Used by mobile/field officers for offline-first operations:

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/v1/auth/login` | POST | Get Sanctum token |
| `/api/v1/auth/user` | GET | Current user profile |
| `/api/v1/field/master-data` | GET | Download campaigns, violation types, etc. |
| `/api/v1/field/alerts` | GET | Pending alerts for officer |
| `/api/v1/field/sync` | POST | **Offline sync** — bulk upload engagements |
| `/api/v1/field/attachments` | POST | Upload evidence photos |
| `/api/v1/field/my-engagements` | GET | Officer's own engagement logs |
| `/api/v1/field/complaints` | GET | Assigned complaints |
| `/api/v1/field/complaints/{id}/action` | POST | Record action on complaint |
| `/api/v1/field/confiscations` | POST | Record asset confiscation |

---

## 5. Filament Admin Panel — Navigation Groups & Resources

The admin panel at `/admin` is organized into **navigation groups**. Each resource registers itself only if the user has the required role/permission.

### 5.1 Navigation Groups

| Group | Resources | Primary Roles |
|-------|-----------|---------------|
| **Awareness Management** | Campaigns, Engagement Logs | admin, super_admin, woreda_coordinator, field_officer |
| **Case Management** | Complaints, Tips, Case Assignments, Escalations | admin, super_admin, supervisor, call_center_* |
| **Penalty & Action** | Violators, Violation Records, Penalty Types, Penalty Schedules | admin, super_admin, supervisor, enforcement_officer, field_officer |
| **Shift Management** | Shifts, Shift Assignments, Attendance, Shift Reports, Shift Swaps | admin, super_admin, supervisor, field_officer |
| **HR & Personnel** | Officers, Employees, Departments, Uniform Inventory, Uniform Distribution | admin, super_admin, supervisor |
| **System** | Users, Roles, Permissions, Site Settings, SMS Messages | admin, super_admin |
| **Reports** | Quarterly Reports, Employee Reports | admin, super_admin, supervisor |

---

## 6. Complete Role → CRUD Permission Matrix

### Legend
- ✅ = Full access
- 📖 = Read/View only
- ✏️ = Create + Edit (limited)
- 🔒 = Scoped to own data / jurisdiction
- ❌ = No access
- ⚡ = Special workflow action (approve/reject/escalate)

---

### 6.1 🔴 Super Admin (`super_admin`)

> **Scope**: City-wide — sees ALL data across every sub-city and woreda.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Users** | ✅ | ✅ | ✅ | ✅ | — |
| **Roles & Permissions** | ✅ | ✅ | ✅ | ✅ | — |
| **Site Settings** | ✅ | ✅ | ✅ | ✅ | — |
| **Campaigns** | ✅ | ✅ | ✅ (if not expired) | ✅ | Can select any Sub-City |
| **Engagement Logs** | ✅ | ✅ | ✅ | ✅ | Submit, ~~Approve~~, ~~Reject~~ |
| **Complaints** | ✅ | ❌ | ❌ | ✅ | Assign, Escalate, Close |
| **Tips** | ✅ | ✅ | ❌ | ✅ | Supervisor & Director review |
| **Violation Records** | ✅ | ✅ | ✅ | ✅ | Issue warnings, penalties, seize |
| **Violators** | ✅ | ✅ | ✅ | ✅ | — |
| **Shifts & Attendance** | ✅ | ✅ | ✅ | ✅ | Override attendance lock |
| **Officers & Employees** | ✅ | ✅ | ✅ | ✅ | — |
| **Reports** | ✅ | ✅ | ✅ | ✅ | All reports |
| **SMS Messages** | ✅ | ✅ | — | — | Bulk SMS |

> [!WARNING]
> Despite having "all permissions", `approve_engagements`, `reject_engagements`, and `verify_tips` are **explicitly revoked** from super_admin to enforce separation of duty.

---

### 6.2 🟠 Admin (`admin`)

> **Scope**: Sub-City level — sees data within their assigned sub-city.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Users** | ✅ | ✅ | ✅ | ✅ | — |
| **Site Settings** | ✅ | ✅ | ✅ | ✅ | — |
| **Campaigns** | 🔒 Sub-City | ✅ | ✅ | ✅ | — |
| **Engagement Logs** | 🔒 Sub-City | ✅ | ✅ | ✅ | ~~Approve~~, ~~Reject~~ |
| **Complaints** | ✅ | ❌ | ❌ | ✅ | Assign, Escalate |
| **Tips** | ✅ | ✅ | ❌ | — | Review workflow |
| **Violation Records** | ✅ | ✅ | ✅ | ✅ | — |
| **Violators** | ✅ | ✅ | ✅ | ✅ | — |
| **Shifts** | ✅ | ✅ | ✅ | — | — |
| **Officers** | ✅ | ✅ | ✅ | — | — |
| **Penalty Schedules** | ✅ | ✅ | ✅ | — | — |
| **Inventory** | ✅ | ✅ | ✅ | — | — |
| **Reports** | ✅ | ✅ | ✅ | — | All reports |

---

### 6.3 🟢 Woreda Coordinator (`woreda_coordinator`)

> **Scope**: Woreda level — sees campaigns in their woreda + sub-city-wide (if no woreda set). **Exclusive approval authority**.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Campaigns** | 🔒 Woreda | ✅ | ✅ | — | — |
| **Engagement Logs** | 🔒 Woreda (submitted+approved+rejected+own) | ✅ | 🔒 Own drafts | 🔒 Own drafts | ⚡ **Approve**, ⚡ **Reject** (exclusive!) |
| **Volunteer Tips** | 🔒 Woreda | — | — | — | ⚡ **Verify Tips** (exclusive!) |
| **Reports** | 🔒 Woreda | — | — | — | Local KPIs |
| **Other Resources** | ❌ | ❌ | ❌ | ❌ | — |

> [!TIP]
> The coordinator is the **quality gate** in the system. They review submitted engagement logs and volunteer tips, and their approval signature (የረጋገጠው ሀላፊ ስም ፊርማ) locks the record.

---

### 6.4 🟡 Supervisor (`supervisor`)

> **Scope**: Sub-City/Woreda level for case management, violations, and shift oversight.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Complaints** | 🔒 Jurisdiction | ❌ | ❌ | — | ⚡ Assign cases, ⚡ Escalate |
| **Violation Records** | ✅ | — | ✅ | — | ⚡ Verify, ⚡ Escalate to court/task force |
| **Violators** | ✅ | — | — | — | — |
| **Confiscated Assets** | ✅ | — | ✅ | — | Track lifecycle |
| **Shifts** | ✅ | — | — | — | Assign shifts |
| **Shift Assignments** | ✅ | ✅ | ✅ | — | — |
| **Attendance** | ✅ | — | — | — | ⚡ Verify attendance |
| **Shift Reports** | ✅ | — | — | — | — |
| **Shift Swaps** | ✅ | — | — | — | ⚡ Approve swap |
| **Officers** | ✅ | — | — | — | — |
| **Reports** | ✅ | — | — | — | — |

---

### 6.5 🔵 Field Officer (`field_officer`)

> **Scope**: Woreda level for awareness. Sees only assigned complaints and own data.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Campaigns** | 🔒 Woreda | — | — | — | — |
| **Engagement Logs** | 🔒 Own | ✅ | 🔒 Own (draft/rejected only) | 🔒 Own (draft/rejected) | ⚡ Submit for approval |
| **Complaints** | 🔒 Assigned only | — | — | — | ⚡ Record action on complaint |
| **Violation Records** | 🔒 View | ✅ | 🔒 Own | — | Issue warning letters |
| **Violators** | ✅ | ✅ | ✅ | — | — |
| **Shifts** | 📖 | — | — | — | — |
| **Attendance** | 🔒 Own | ✅ (clock in/out) | — | — | — |
| **Shift Reports** | — | ✅ Submit | — | — | — |

> [!NOTE]
> Field officers use the **offline sync API** (`/api/v1/field/sync`) to batch-upload engagement logs when connectivity is available. Drafts are saved locally and synced later.

---

### 6.6 🟣 Enforcement Officer (`enforcement_officer`)

> **Scope**: Woreda level. Focuses on penalties, seizures, and enforcement actions.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Campaigns** | 🔒 Woreda | — | — | — | — |
| **Violation Records** | ✅ | ✅ | ✅ | — | ⚡ Issue penalty receipts, ⚡ Issue warnings, ⚡ Seize assets |
| **Violators** | ✅ | ✅ | ✅ | — | — |
| **Confiscated Assets** | ✅ | ✅ | ✅ | — | ⚡ Track lifecycle (impound/auction/destroy) |
| **Payment Tracking** | ✅ | — | — | — | — |
| **Escalations** | — | ✅ | — | — | ⚡ Escalate to court, ⚡ Escalate to task force |

---

### 6.7 ⚪ Call Center Agent (`call_center_agent`)

> **Scope**: Tip intake only.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Tips** | 🔒 Own tips only | ✅ | ❌ | ❌ | — |
| **All Other** | ❌ | ❌ | ❌ | ❌ | — |

---

### 6.8 ⬜ Call Center Manager (`call_center_manager`)

> **Scope**: All tips via hotline, review workflow.

| Resource | View | Create | Edit | Delete | Special |
|----------|------|--------|------|--------|---------|
| **Tips** | ✅ All call center tips | ✅ | ❌ | — | ⚡ Supervisor review, ⚡ Director review, ⚡ Manage workflow |
| **All Other** | ❌ | ❌ | ❌ | ❌ | — |

---

## 7. Core Data Flows

### 7.1 Awareness → Verification → Enforcement Loop

```mermaid
sequenceDiagram
    participant Admin as 🟠 Admin
    participant WC as 🟢 Woreda Coordinator
    participant FO as 🔵 Field Officer
    participant EO as 🟣 Enforcement Officer

    Admin->>Admin: Create Campaign (city-wide)
    Admin-->>WC: Campaign visible in woreda
    WC-->>FO: Campaign visible to assigned officers

    FO->>FO: Conduct engagement (house-to-house / coffee ceremony / org)
    FO->>FO: Save as Draft (offline capable)
    FO->>WC: Submit for Approval

    alt Approved
        WC->>WC: ⚡ Approve (signs as የረጋገጠው ሀላፊ)
        WC-->>EO: Verified tips become visible
    else Rejected
        WC->>FO: ⚡ Reject (with reason note)
        FO->>FO: Revise & Resubmit
    end

    EO->>EO: Investigate verified tip
    EO->>EO: Record Violation → Warning or Penalty
    EO->>EO: Seize assets if needed
```

### 7.2 Complaint Lifecycle

```mermaid
stateDiagram-v2
    [*] --> pending: Citizen submits (public portal)
    pending --> assigned: Supervisor assigns officer
    assigned --> in_progress: Officer begins investigation
    in_progress --> resolved: Officer resolves
    in_progress --> escalated: Supervisor escalates
    escalated --> resolved: Resolution after escalation
    resolved --> closed: Admin closes
    pending --> closed: Admin closes directly
```

> [!IMPORTANT]
> **Complaints cannot be created from the admin panel** — `canCreate()` returns `false`. They flow exclusively from the public portal. Admin users can only **view, assign, escalate, and close** them.

### 7.3 Tip (Hotline) Workflow

```mermaid
stateDiagram-v2
    [*] --> new: Call Center Agent creates
    new --> pending_supervisor_review: Auto-transition
    pending_supervisor_review --> pending_director_review: Supervisor approves
    pending_supervisor_review --> rejected: Supervisor rejects
    pending_director_review --> verified: Director approves
    pending_director_review --> rejected: Director rejects
    verified --> investigating: Assigned to enforcement
    investigating --> resolved: Officer closes
```

### 7.4 Violation → Warning/Penalty Escalation

```mermaid
flowchart LR
    A["Violation Recorded"] --> B{Immediate Penalty?}
    B -->|Yes| C["Penalty Receipt Auto-Created"]
    B -->|No| D["Warning Letter #1"]
    D --> E["Warning Letter #2"]
    E --> F["Warning Letter #3"]
    F --> G["Auto-Penalty on 3rd Warning"]
    G --> H{Confiscation?}
    H -->|Yes| I["Register Confiscated Asset<br/>Track lifecycle"]
    H -->|No| J["Payment Tracking"]
    C --> H
```

---

## 8. Data Scoping (Jurisdiction)

The system enforces **strict geographic data siloing** via [`JurisdictionHelper`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Helpers/JurisdictionHelper.php):

| Role | Data Scope |
|------|-----------|
| `super_admin` | **All** sub-cities and woredas |
| `admin` | Their **sub-city** only |
| `supervisor` | Their **sub-city/woreda** |
| `woreda_coordinator` | Their **woreda** + sub-city unscoped campaigns |
| `field_officer` | Their **woreda** for campaigns; **own data** for engagements |
| `enforcement_officer` | Their **woreda** for campaigns; scoped violations |
| `call_center_*` | All tips (no geographic scope) |

> Each user has `woreda_id` and `sub_city_id` on the [`User`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Models/User.php) model. Every `getEloquentQuery()` override on Filament resources filters records by these fields. If no jurisdiction is found, the default is `whereRaw('1=0')` — **show nothing**.

---

## 9. Key Source Files Reference

| Area | File |
|------|------|
| Roles & Permissions Seeder | [`RolesAndPermissionsSeeder.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/database/seeders/RolesAndPermissionsSeeder.php) |
| Separation of Duty | [`StrictSeparationOfDutySeeder.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/database/seeders/StrictSeparationOfDutySeeder.php) |
| API Routes | [`api.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/routes/api.php) |
| Web Routes | [`web.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/routes/web.php) |
| User Model | [`User.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Models/User.php) |
| Panel Access Helper | [`PanelAccess.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Support/Filament/PanelAccess.php) |
| Campaign Resource | [`CampaignResource.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Resources/CampaignResource.php) |
| Engagement Resource | [`AwarenessEngagementResource.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Resources/AwarenessEngagementResource.php) |
| Complaint Resource | [`ComplaintResource.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Resources/ComplaintResource.php) |
| Tip Resource | [`TipResource.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Resources/TipResource.php) |
| Violation Resource | [`ViolationRecordResource.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Resources/ViolationRecordResource.php) |
| Dashboard | [`Dashboard.php`](file:///c:/Users/hp/Desktop/real_Projects/Code_Enforcement/backend/app/Filament/Pages/Dashboard.php) |

---

## 10. Demo Accounts

All seeded with password: **`123456`**

| Role | Email | Username |
|------|-------|----------|
| Super Admin | superadmin@gmail.com | superadmin |
| Admin | admin@gmail.com | admin |
| Woreda Coordinator | coordinator@gmail.com | coordinator |
| Supervisor | supervisor@gmail.com | supervisor |
| Field Officer | field.officer@gmail.com | field.officer |
| Enforcement Officer | enforcement.officer@gmail.com | enforcement.officer |
| Call Center Agent | callcenter.agent@gmail.com | callcenter.agent |
| Call Center Manager | callcenter.manager@gmail.com | callcenter.manager |
