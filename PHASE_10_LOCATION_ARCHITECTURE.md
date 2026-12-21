# COLLABZA — Phase 10 Location Intelligence Architecture

- **Normalized Hierarchy**: `locations` supports `country` -> `state` -> `district` -> `city` -> `area` -> `locality` -> `sub_locality`, plus `postal_code`, `google_place_id` (unique when set), `latitude`, `longitude`, and `formatted_address`.
- **Three Entry Methods**:
  1. **Google Places Search**: Browser uses restricted `GOOGLE_MAPS_BROWSER_KEY` (only when configured) or backend proxy/fallback; normalizes address components and deduplicates via `google_place_id`.
  2. **GPS ("Use My Current Location")**: Explicit user button triggers `navigator.geolocation.getCurrentPosition()`, handles permission denied / unavailable / timeout, reverse-geocodes via server endpoint (`GOOGLE_GEOCODING_API_KEY` or manual review fallback), and lets user confirm before saving.
  3. **Manual Selection/Entry**: Always available as primary or fallback across registration, profiles, search, requirements, and admin location management.
- **API Key Protection**: Server-side `GOOGLE_GEOCODING_API_KEY` and `GOOGLE_PLACES_API_KEY` are never emitted into HTML or JS.
