# COLLABZA — Final Bug Fix Log (QA Session)

1. **Narrow Desktop Container & Dashboard Width (`tokens.css`, `app.css`)**:
   - *Cause:* `--container-max: 1200px` and shared `.dashboard-shell` horizontal padding/max-width left large unused margins on `1440px` and `1920px` displays.
   - *Fix:* Increased `--container-max` to `1380px`, added `--dashboard-max: 1680px`, fluid `--gutter-x: clamp(16px, 2.5vw, 40px)`, and scrollable sticky sidebar.
2. **Dashboard Navbar Misalignment on Wide Screens (`app.css`)**:
   - *Cause:* `.site-header .container` stayed at `1380px` while `.dashboard-shell` expanded to `1680px`.
   - *Fix:* Added `body:has(.dashboard-shell) .site-header .container { max-width: var(--dashboard-max); }` for flush alignment.
3. **Orphan KPI Card on 6-Card Admin Grid (`app.css`)**:
   - *Cause:* `minmax(210px, 1fr)` placed 5 cards on row 1 and 1 orphan card on row 2 at `1920px`.
   - *Fix:* Updated `.kpi-grid` to `repeat(auto-fit, minmax(280px, 1fr))` for balanced rows.
4. **Last-Superadmin Automated Test Interference (`tests/run_tests.php`)**:
   - *Cause:* After creating persistent `superadmin@collabza.local`, the test's temporary superadmin brought active superadmin count to 2, so `ensureNotLastActiveSuperadmin()` rightly allowed single-admin check.
   - *Fix:* Wrapped the last-superadmin check in a rolled-back transaction that temporarily suspends sibling superadmins during the assertion without touching `superadmin@collabza.local` in committed state.
