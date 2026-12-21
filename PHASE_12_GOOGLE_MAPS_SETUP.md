# COLLABZA — Phase 12: Google Maps & Places Setup

**Current Status:** **BLOCKED (OWNER ACTION REQUIRED)** — Owner API keys are not configured; graceful manual/GPS fallback is **PASS**.

---

## 1. Required Google Cloud APIs & Billing

1. Enable billing on your Google Cloud project.
2. Enable:
   - **Places API**
   - **Geocoding API**
   - **Maps JavaScript API** (if browser autocomplete is used)

## 2. API Key Creation & Restrictions

| `.env` Variable | Key Type | Required Restriction |
|---|---|---|
| `GOOGLE_MAPS_BROWSER_KEY` | Browser Key | **HTTP Referrers:** `https://YOUR_DOMAIN.com/*` |
| `GOOGLE_MAPS_API_KEY` | Server Key | **IP Addresses:** Your Hostinger outbound server IP |
| `GOOGLE_PLACES_API_KEY` | Server Key | **IP Addresses:** Your Hostinger outbound server IP |
| `GOOGLE_GEOCODING_API_KEY` | Server Key | **IP Addresses:** Your Hostinger outbound server IP |

## 3. Fallback & Post-Key Verification

- **GPS Permission / Manual Fallback:** Already verified (`LocationIntelligenceService::reverseGeocode` returns graceful fallback when keys are unset or coordinates are invalid).
- **Live Google API Test:** Once keys are added to `.env`, test location autocomplete in registration/profile and `/api/location/reverse-geocode?lat=23.03&lng=72.56`.
