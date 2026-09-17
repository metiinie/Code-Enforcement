# Citizen Portal (`@icams/citizen`)

Public-facing municipal portal for the Integrated Code Enforcement & Municipal Awareness Management System (**ICAMS / Denb**).

## Overview
The Citizen Portal provides residents with transparent, accessible digital municipal services in both **Amharic (አማርኛ)** and **English**:
- **Submit Code Violations & Complaints:** Form with geolocation picker, photo/evidence uploader, and category selection.
- **Submit Confidential / Anonymous Tips:** Tip submission pipeline issuing secure tracking tokens.
- **Real-Time Case Tracking:** Live status polling (`ቀጥታ ክትትል`) with dynamic badge indicators and conditional HTTP caching (`?since=`).
- **Announcements & FAQs:** Municipal regulations, public notices, and frequently asked questions.
- **Citizen Account & Profile:** Sanctum session-based authentication for tracking personal complaints and history.

## Technology Stack
- **Framework:** Next.js 16 (App Router) + React 19
- **Design & Styling:** Tailwind CSS with `@icams/shared` municipal design tokens and Ethiopic typography
- **API Client:** `@icams/shared` typed API client consuming Laravel `/api/v1/portal/*`
- **Testing:** Node.js test runner (`npm test`)

## Directory Structure
```text
citizen/
├── public/                 # Static public assets
├── src/
│   ├── app/                # Next.js App Router routes
│   │   ├── announcements/  # Municipal notices & details
│   │   ├── complaints/     # Complaint submission
│   │   ├── contact/        # Emergency hotlines & contact directory
│   │   ├── faqs/           # Frequently asked questions
│   │   ├── login/          # Citizen login & authentication
│   │   ├── profile/        # Citizen activity dashboard
│   │   ├── tips/           # Confidential tip submission
│   │   ├── track/          # Real-time ticket & token tracker
│   │   ├── layout.tsx      # Root municipal layout
│   │   └── page.tsx        # Portal homepage with quick actions
│   ├── components/         # Portal components (Timeline, Navbar, Footer, Banners)
│   └── context/            # Authentication context
├── tests/                  # Automated test suite (tracking, polling, tokens)
├── next.config.ts
├── package.json
└── tsconfig.json
```

## Running & Testing

From the `frontend/` workspace directory:
```bash
# Start development server
npm run dev:citizen

# Run automated tests
npm run test:citizen

# Production build
npm run build:citizen
```
