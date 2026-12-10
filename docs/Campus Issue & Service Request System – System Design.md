# Campus Issue & Service Request System — System Design

> **Active product design.** This document describes the implemented and planned scope for CISRS. The repository currently uses Laravel 12, Vue 3, TypeScript, Inertia 2, Vite, Tailwind CSS, and Pest with session authentication. It does not use the previously proposed standalone Vue SPA, Vue Router, Pinia, Axios API client, Sanctum SPA flow, or `routes/api.php`. See the [CISRS implementation plan](./CISRS%20Implementation%20Plan.md) for reconciled implementation status.

## 1. Purpose

The Campus Issue & Service Request System (CISRS) lets university students and staff submit, track, and manage campus issues and service requests. It provides role-scoped access, ticketed intake, departmental routing, private attachments, comments and staff-only notes, and an append-only request activity history.

The application feature scope now includes assignment/workflow, notifications, SLA automation, role dashboards, and reporting. It is not documented as production-ready: deployment-specific mail/queue/scheduler setup, MySQL verification, operational review, and release UAT remain gated work.

## 2. Scope

### In scope

- Session-based registration, login, logout, password reset, profile update, email verification, and deactivated-account enforcement.
- Four roles: requester, handler, supervisor, and admin.
- Department, category, location, and user administration.
- Issue and service request submission with type validation and department routing.
- Unique `CIS-YYYY-NNNNNN` ticket numbers.
- Category-derived priority and due date on submission.
- Private request attachments.
- Role-scoped request lists and detail views.
- Requester editing, cancellation, close/reopen, and one-time feedback while permitted.
- Public comments and role-restricted internal notes.
- Append-only request activity.
- Department-scoped assignment and status workflow.
- In-app/email notifications, overdue escalation, and resolved-request auto-close.
- Role-scoped dashboards, filtered supervisor/admin reports, audit browsing, and capped CSV export.

### Planned but not yet implemented

- Production SMTP/queue worker/scheduler configuration and delivery monitoring.
- Final release hardening, MySQL verification, operational setup, and documented UAT.

## 3. Architecture

CISRS is a server-rendered Inertia application:

```text
Browser
  -> Vue 3 / TypeScript pages
  -> Inertia 2
  -> Laravel 12 web routes and controllers
  -> Form Requests, Policies, Eloquent models, and services
  -> MySQL or SQLite
  -> local/private storage for uploads
```

The Laravel application owns routing, validation, authorization, persistence, session authentication, and initial page props. Vue/Inertia provides interactive pages; no separate REST API is the current architecture. Ziggy supplies route names to the frontend.

### Implemented technology

| Area | Technology |
| --- | --- |
| Back end | PHP 8.2+, Laravel 12 |
| Front end | Vue 3.5, TypeScript 5, Inertia 2 |
| Build tooling | Vite 6 |
| Styling | Tailwind CSS 3 |
| Authentication | Laravel starter-kit session authentication |
| Authorization | Laravel middleware and Policies |
| Database | Eloquent; SQLite for tests, MySQL targeted for deployment |
| Tests | Pest 3 and Laravel feature/unit test support |
| Upload storage | Laravel filesystem, private `local` disk for request attachments |

## 4. Users and roles

| Role | Implemented scope |
| --- | --- |
| Requester | Self-register and submit; view/edit/cancel eligible own requests; close or reopen eligible requests; provide one rating after closure; public comments only |
| Handler | View own requests and assigned requests; transition assigned work; add internal notes on assigned work |
| Supervisor | View department requests; assign/reassign department handlers; reject eligible requests; add internal notes and view department reports |
| Admin | View all requests; assign/reject requests; administer users/master data; view campus reports and export filtered data |

Server-side authorization is the security boundary. Policies and scoped Eloquent queries control access; UI controls only improve usability.

Account rules include active/deactivated state, email verification, role/department normalization by protected admin flows, and protection against demoting or deactivating the last active administrator.

## 5. Implemented request lifecycle

| State | Meaning |
| --- | --- |
| `pending` | Submitted and awaiting assignment or review |
| `assigned` | Assigned to an active handler in the request department |
| `in_progress` | Assigned handler is working on the request |
| `on_hold` | Work is paused; the handler may resume it |
| `resolved` | Handler recorded a resolution note; requester may close or reopen it |
| `closed` | Requester-confirmed or automatically closed after 72 hours resolved |
| `rejected` | Supervisor/admin rejected an eligible request with a reason |
| `cancelled` | Implemented for eligible requester-owned pending/assigned requests |

`RequestWorkflowService` serializes changes with row locks and transactions, enforces policy and transition checks, writes activity records, and manages resolution/closure timestamps. Requesters may reopen resolved requests but not closed requests. Feedback is available once the request is closed.

## 6. Submission and tracking

Each submission uses a Form Request and `RequestSubmissionService`:

1. Validate request type, active category/type compatibility, location, text fields, and attachments.
2. Resolve the category department and route the request to it.
3. Use the category's default priority.
4. Calculate `due_at` from category SLA hours; urgent priority halves the category SLA hours using integer division.
5. Generate the next idempotent yearly ticket number.
6. Create the request and a `created` activity in one database transaction.
7. Store up to five JPG/JPEG/PNG/PDF attachments up to 5 MB each on the private local disk.

Request lists are paginated and support status filtering and ticket/title search. Detail access is role-scoped. Requesters can edit only pending own requests and can cancel pending or assigned own requests.

## 7. Comments and audit

Public comments are visible to users who may view the request. Internal notes are restricted to handler, supervisor, and admin roles according to request scope. The detail response excludes internal comments and activities for requesters.

Assignment, status, priority, comments, cancellation, workflow, and feedback use append-only `request_activities` records with actor, action, old/new values, note, and timestamp. Internal-note activities are scoped and omitted from notifications.

## 8. Data model

Core entities:

| Entity | Responsibility |
| --- | --- |
| `users` | Roles, department, requester identity, active state, verification |
| `departments` | Administrative departments |
| `categories` | Department-owned request categories, type, priority, SLA hours |
| `locations` | Campus locations and optional hierarchy |
| `requests` | Ticket, ownership, routing, priority, status, assignment, deadlines |
| `request_comments` | Public or internal request discussion |
| `request_attachments` | Private upload metadata and storage path |
| `request_activities` | Append-only request history |
| `request_feedback` | One requester feedback record per closed request |
| Lost & Found entities | Separate preserved feature tables and models |

Laravel migrations also include sessions, cache, jobs, database notifications, and authentication tables.

The request table includes `assigned_to`, `due_at`, escalation fields, resolution/rejection timestamps and text, soft deletion, and indexes for status, department/status, assignment/status, requester, and due date. Foreign keys restrict or null/delete related records according to the migration.

## 9. Web routes and Inertia pages

Authenticated and verified routes provide:

- `/requests`, `/requests/create`, `/requests/{serviceRequest}` for request intake and tracking.
- `/attachments/{attachment}/download` for policy-checked private downloads.
- `/admin/users` and `/admin/{departments,categories,locations}` for administration.
- `/admin/reports` and `/admin/reports/export` for authorized reports and CSV export.
- `/notifications` and its read/open actions for the current user's CISRS notifications.
- `/dashboard` for role-scoped CISRS aggregates.

The application does not expose a CISRS `/api/v1` REST API. Existing routes are session-authenticated web routes and return Inertia responses or redirects.

## 10. Assignment, workflow, and feedback

These features are implemented server-side and transactionally:

- Supervisors/admins assign and reassign active handlers within the request department.
- Assigned handlers perform allowed work transitions; supervisors/admins may reject within their authority.
- Requesters may close or reopen resolved requests where policy and status permit.
- Rejection, resolution, and reopening require an actionable note.
- Assignment, status, feedback, and associated activity changes commit atomically.
- Resolution/closure timestamps are managed by the workflow service.
- A requester may submit one 1–5 feedback rating after closure.

## 11. Notifications and SLA automation

- Database and queued email notifications are emitted after committed public CISRS activities.
- Internal note events and their contents are not sent to notification channels.
- The user-scoped inbox supports read, read-all, and open actions; opening a request rechecks request authorization.
- Due dates derive from category SLA hours; urgent requests use the established reduced SLA calculation.
- Overdue active requests escalate at configured 24/72/168-hour thresholds after the due time.
- Resolved requests auto-close after 72 hours.
- Hourly scheduled commands use row locks and repeat-safe state/activity changes.
- Production SMTP delivery, queue workers, retries, and scheduler supervision still require deployment verification.

## 12. Dashboards and reporting

Implemented role-scoped summaries:

- Requester: own open, resolved, and closed counts.
- Handler: assigned totals by status and overdue count.
- Supervisor: department queue, overdue work, and handler workload.
- Admin: campus totals and department/status summaries.

Supervisor/admin reports support validated date/department filters, status totals, SLA compliance, handler metrics, paginated request/audit browsing, and CSV export capped at 5,000 records. Audit details respect request visibility and internal-note policy; exports apply the same authorization and filters.

## 13. Security

- Enforce authentication and verified-email middleware on application routes.
- Block deactivated accounts with `EnsureUserIsActive`.
- Force requester role during self-registration and protect privileged role fields in profile payloads.
- Validate Form Request allow-lists and enums.
- Use Policies before record access and downloads.
- Store uploads outside public web roots and serve through authorization checks.
- Avoid mass assignment of untrusted fields.
- Keep internal notes, private attachments, and requester identity out of unauthorized responses.
- Apply existing Laravel CSRF/session protections.

## 14. Lost & Found coexistence

Lost & Found is preserved as a separate implemented feature, including item reports, claims, moderation, private photos, and notifications. CISRS does not claim that Lost & Found code or data was removed. The historical Lost & Found documents remain available in `docs/` for reference.

## 15. Status summary

| Area | Status |
| --- | --- |
| Laravel 12 / Vue 3 / TypeScript / Inertia baseline | Implemented |
| Session authentication and account lifecycle | Implemented |
| Active-account enforcement | Implemented |
| User and master-data administration | Implemented |
| CISRS domain schema and master data | Implemented |
| Request intake, private uploads, lists, detail access | Implemented |
| Editing/cancellation and comments/internal notes | Implemented |
| Role-scoped visibility and private attachment downloads | Implemented |
| Assignment, full workflow, reopen, feedback | Implemented |
| CISRS notifications and queued emails | Implemented; delivery setup pending |
| SLA escalation and auto-close scheduling | Implemented; scheduler setup pending |
| CISRS dashboards and reports | Implemented |
| Release hardening/UAT/MySQL verification | Pending |
