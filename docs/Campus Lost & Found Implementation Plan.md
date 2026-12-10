# Campus Lost & Found — Implementation Plan

> **Historical/dormant reference.** This plan records the accidental Lost & Found pivot, not the active product plan. CISRS is active: use the [CISRS system design](./Campus%20Issue%20%26%20Service%20Request%20System%20%E2%80%93%20System%20Design.md) and [CISRS implementation plan](./CISRS%20Implementation%20Plan.md). Lost & Found code and data remain preserved.

## Reuse and scope

- Keep the existing Laravel session authentication, email verification, user administration, and administrator bootstrap.
- Preserve the lost/found item report and in-person claim handover feature as a separate implementation.
- Keep existing CISRS request data and migrations untouched; do not treat Lost & Found as a replacement or removal process.
- Use Laravel + Vue + Inertia, server-side policies, private file storage, and focused Pest tests.

## Confirmed product rules

- Support both lost and found reports.
- Signed-in users can browse, create reports, and submit claims.
- Found-item reporter contact details are visible to signed-in users.
- A claimant privately describes why they believe a found item is theirs; proof happens face-to-face.
- The finder marks a found report returned after handover. An owner can close their own lost report.
- No automatic matching, anonymous reports, or online identity-document upload in the first version.

## Status

| Phase                               | Status      | Exit criteria                                                                                                                                           |
| ----------------------------------- | ----------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 0. Lost & Found pivot and design    | Historical complete | Lost & Found scope and claim/return rules were recorded during the earlier pivot.                                                                     |
| 1. Reports                          | Implemented | Authenticated users can create, browse, search, filter, view, and edit reports; owners can close lost reports; private photos require signed-in access. |
| 2. Claims and return                | Implemented | Claim details are private to the claimant and finder; only the finder can mark a found report returned after handover; claim and return tests pass.     |
| 3. Notifications and administration | Implemented | Queued email updates cover claims and outcomes; admins can reversibly hide/restore reports; private claim details remain restricted.                    |
| 4. Historical follow-up             | Dormant     | This phase remains a historical reference; it must not imply that CISRS request data or code should be removed.                                      |

## UI/UX refresh

| Batch                          | Status      | Exit criteria                                                                                                                                                                                |
| ------------------------------ | ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| University-wide visual refresh | Complete    | Shared campus theme and consistent page widths, responsive layouts, and accessible contrast are applied across public, authenticated, admin, settings, and retained pages; frontend checks pass. |

## Implementation sequence

### Phase 1 — Lost and found reports

- Add report types, statuses, validation, policies, persistence, activity history, and optional item photos.
- Build list/search/filter, create, detail, edit, and owner-close experiences in Inertia/Vue.
- Reuse campus locations where suitable; add Lost & Found item categories without coupling them to the separate CISRS issue/service categories.
- Ensure all report and image access requires an authenticated, active account.

### Phase 2 — Claims and handover

- Add one claim per user per found report, with a unique database constraint and pending/returned/not-selected states.
- Keep claim explanations and claimant contact visible only to the claimant and finder; hide claim-submission history from other users.
- Prevent claiming one's own report and prevent claims on lost, returned, or closed reports.
- Let only the finder select a pending claim and mark the report returned after face-to-face proof and handover.
- Record claim submission and return activity in the same transactions as their state changes; test privacy, authorization, multiple claims, and post-return restrictions.

### Phase 3 — Notifications and administration

- Queue an email to the finder when a claim arrives without including its private explanation.
- Notify all claimants of the finder-confirmed handover outcome; notify the report owner when an administrator closes a lost report.
- Add admin-only, reversible hide/restore moderation with a required reason and audit trail; never delete reports as a moderation shortcut.
- Exclude hidden reports from public listings, restrict direct access to involved users/admins, and pause new claims and handovers until restoration.
- Keep claims private from administrators and do not include claim explanations in notification emails.

### Phase 4 — Retirement and release

- Keep Lost & Found and CISRS routes/features separate unless a future explicit product decision changes them.
- Preserve existing CISRS and Lost & Found data/migration history; do not delete or claim removal.
- Run the complete Pest suite, Pint, frontend lint/format/build, and MySQL migration smoke checks.
- Document SMTP, the database queue worker, private storage, backups, and production configuration.

## Progress and delivery

- Update this table and the session todos at each batch/phase boundary.
- Run focused tests for each change and broader checks at phase completion.
- The user commits and pushes; notify them when a validated batch is ready.
- Phase 2 implemented: private claims, finder-confirmed handover, and focused feature coverage are complete.
- Phase 3 implemented: queued email updates, reversible report moderation, access restrictions, and audit history are complete.
