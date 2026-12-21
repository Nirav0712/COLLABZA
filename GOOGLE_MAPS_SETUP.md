# COLLABZA — Google Maps Platform Setup Guide

1. **Create Two Restricted Keys in Google Cloud Console**:
   - **Browser Key (`GOOGLE_MAPS_BROWSER_KEY`)**:
     - Application restriction: **HTTP referrers** (`https://yourdomain.com/*`, `https://www.yourdomain.com/*`).
     - API restriction: **Maps JavaScript API** + **Places API**.
   - **Server Key (`GOOGLE_GEOCODING_API_KEY`)**:
     - Application restriction: **IP addresses** (your Hostinger server outbound IP).
     - API restriction: **Geocoding API**.
2. **Add Keys to `.env`**: Set `GOOGLE_MAPS_BROWSER_KEY` and `GOOGLE_GEOCODING_API_KEY` in `.env` (never commit `.env` to Git).
3. **Graceful Fallback**: If keys are unset, expired, or quota-limited, COLLABZA automatically falls back to browser GPS coordinate capture + manual Country/State/City/Locality selection without blocking registration or profiles.
4. **HTTPS Requirement**: Browser `navigator.geolocation` requires `https://` in production (works on `http://127.0.0.1` locally).
