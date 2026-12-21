# COLLABZA — Phase 10 Security Plan

1. **Server-Side Territory Enforcement**: `TerritoryScopeService` filters all Partner Admin & Staff queries by `partner_territories` and rejects direct IDOR access (`403`) to out-of-territory users, memberships, payments, or locations.
2. **Privilege Escalation Prevention**: Partner Admins cannot create Superadmins, cannot modify global settings, cannot alter their own role/territory, and cannot grant staff permissions they do not themselves hold.
3. **API Key & Secret Isolation**: `GOOGLE_GEOCODING_API_KEY` stays strictly server-side; browser autocomplete only receives an explicitly configured `GOOGLE_MAPS_BROWSER_KEY`.
4. **Preserved Phase 01–09 Controls**: Private KYC streaming, conversation-specific mobile unlock, CSRF, rate limiting, CSV formula escaping, and redacted immutable `admin_logs`.
