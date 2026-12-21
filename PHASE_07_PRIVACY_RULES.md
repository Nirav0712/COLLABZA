# COLLABZA — Phase 07 Privacy & Contact Unlock Rules

## 1. Public Profile & Lead Privacy Unchanged
- `Public` / `Followers` / `Private` profile privacy settings from Phase 04 remain strictly enforced.
- Mobile numbers are **never** exposed in public creator/brand profiles, `/creators`, `/requirements`, Lead Inbox, requirement details, quotation cards, or notifications.

## 2. Conversation-Specific Mobile Unlock (`ConversationContactUnlockService`)
Mobile numbers of the brand and creator are revealed **only inside that specific conversation** when ALL of the following hold on server evaluation:
1. Authenticated user is either `conversation.brand_id` or `conversation.creator_id`.
2. Conversation `status === 'active'`.
3. Linked `requirement_id` and `quotation_id` exist and are valid (`quotation.status != 'withdrawn'`).
4. `conversation.creator_started === 1` **AND** at least one `messages` row exists with `conversation_id = :cid AND sender_id = conversation.creator_id`.
5. Mobile numbers are fetched on-demand from `profiles` for that conversation view only, never copied into message text or public APIs.

## 3. Closed / Revoked Policy & Admin Access
- If a conversation is `closed` or `reported` (or user is suspended), `ConversationContactUnlockService` returns `unlocked = false` so contact visibility is revoked.
- Admins do **not** receive unlocked mobile numbers in conversation moderation metadata views and cannot impersonate or send messages as a brand or creator.
