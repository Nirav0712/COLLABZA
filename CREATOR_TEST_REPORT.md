# COLLABZA — Creator Test Report

- **Accounts Tested:** `demo_creator_1@collabza.local` through `demo_creator_8@collabza.local`
- **Flows Verified in Visible Chrome:**
  1. Registered 8 Creators across categories (Photography, Videography, Influencer, Design, Production, Agency) and cities (Ahmedabad, Surat, Mumbai) via `/register/creator`.
  2. Uploaded portfolio PNGs (`/creator/portfolio`) and added Instagram links (`/creator/links`) for Creators 1–4.
  3. Submitted manual membership payment receipts (`/creator/membership/pay/{id}`) and synthetic Aadhaar front/back KYC uploads (`/creator/kyc`) (`04_creator_kyc_and_portfolio.png`).
  4. Configured `followers` privacy on Creator 6 and `private` privacy on Creator 7 via `/creator/privacy`.
  5. Creator 1 (`demo_creator_1@collabza.local`) viewed Stage 1 lead in `/creator/leads`, submitted quotation (`₹32,000`), started conversation (`/creator/quotations/{id}/start-chat`), and sent first message -> **mobile unlocked inside thread #35** (`08_creator_conversation_unlocked.png`).
- **Status:** **PASS**
