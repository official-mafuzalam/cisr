# Campus Issue & Service Request System — Implementation Plan

> Superseded for the current application: the product has pivoted to Campus Lost & Found. See [the active Lost & Found implementation plan](./Campus%20Lost%20%26%20Found%20Implementation%20Plan.md). This file remains as a historical record of the earlier scope.

This plan turns the [system design](./Campus%20Issue%20%26%20Service%20Request%20System%20%E2%80%93%20System%20Design.md) into an incremental build sequence for this repository. It records the current starter-kit baseline, implementation decisions, dependencies, and completion checks so each phase can be implemented and verified before the next.

## 1. Starting point and implementation decisions

### Original repository baseline

- At the start of this plan, Laravel was installed and the Vue frontend starter kit had been selected, but no CISRS application code existed.
- The starter kit's example authentication was not considered complete CISRS authentication; registration rules, roles, permissions, and account lifecycle had to be implemented and verified.
- The intended stack is Laravel 12, PHP 8.2+, Vue 3, TypeScript, Inertia 2, Vite, Tailwind, and Pest. Tests use an in-memory SQLite database where available.
- The live implementation state is tracked in the status table below; the initial baseline above is historical.

### Decisions for this implementation

1. **Keep the selected Inertia architecture.** Implement authenticated pages as Laravel routes/controllers returning Inertia pages, with Vue 3 Composition API and TypeScript. Do not introduce a parallel JSON API, Sanctum SPA flow, Vue Router, Pinia, or Axios unless a separately confirmed client/API requirement makes one necessary. The system design explicitly allows Inertia.
2. **Use server-side authorization as the security boundary.** Policies, route middleware, scoped Eloquent queries, and validated requests decide access. UI visibility is only a usability aid.
3. **Target MySQL 8 for deployment and SQLite for automated tests.** Write portable migrations/queries where practical and run at least one MySQL migration/feature smoke test before release.
4. **Build CISRS authentication on the starter kit.** Reuse its session-based patterns where suitable, but implement and test the CISRS requirements: requester-only self-registration, university email/ID validation, role and department assignment through protected admin flows, and deactivated-account handling.
5. **Keep the scope priority from the design.** Deliver all Must requirements before Should, then Could. Anonymous submissions and CSV export are optional v1 follow-ups.
6. **Keep business rules centralized.** Workflow transitions, assignment, SLA deadlines, reopen/close, and audit writes belong in domain services and are covered by feature tests.

## Implementation status — 2026-12-10

| Phase | Status | Notes |
| --- | --- | --- |
| 0. Foundations | In progress | Laravel/Vue/Inertia baseline confirmed and interactive admin bootstrap implemented; university email domains and deployment timezone still need configuration. |
| 1. Domain foundation | Implemented; MySQL verification pending | CISRS schema, enums, models, factories, and idempotent seed data are in place; Pest passes against SQLite. |
| 2. Authentication and administration | Implemented | Requester and admin-provisioned accounts now enforce email verification; bootstrap reports pending migrations clearly, and user/master-data administration is complete. |
| 3. Submit and track | Implemented | Request intake, private uploads, scoped list/detail, pending edits, pending/assigned cancellation, public comments, and staff-only notes with filtered activity history are implemented. |
| 4. Workflow | Pending |  |
| 5. Notifications and SLA | Pending |  |
| 6. Dashboards and reports | Pending |  |
| 7. Hardening and release | Pending |  |

## 2. Delivery sequence

The sequence below follows the design's seven-phase, eight-week estimate for one or two developers. Estimates are planning guidance; each phase is complete only when its exit checks pass. Feature tests should be added with the feature, not deferred to the final phase.

### Phase 0 — Confirm foundations and resolve design questions

**Tasks**

- Confirm supported university email domain(s), deployment database, timezone, and who provisions the first admin.
- Confirm policy for staff self-registration (default: disabled; requester self-registration only).
- Reconcile request priority behavior: category supplies the initial default; only supervisors/admins can change it after creation.
- Confirm that re-open is allowed only from `resolved`, with a reason, within seven days; define whether rating is allowed at `resolved`, `closed`, or both.
- Record environment configuration needed for SMTP, private uploads, queue, scheduler, and backups; never commit secrets.
- Agree on non-functional targets from the design and a release/UAT owner.

**Exit checks**

- Open behavior questions have explicit answers before the affected workflow is coded.
- Existing Inertia/session architecture and SQLite test setup are retained.

### Phase 1 — Domain foundation and master data (Week 1)

**Tasks**

- Extend `users` with role, requester type, university ID, phone, department, and active state; retain existing password, verification, and profile fields.
- Add migrations, models, relations, factories, and enums for departments, categories, locations, requests, comments, attachments, activities, and feedback.
- Add foreign keys, uniqueness rules, soft deletion where specified, and indexes for request visibility, status, assignee, and SLA lookups.
- Implement repeatable seeders for departments/categories/locations and a safe initial-admin bootstrap approach.
- Define typed model casts and factories for every role and request status.

**Exit checks**

- Fresh SQLite and MySQL databases migrate successfully.
- Seeders can be run repeatedly without duplicating master data or creating unsafe default credentials.
- Model relationship and constraint tests cover key ownership and uniqueness rules.

### Phase 2 — Authentication, authorization, and administration (Week 2)

**Tasks**

- Complete the CISRS account flows using the starter kit's existing session-auth patterns: registration, login/logout, password reset, email verification, and profile/password update.
- Validate university email and ID at registration and force `requester` role server-side.
- Block deactivated accounts and ensure existing starter-kit account behavior still works after the changes.
- Add admin user provisioning, role/department assignment, and CRUD for departments, categories, and locations.
- Implement policies for user and master-data administration, plus route-level access restrictions.
- Build Inertia admin pages with validation feedback and active/inactive states.
- Ensure role and department cannot be escalated through profile or registration payloads.

**Exit checks**

- Feature tests prove requester registration cannot choose a privileged role.
- Admin-only management is denied to every other role; deactivated users cannot continue normal authenticated use.
- Master-data CRUD and validation are usable through the app.

### Phase 3 — Submit, upload, list, and view requests (Weeks 3–4)

**Tasks**

- Implement request creation using a Form Request and service: validate category/type compatibility, set department from category, default priority, due date, and unique `CIS-YYYY-NNNNNN` ticket number.
- Store up to five permitted attachments on a private disk with randomized filenames; expose downloads only through authorization checks.
- Build requester request list, filters/search/pagination, create form, and detail page using Inertia.
- Implement `visibleTo`/query scoping for requester, handler, supervisor, and admin; apply it to list and detail access.
- Add comment threads and activity timeline reads with internal-note privacy enforced server-side.
- Support requester edits/cancellation only while the request is eligible.

**Exit checks**

- An end-to-end feature test creates a request and verifies ticket, routing, priority, due date, and activity.
- Users cannot enumerate or download another role's inaccessible requests or private files.
- Upload count, MIME type, and size limits return useful validation errors.
- List filters, pagination, and role scopes return only authorized records.

### Phase 4 — Assignment, workflow, and feedback (Week 5)

**Tasks**

- Implement `RequestWorkflowService` operations for assignment/reassignment, transitions, priority change, cancel, resolve, close, reopen, and feedback.
- Validate every transition against the allowed transition map; require rejection, resolution, and reopen notes as designed.
- Use database transactions for related state changes and append-only activity records for assignment, status, priority, comments, feedback, and system actions.
- Enforce same-department assignment and allowed actor rules in policies/services, not only in the UI.
- Build supervisor queue/assignment controls, handler work actions, requester close/reopen/rating actions, and timeline updates.

**Exit checks**

- Tests cover each allowed transition and representative invalid transitions, unauthorized actors, cross-department assignment, and required notes.
- Every successful workflow operation creates the expected activity record and timestamps atomically.
- MVP journey works: requester submits → supervisor assigns → handler resolves → requester confirms closure.

### Phase 5 — Notifications and SLA automation (Week 6)

**Tasks**

- Add database notifications and queued email notifications for the events defined in the design; do not notify requesters about internal notes.
- Add unread count/list/read actions and the Inertia notification bell/list.
- Implement overdue escalation and 72-hour auto-close scheduled commands; make repeat runs idempotent.
- Apply urgent-priority SLA calculation, escalation thresholds, reset-on-reopen behavior, and due/overdue indicators.
- Configure and document local queue/scheduler operation and production process supervision.

**Exit checks**

- Time-travel tests verify due-date calculation, overdue handling, escalation at level 1 and level 2, and auto-close timing.
- Re-running a scheduled command does not duplicate escalation activities or notifications.
- Queue notifications are asserted in tests and internal notes stay staff-only.
- Scheduler and queue work with the configured database drivers.

### Phase 6 — Dashboards, reporting, and complete admin visibility (Week 7)

**Tasks**

- Implement role-scoped dashboard queries for the cards/charts in the design.
- Implement supervisor/admin reports with date filters, department scoping, SLA compliance, and handler metrics.
- Add paginated admin request/audit browsing.
- Add CSV export only after its authorization, filters, and data scoping are tested (Could priority).
- Build responsive Inertia/Vue views and empty/loading/error states; avoid exposing private requester identity for anonymous requests if that feature is enabled.

**Exit checks**

- Report tests compare aggregates with known fixture data and verify department scoping.
- Dashboard payloads contain only the current role's permitted data.
- CSV output, if included, exactly matches authorized filters and does not leak restricted fields.

### Phase 7 — Hardening, UAT, and release readiness (Week 8)

**Tasks**

- Complete the UAT scenarios in the system design, including cross-role authorization and invalid upload cases.
- Review every route for authentication, policy enforcement, validation, and safe error responses.
- Check query/index behavior against the 10,000-request performance target; paginate lists and avoid N+1 relationships.
- Verify responsive behavior from 360 px, accessibility basics, and supported browsers.
- Run Pint, frontend lint/format checks, production asset build, and the complete Pest suite.
- Verify production settings, HTTPS/session cookies, private storage, backups, SMTP, queue restart, scheduler, and `APP_DEBUG=false`.
- Write the user/admin setup guide, deployment/runbook, API or route reference appropriate to Inertia, and final UAT results.

**Exit checks**

- All Must requirements and agreed Should requirements pass automated tests and UAT.
- Production build and database migration succeed; background work and backups have an operational owner.
- No unresolved high-severity authorization, privacy, or data-loss issues remain.

## 3. Cross-cutting implementation checklist

Apply these throughout every phase:

- **Authorization:** Use Laravel Policies for every user-controlled action; scope data before lookup; treat client role checks as presentation only.
- **Validation:** Use Form Requests, allow-listed fields, enum validation, and explicit error responses. Never mass-assign all request input.
- **Audit:** Record actor, timestamp, action, and relevant old/new values in the same transaction as the change. Do not expose internal notes or anonymous requester identity where prohibited.
- **Files:** Validate server-side, store outside the public web root, randomize storage names, authorize downloads/deletes, and clean up failed/unlinked uploads.
- **Reliability:** Keep scheduled commands idempotent; use database transactions and queue retries where appropriate; log operational failures.
- **Frontend:** Follow the current TypeScript/Inertia patterns and reuse the existing layouts and UI components where they fit.
- **Tests:** Prefer focused Pest feature tests for permissions, workflow, validation, queries, and scheduled commands. Use frozen time for SLA tests and fake storage/notifications/mail.
- **Quality gate:** For each change, run the focused Pest tests and relevant frontend checks; at release run the complete suite and production build.
- **Local setup:** Set `UNIVERSITY_EMAIL_DOMAINS` to the institution's comma-separated email domains before enabling requester registration; registration fails closed when it is empty.

## 4. Efficient implementation rules

- Implement one phase or cohesive feature at a time; avoid speculative work outside the approved scope.
- Inspect relevant files before editing, reuse existing starter-kit patterns, and keep changes focused.
- Add only tests that cover new or changed behavior; run the narrowest relevant test/check first.
- After each completed batch and phase, run its validation, then commit and push to the configured Git remote. Never include unrelated user changes.
- Keep plans, code comments, and progress notes concise; do not duplicate requirements already defined in this document or the system design.
- Use agents only for substantial, independent work that benefits from parallel context. Handle small tasks and continuous cross-file changes directly; delegate a bounded task and avoid duplicate investigation.

## 5. Core test matrix

| Area | Essential cases |
| --- | --- |
| Registration and accounts | University domain accepted/rejected; role forced to requester; unique ID; inactive account blocked; password and profile flows retained |
| Visibility and policy | Requester sees own only; handler sees assigned and own; supervisor sees own department; admin sees all; forbidden detail/download denied |
| Submission | Ticket format/uniqueness; category/type validation; category department/default priority; SLA deadline; attachments limits and private storage |
| Workflow | Every allowed transition; invalid transition; actor/department restrictions; rejection/resolution/reopen notes; cancel, close, reopen windows |
| Audit and comments | Activity on every relevant change; append-only behavior; internal note visibility; no requester notification for internal note |
| SLA and queue | Urgent deadline; overdue statuses; escalation timing/idempotency; resolved requests excluded; reopen resets escalation; auto-close after 72 hours |
| Notifications | Recipient and channel by event; unread/read behavior; queued delivery; no leakage across roles |
| Dashboards/reports | Role/date/department scoping; aggregate correctness; SLA and handler metrics; CSV authorization if implemented |
| UI and release | UAT scenarios 1–10 from design; responsive smoke test; production build; fresh MySQL migration |

## 6. MVP boundary and deferrals

The usable MVP is achieved after Phase 5: secure accounts/master data, request submission/tracking, assignment and workflow through closure, audit history, in-app/email notifications, and SLA escalation/auto-close. Dashboards/reports and release hardening complete v1.

Defer these if the schedule is constrained, in this order:

1. Could requirements: anonymous submission and CSV export.
2. Should requirements after checking operational importance: ratings, advanced reports, email notifications, auto-close, and SLA escalation.
3. Do not defer core authorization, private file handling, audit history, workflow validation, or Must requirements.

## 7. Risks and open decisions

| Risk / question | Resolution needed |
| --- | --- |
| Design proposes a Sanctum JSON API while the repository is Inertia-based | Use Inertia for v1 unless a separate API consumer is confirmed; avoid building both interfaces. |
| University email domains and identity verification are institution-specific | Configure allowed domains and define how university IDs are validated before registration is released. |
| Design lists supervisor/admin visibility for anonymous request identity but hides it from handlers | Enforce per-role requester serialization and confirm this privacy policy before enabling anonymous submissions. |
| SLA uses the category's hours and urgent halves them, while the form/design also discusses priority selection | Implement category default as the initial priority; define how urgent can be selected and who may select it before coding SLA calculations. |
| MySQL production versus SQLite test database may reveal portability issues | Add a MySQL migration/smoke-test gate and avoid relying on database-specific behavior without a tested fallback. |
| Initial administrator provisioning can create a security risk | Choose a one-time bootstrap method with no committed/default production password and document credential rotation. |
