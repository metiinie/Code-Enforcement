# API Contracts Document — ICAMS / Denb

This document details the existing API endpoints and specifies the target contracts for the Next.js Citizen Portal and React Field PWA.

---

## Part 1: Current Field API Endpoints

### 1. `GET /api/offline/master-data`
- **Auth:** `auth:sanctum` (Session/Token)
- **Purpose:** Downloads foundational reference taxonomy for offline IndexedDB caching on field devices.
- **Query Params:** None
- **Response Format:**
```json
{
  "cached_at": "2026-09-16T08:50:00Z",
  "campaigns": [
    {
      "id": 1,
      "name_am": "የፅዳት እና ደንብ ማስከበር ንቅናቄ",
      "category": "environmental",
      "sub_city_id": 2,
      "woreda_id": 5
    }
  ],
  "sub_cities": [
    { "id": 1, "name_am": "አራዳ" },
    { "id": 2, "name_am": "ቂርቆስ" }
  ],
  "woredas": [
    { "id": 1, "name_am": "ወረዳ 01", "sub_city_id": 1 }
  ],
  "violation_types": [
    { "key": "illegal_trade", "label": "ያልተፈቀደ ንግድ" },
    { "key": "illegal_construction", "label": "ህገወጥ ግንባታ" }
  ]
}
```

---

### 2. `POST /api/offline/sync`
- **Auth:** `auth:sanctum`
- **Purpose:** Batch upload of draft awareness logs and volunteer tips recorded while the device was offline.
- **Request Format:**
```json
{
  "records": [
    {
      "record_type": "awareness_engagement",
      "local_uuid": "c3e1b714-3868-45fa-b6f1-638bc2ebbf07",
      "campaign_id": 1,
      "engagement_type": "house_to_house",
      "sub_city_id": 2,
      "woreda_id": 5,
      "block_number": "Block 14",
      "violation_type": "illegal_trade",
      "citizen_name": "አበበ ከበደ",
      "citizen_gender": "male",
      "citizen_age": 34,
      "headcount": 1,
      "session_datetime": "2026-09-16 09:30:00",
      "round_number": 1,
      "violation_photo_path": "data:image/jpeg;base64,...",
      "attendees": []
    }
  ]
}
```
- **Response Format:**
```json
{
  "synced_at": "2026-09-16T08:51:30Z",
  "results": [
    {
      "local_uuid": "c3e1b714-3868-45fa-b6f1-638bc2ebbf07",
      "status": "synced",
      "server_id": 142
    }
  ]
}
```

---

## Part 2: Target Next.js Citizen Portal API Specification (`/api/v1/portal/`)

### 1. `GET /api/v1/portal/meta`
Returns sub-cities, woredas, violation categories, and complaint types for populating dropdowns on the public portal.

### 2. `POST /api/v1/portal/complaints`
Accepts `multipart/form-data`:
- `full_name` (string, required unless `is_anonymous` is true)
- `phone` (string, required)
- `email` (string, optional)
- `complaint_type` (string, required enum)
- `incident_date` (date, required)
- `incident_location` (string, required)
- `subject` (string, required)
- `description` (string, required)
- `attachments[]` (file array, max 10MB each)
**Response:**
```json
{
  "success": true,
  "ticket_number": "CMP-20260916-4821",
  "message": "Complaint submitted successfully. An SMS confirmation has been dispatched."
}
```

### 3. `GET /api/v1/portal/complaints/{ticket}/status`
Public status lookup endpoint returning current resolution phase, updates log, and designated department without leaking internal officer notes.

### 4. `POST /api/v1/portal/tips`
Anonymous or volunteer tip submission with optional evidence photo. Returns secret `tracking_token`.

### 5. `GET /api/v1/portal/tips/{token}/status`
Anonymous tip status check by secret token.
