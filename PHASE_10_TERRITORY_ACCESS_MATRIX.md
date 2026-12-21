# COLLABZA — Phase 10 Territory Access Matrix

| Role / Actor | Territory Scope | Users / Brands / Creators | Memberships & Payments | Territories & Partners | Staff Management | Global Settings |
|---|---|---|---|---|---|---|
| **Superadmin** | `GLOBAL` | All cities & partners | All + global package pricing | Full CRUD, transfer, suspend | All admins & partner staff | Full access |
| **Partner Admin** | `COUNTRY..LOCALITY` (Assigned) | Assigned territories only | Local view, authorized sales/renewals | Read-only own territories | Create staff <= own perms & territory | Denied (`403`) |
| **Partner Staff** (City Mgr / Sales / Support / Verification) | Inherited from Partner | Assigned territories only | Per assigned role permissions | Denied (`403`) | Denied (`403`) | Denied (`403`) |
| **Unassigned Partner Admin / Cross-City Request** | None / Outside Scope | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) | Denied (`403`) |
