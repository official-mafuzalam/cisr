# Campus Lost & Found — Implementation Plan

This is the active plan for the product scope confirmed on 2026-12-10. The earlier Issue & Service Request design and plan are retained as historical references; they are no longer the target product.

## Reuse and scope

- Keep the existing Laravel session authentication, email verification, user administration, and administrator bootstrap.
- Replace issue/service-request workflows with lost/found item reports and in-person claim handover.
- Keep existing request data and migrations untouched until the Lost & Found replacement is working and a safe retirement/migration decision is made.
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
| 0. Product pivot and design         | Complete    | Lost & Found scope and claim/return rules recorded in the active design.                                                                                |
| 1. Reports                          | Implemented | Authenticated users can create, browse, search, filter, view, and edit reports; owners can close lost reports; private photos require signed-in access. |
| 2. Claims and return                | Implemented | Claim details are private to the claimant and finder; only the finder can mark a found report returned after handover; claim and return tests pass.     |
| 3. Notifications and administration | Implemented | Queued email updates cover claims and outcomes; admins can reversibly hide/restore reports; private claim details remain restricted.                    |
| 4. Retire old workflows and release | Pending     | Old request UI is removed from the active product without destructive data loss; full tests, build, accessibility, and deployment checks pass.          |

## UI/UX refresh

| Batch                          | Status      | Exit criteria                                                                                                                                                                                |
| ------------------------------ | ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| University-wide visual refresh | Complete    | Shared campus theme and consistent page widths, responsive layouts, and accessible contrast are applied across public, authenticated, admin, settings, and retained legacy pages; frontend checks pass. |

## Implementation sequence

### Phase 1 — Lost and found reports

- Add report types, statuses, validation, policies, persistence, activity history, and optional item photos.
- Build list/search/filter, create, detail, edit, and owner-close experiences in Inertia/Vue.
- Reuse campus locations where suitable; add Lost & Found item categories without coupling them to the retired issue/service categories.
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

- Remove obsolete request workflows from navigation and active routes after replacement flows pass.
- Preserve existing data/migration history unless an explicit retention/migration plan permits cleanup.
- Run the complete Pest suite, Pint, frontend lint/format/build, and MySQL migration smoke checks.
- Document SMTP, the database queue worker, private storage, backups, and production configuration.

## Progress and delivery

- Update this table and the session todos at each batch/phase boundary.
- Run focused tests for each change and broader checks at phase completion.
- The user commits and pushes; notify them when a validated batch is ready.
- Phase 2 implemented: private claims, finder-confirmed handover, and focused feature coverage are complete.
- Phase 3 implemented: queued email updates, reversible report moderation, access restrictions, and audit history are complete.
