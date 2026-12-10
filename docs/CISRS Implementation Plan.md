# Campus Issue & Service Request System — Implementation Plan

> **Active plan.** This plan is reconciled to the Laravel 12 + Vue/Inertia implementation in the repository. Lost & Found is preserved separately and is not a replacement for CISRS scope. Statuses below distinguish implemented code from genuinely pending workflow, automation, reporting, and release work.

## 1. Current implementation baseline

- Laravel 12, PHP 8.2+, Vue 3, TypeScript, Inertia 2, Vite, Tailwind CSS, and Pest 3 are the active stack.
- Routing is session-authenticated Inertia web routing, not a separate Sanctum SPA/API architecture.
- The application has Laravel authentication, verified accounts, role/department fields, active-account middleware, and protected admin flows.
- CISRS migrations, models, enums, seeders, policies, request submission, private uploads, scoping, comments, and cancellation are implemented.
- Lost & Found routes, controllers, models, migrations, notifications, and tests coexist with CISRS code and data.

## 2. Implementation status

| Phase | Status | Reconciled result |
| --- | --- | --- |
| 0. Foundations | Implemented baseline / configuration pending | Laravel, Vue, Inertia, SQLite test setup, and the starter-kit baseline are present. Institution email domains, deployment database, SMTP, queue, scheduler, storage, timezone, and operations configuration still require environment decisions. |
| 1. Domain foundation and master data | Implemented | Departments, categories, locations, request entities, enums, relations, scoped query support, and idempotent seed data are present. |
| 2. Authentication and administration | Implemented | Registration, login, verification, password/profile flows, active-account enforcement, admin-provisioned users, and master-data CRUD are present. |
| 3. Submit, track, upload, and comment | Implemented | Ticketed intake, category routing, urgent SLA-hour calculation, private attachments, role-scoped lists/detail, pending editing, pending/assigned cancellation, public comments, and internal notes are implemented. |
| 4. Assignment, workflow, and feedback | Implemented | Department-scoped assignment, handler transitions, supervisor/admin rejection, requester close/reopen, one-time feedback, activity history, and workflow authorization are implemented. |
| 5. Notifications and SLA automation | Implemented; deployment setup pending | CISRS database/email notifications, unread inbox actions, hourly overdue escalation, and 72-hour resolved auto-close are implemented and repeat-safe. SMTP, queue workers, and scheduler supervision remain environment-dependent. |
| 6. Dashboards and reporting | Implemented | Role-scoped CISRS dashboard aggregates, supervisor/admin reports, date/department filters, SLA and handler metrics, paginated audit browsing, and capped CSV export are implemented. |
| 7. Hardening and release | Pending | Complete UAT, production configuration review, MySQL verification, operational runbook, full quality gate, and release approval are not documented as complete. |

Do not describe the project as production-ready.

## 3. Phase 0 — Foundations

### Completed

- Laravel 12 and the Vue/Inertia starter kit are installed and active.
- Session authentication and verified routes are configured.
- SQLite is used by the automated test configuration where available.
- Private upload storage and private route authorization are established.

### Remaining

- Confirm supported university email domains and ID validation policy.
- Confirm deployment database, timezone, SMTP, queue, scheduler, private storage, HTTPS, backup, and monitoring setup.
- Configure a safe initial-admin bootstrap process and rotate credentials.
- Decide release UAT ownership and supported browser/responsive targets.

**Exit check:** environment decisions are recorded and deployment configuration is verified without committing secrets.

## 4. Phase 1 — Domain foundation

### Completed

- User role, requester identity, department, and active-state fields.
- Department, category, location, request, comment, attachment, activity, and feedback migrations/models.
- Request types, statuses, roles, priorities, category types, and activity enums.
- Role visibility scope and active master-data records.
- Idempotent CISRS master-data seeding.

### Remaining

- Any relationship or index changes identified while implementing assignment/reporting.
- MySQL migration verification for the complete schema.

**Exit check:** migrations pass on the test database and migration portability has been checked against MySQL.

## 5. Phase 2 — Authentication and administration

### Completed

- Requester self-registration and privileged role protection.
- Login/logout, password reset, email verification, profile/password flows.
- Deactivated-account middleware.
- Admin-only user provision/update/activation flows.
- Department, category, and location CRUD and active-state controls.
- Policies and route-level restrictions.
- Inertia administration pages.

### Remaining

- Validate external institution email policy and credential setup in deployment.
- Complete account lifecycle/UAT where email delivery differs from local test behavior.

**Exit check:** authentication and administration authorization tests pass.

## 6. Phase 3 — Submit, track, upload, and interact

### Completed

- Form Request validation for request type/category/location/text/attachments.
- Category-to-department routing.
- Default priority and urgent-adjusted due date.
- Unique ticket number generation.
- Private attachment storage and policy-checked downloads.
- Paginated, searchable request lists.
- Role-scoped detail access.
- Requester pending edits.
- Requester pending/assigned cancellation.
- Public comments and staff-only internal notes.
- Submission and cancellation activity records.
- Internal comment/activity filtering for unauthorized roles.

### Remaining

- Any additional view, edit, and audit scenarios found during workflow implementation.
- Anonymous submission is not implemented and is a separate product decision.

**Exit check:** existing request intake and interaction feature tests cover visibility, private files, validation, cancellation, and notes.

## 7. Phase 4 — Assignment, workflow, and feedback

**Status: Implemented.**

Implemented:

- `RequestWorkflowService` uses database transactions and row locks for correlated state and activity writes.
- Supervisors/admins assign or reassign active handlers within the request department.
- Assigned handlers can move work through allowed in-progress, on-hold, and resolved transitions; supervisors/admins can reject requests within their scope.
- Requesters can close resolved requests, reopen resolved requests with an actionable note, and submit one 1–5 feedback rating after closure.
- Rejection, resolution, and reopening require an actionable note; status, assignment, resolution, closure, and feedback are recorded in activity history.
- Server-side policies and services enforce actor and department scope.
- Focused tests cover assignment, transitions, timestamps, feedback, authorization, and transaction rollback.

**Exit check:** transition, actor, department, timestamp, activity, and feedback tests pass.

## 8. Phase 5 — Notifications and SLA automation

**Status: Implemented; production delivery configuration remains pending.**

Implemented:

- Database and queued email notifications are emitted after committed public CISRS activity; internal notes and their contents are excluded.
- The notifications inbox provides user-scoped read, read-all, and open actions; opening a request rechecks request authorization.
- Overdue active requests escalate at configured 24/72/168-hour thresholds after their due time; threshold and activity writes are repeat-safe.
- Resolved requests auto-close after 72 hours with a system activity record.
- Both commands are scheduled hourly and use overlap protection.
- Due and overdue indicators are included in request/report views.

**Exit check:** time-controlled tests cover due dates, escalation thresholds, notification privacy, and auto-close idempotency. SMTP delivery, queue workers, and scheduler execution still require deployment verification.

## 9. Phase 6 — Dashboards and reporting

**Status: Implemented.**

Implemented:

- Requester, handler, supervisor, and admin dashboards use role-scoped CISRS aggregates.
- Supervisor/admin reports support validated date and department filters, status totals, overdue counts, SLA compliance, and handler workload metrics.
- Requests and audit activities are paginated; audit details are filtered by request scope and internal-note policy.
- CSV export reuses report authorization and filters, limits output to 5,000 rows, and protects spreadsheet formula values.
- Focused tests cover role scoping, aggregation, filters, audit privacy, and export.

**Exit check:** role-scoped dashboard/report tests pass and no restricted records leak.

## 10. Phase 7 — Hardening and release

**Status: Pending.**

Implementation tasks:

- Complete cross-role authorization and invalid-input UAT.
- Review routes, policies, validation, storage, and error responses.
- Check list/report query behavior and indexes.
- Verify responsive behavior and basic accessibility.
- Run Pint, frontend lint/format/build checks, and the complete Pest suite.
- Run fresh migrations and a MySQL migration smoke check.
- Verify private storage, SMTP, queue, scheduler, backups, HTTPS/session cookies, and fail-safe settings.
- Write setup/deployment/user guides and document an operational owner.

**Exit check:** no unresolved high-severity authorization, privacy, data-loss, or operational issues remain.

## 11. Cross-cutting rules

- Policies are the authorization boundary; route/UI checks are not sufficient.
- Form Requests validate allow-listed fields and enums.
- Services own workflow and SLA rules.
- Database transactions cover correlated state/activity changes.
- Scheduled operations are idempotent.
- Private files remain outside public storage and require authorized downloads.
- Tests are written with the implementation, with frozen time for deadline/SLA behavior.
- Do not commit secrets or environment-specific credentials.

## 12. Lost & Found coexistence

Lost & Found is a separately implemented preservation area, not a completed CISRS replacement. Its current status must not be confused with CISRS workflow/SLA/report status. Historical Lost & Found documents are links in the section below.

- [Historical Lost & Found design](./Campus%20Lost%20%26%20Found%20System%20-%20Design.md)
- [Historical Lost & Found implementation plan](./Campus%20Lost%20%26%20Found%20Implementation%20Plan.md)
