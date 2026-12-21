# COLLABZA — End-to-End Cross-Role Workflow Report

| Scenario | Accounts Involved | Result | Screenshot / Evidence |
|---|---|---|---|
| **1. Brand -> Moderation -> Lead -> Quote -> First-Message Unlock** | Brand 1 -> Admin Moderation -> Creator 1 | **PASS** | `08_creator_conversation_unlocked.png` (`Conversation Contact Unlocked` inside thread #35) |
| **2. Creator Membership & Manual Payment Approval** | Creator 1–4 -> Full Admin | **PASS** | `memberships: 4`, `payments: 4` |
| **3. Mandatory Front/Back KYC & Verified Badge** | Creator 1–4 -> Full Admin | **PASS** | `12_final_populated_creators.png` (`Verified` badge on Creators 1 & 2 only) |
| **4. Multi-City Partner & Staff Isolation** | Superadmin -> Ahmedabad Partner -> Staff | **PASS** | `10_partner_admin_staff_and_dashboard.png` + `273/273` tests |
| **5. Role Privacy & RBAC Boundaries** | Moderation Admin, Support Admin, Private Creators | **PASS** | `05_admin_mod_403_payments.png` (`403 Insufficient Permissions`) |
