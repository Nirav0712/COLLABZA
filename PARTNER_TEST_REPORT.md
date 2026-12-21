# COLLABZA — Partner & Territory Test Report

- **Accounts Tested:** `demo_pa_amd@collabza.local` (`DEMO_2026_Ahmedabad_Partner`), `demo_pa_srt@collabza.local` (`DEMO_2026_Surat_Partner`), `demo_staff_amd@collabza.local` (`DEMO_2026_Staff_Ahmedabad`)
- **Flows Verified:**
  1. Ahmedabad Partner Admin logged in -> `/admin/partners` displayed `DEMO_2026_Ahmedabad_Partner` only.
  2. Created subordinate Partner Staff (`DEMO_2026_Staff_Ahmedabad`) on `/admin/partner-staff` (`10_partner_admin_staff_and_dashboard.png`).
  3. Cross-city IDOR (`403 Territory Restricted`), partner suspension blocking, staff privilege escalation prevention, and territory transfer auditing verified in `tests/run_tests.php --mysql` (`273 passed, 0 failed`) and Phase 10 Chrome CDP (`CHROME_CDP_PHASE10_OK`).
- **Status:** **PASS**
