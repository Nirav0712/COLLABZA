# COLLABZA — Phase 08 Privacy Rules

1. **Private Follow Gating:** Users cannot bypass `followers`/`private` profile restrictions; pending/rejected/cancelled followers do not gain follower-level access.
2. **Anonymous Visitor Analytics:** `profile_views` stores only a daily-salted SHA-256 hash (`viewer_ip_hash`, `user_agent_hash`) and `viewed_date` — **never raw IP addresses** and **never exposes anonymous or private viewer identities** in dashboard analytics.
3. **Owner-Only Analytics:** Brand/Creator view trends and totals are accessible only to the authenticated profile owner (never exposed on public profile pages or public endpoints).
4. **Notification Privacy:** Notifications never embed private contact info or expose data to non-recipients; every read/delete endpoint enforces `notifications.user_id === Auth::id()`.
5. **Phase 07 Contact Lock Preserved:** `ConversationContactUnlockService` remains untouched and strictly enforced.
