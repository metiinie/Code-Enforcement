# @icams/field — React + Vite Paramilitary Field PWA

Scheduled for migration and active implementation in **Phase 9: Standalone React + Vite Field PWA** and **Phase 10: Robust Offline Sync Engine**.

## Capabilities & Architecture
- **Framework:** React 19, Vite, TypeScript
- **Offline Storage:** Dexie.js (IndexedDB wrapper) with background sync queue
- **PWA Runtime:** Workbox Service Worker caching shells and master-data
- **Styling:** Mobile-first Tailwind CSS using preset from `@icams/shared`
- **Features:**
  - House-to-house (*ቤት ለቤት*) awareness logs
  - Coffee ceremony (*ቡና ጠጡ*) community logs
  - Organization (*በአደረጃጀት*) engagements
  - Field volunteer tip recording with evidence photos and digital signatures
  - Two-way queue-based batch sync to `/api/v1/field/sync`
