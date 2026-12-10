# Campus Lost & Found System — System Design

> **Historical/dormant reference.** This document describes the accidental Lost & Found pivot and is not the active product design. CISRS is active; use the [CISRS system design](./Campus%20Issue%20%26%20Service%20Request%20System%20%E2%80%93%20System%20Design.md) and [CISRS implementation plan](./CISRS%20Implementation%20Plan.md). Lost & Found code and data are preserved and still coexist with CISRS.

Last updated: 2026-12-10

## 1. Purpose and scope

The application helps a university community report lost and found belongings, find relevant reports, privately claim found items, and arrange an in-person handover. This was an earlier product pivot and is retained as separate implementation context. The CISRS request schema and routes coexist with the Lost & Found schema and routes; this document does not claim that either feature set replaced or removed the other.

The board is available only to signed-in, email-verified, active accounts. Report details and reporter contact information are shared with that community, not with anonymous visitors. The public home page explains the service and directs visitors to sign in or register.

### Product rules

- Users can publish either a `lost` or `found` report.
- The author of a found report is the finder; there is no separate finder account or approval role.
- Any eligible user except the finder can submit one claim per found report. A claim explains why the claimant believes the item is theirs.
- Claim text is private. The claimant and finder verify ownership in person; identity documents and secret proof are not uploaded or posted publicly.
- The finder selects a pending claim only after an in-person handover. The selected claim becomes `returned`, other pending claims become `not_selected`, and the report becomes `returned`.
- The owner can close their own open lost report. An administrator can also close an open lost report.
- Administrators can hide and restore inappropriate reports without deleting them or changing their workflow status.
- Email is used for claim and outcome updates. There is no automatic lost/found matching.

## 2. Users and permissions

The existing `users.role` enum is `requester`, `handler`, `supervisor`, or `admin`. All active, verified roles can use Lost & Found; the first three roles have the same Lost & Found permissions. Account creation, verification, activation, and administration remain part of the existing Laravel authentication foundation.

| Action                                             | Active verified user                     | Administrator                                                                        |
| -------------------------------------------------- | ---------------------------------------- | ------------------------------------------------------------------------------------ |
| Browse and view unhidden reports                   | Yes                                      | Yes                                                                                  |
| View reporter name and contact details             | Yes                                      | Yes                                                                                  |
| Create a report                                    | Yes                                      | Yes                                                                                  |
| Edit own report while it is open                   | Yes                                      | Yes                                                                                  |
| Close an open lost report                          | Own report                               | Any open lost report                                                                 |
| Submit a claim on an open found report             | Yes, except own report and repeat claims | Same                                                                                 |
| View claim text and claimant contact               | Own claim, if claimant                   | Only if the administrator is the claimant; admin status alone grants no claim access |
| Review all claims and mark a found report returned | Finder who created the report            | Only if also the finder                                                              |
| Hide or restore a report                           | No                                       | Yes                                                                                  |

Claims are not a staff-mediated approval process. A claim is a private connection between the finder and claimant; the finder confirms the handover after verifying ownership in person.

## 3. Architecture

### Runtime and technology

- **Server:** PHP 8.2+ and Laravel 12.
- **Web interaction:** Laravel web routes, Inertia v2, Vue 3, TypeScript, Ziggy, and Tailwind CSS. There is no separate Lost & Found REST API or client-side router.
- **Authentication:** Laravel session authentication on the same origin. Lost & Found routes require `auth` and `verified`; the web middleware signs out inactive accounts.
- **Persistence:** Eloquent models and Laravel migrations. The example environment defaults to SQLite; the connection is configured per environment.
- **Files:** Optional photos are stored on Laravel's private `local` disk under `item-reports/`. A policy-authorized route streams them to verified users.
- **Queue and mail:** Notifications implement Laravel `ShouldQueue` and are sent after their database transaction commits. The example environment defaults to the database queue and log mailer; deployments must configure a real mail transport and run a queue worker.
- **Tests and quality:** Pest feature tests cover server-side behavior; the frontend is checked with ESLint, Prettier, and Vite production builds.

### Request flow

```mermaid
flowchart LR
    Browser[Vue and Inertia browser] -->|same-origin web request| Routes[Laravel web routes]
    Routes --> Middleware[Authentication, verification, active-account middleware]
    Middleware --> Controller[Controller and FormRequest validation]
    Controller --> Policy[Laravel policy authorization]
    Controller --> Service[ItemReportService]
    Service --> DB[(Database)]
    Service --> PrivateFiles[Private local storage]
    Service --> Queue[Queued mail notifications]
    Controller --> Inertia[Inertia page and props]
    Inertia --> Browser
    Queue --> Mail[Configured mail transport]
```

Controllers validate and authorize the request, then delegate state-changing workflows to `ItemReportService`. The service uses database transactions and row locks for state transitions, writes activity records, and dispatches notifications after commit. Inertia responses expose only the report and claim data the current viewer is allowed to see.

### Main code responsibilities

| Area                                   | Responsibility                                                                                   |
| -------------------------------------- | ------------------------------------------------------------------------------------------------ |
| `ItemReportController`                 | Board search/filter, create/edit/show, claim submission, lost-report closure, and return actions |
| `ItemReportPhotoController`            | Policy-checked streaming of private report photos                                                |
| `Admin\ItemReportModerationController` | Admin search, hide, and restore actions                                                          |
| `ItemReportService`                    | Transactional report, claim, handover, closure, and moderation operations                        |
| `ItemReportPolicy`                     | User-specific report, claim, return, and moderation authorization                                |
| Form Requests                          | Report, claim, return, and moderation input validation                                           |
| Notifications                          | Queued email for claim submission, claim outcomes, and admin closure                             |
| Vue pages                              | `Welcome`, `Dashboard`, `lost-found/Index`, `Create`, `Show`, and `admin/ItemReports`            |

## 4. Data model

The Lost & Found feature uses three feature tables and the existing `users` table. Report category and workflow values are PHP backed enums stored as strings. The database constraints and indexes are defined by Laravel migrations.

```mermaid
erDiagram
    USERS ||--o{ ITEM_REPORTS : reports
    USERS ||--o{ ITEM_REPORTS : moderates
    USERS ||--o{ ITEM_CLAIMS : claims
    USERS ||--o{ ITEM_REPORT_ACTIVITIES : performs
    ITEM_REPORTS ||--o{ ITEM_CLAIMS : receives
    ITEM_REPORTS ||--o{ ITEM_REPORT_ACTIVITIES : records
```

### `item_reports`

| Column              | Definition                                | Meaning                                                        |
| ------------------- | ----------------------------------------- | -------------------------------------------------------------- |
| `id`                | Primary key                               | Report identifier                                              |
| `type`              | String, max 10; `lost` or `found`         | Report direction                                               |
| `title`             | String, max 120                           | Item name                                                      |
| `description`       | Text                                      | Public report description; do not include secret proof details |
| `category`          | String, max 30; `ItemCategory` enum       | Item class                                                     |
| `occurred_on`       | Date                                      | Date item was lost or found                                    |
| `location`          | String, max 150                           | Free-text campus location                                      |
| `reporter_id`       | Foreign key to `users`, delete restricted | Report author; for a found report, this is the finder          |
| `status`            | String, max 20; defaults to `open`        | `open`, `returned`, or `closed`                                |
| `photo_path`        | Nullable string                           | Path on the private local disk                                 |
| `moderated_at`      | Nullable timestamp, indexed               | Whether the report is currently hidden                         |
| `moderated_by`      | Nullable foreign key to `users`           | Current moderator; cleared on restore                          |
| `moderation_reason` | Nullable string, max 500                  | Current hide reason; cleared on restore                        |
| timestamps          | Laravel timestamps                        | Creation and update times                                      |

Indexes cover `(type, status)`, `(category, status)`, `(reporter_id, status)`, `(occurred_on, type)`, and `moderated_at`.

### `item_claims`

| Column           | Definition                                    | Meaning                                                 |
| ---------------- | --------------------------------------------- | ------------------------------------------------------- |
| `id`             | Primary key                                   | Claim identifier                                        |
| `item_report_id` | Foreign key to `item_reports`, cascade delete | Found report being claimed                              |
| `claimant_id`    | Foreign key to `users`, delete restricted     | Claim author                                            |
| `message`        | Text                                          | Private reason the claimant believes the item is theirs |
| `status`         | String, max 20; defaults to `pending`         | `pending`, `returned`, or `not_selected`                |
| timestamps       | Laravel timestamps                            | Claim creation and update times                         |

The unique key `(item_report_id, claimant_id)` enforces one claim per user per report. An additional `(item_report_id, status)` index supports finder claim review.

### `item_report_activities`

| Column           | Definition                                          | Meaning                                                                                                                  |
| ---------------- | --------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| `id`             | Primary key                                         | Activity identifier                                                                                                      |
| `item_report_id` | Foreign key to `item_reports`, cascade delete       | Related report                                                                                                           |
| `user_id`        | Nullable foreign key to `users`, set null on delete | Actor; nullable for system activity                                                                                      |
| `action`         | String, max 30                                      | Event such as `created`, `updated`, `closed`, `claim_submitted`, `returned`, `moderated_hidden`, or `moderated_restored` |
| `note`           | Nullable text                                       | Moderation reason or additional event detail                                                                             |
| `created_at`     | Timestamp, defaults to current time                 | Event time; there is no `updated_at`                                                                                     |

The activity table records the report lifecycle and moderation history. Claim submission activity is filtered so unrelated report viewers cannot infer another user's claim.

### Category enum

The current categories are `electronics`, `keys`, `identification` (labelled “ID cards”), `bags`, `clothing`, `books`, `accessories`, and `other`. Campus locations are free-text in the current report form; they are not foreign keys to the legacy service-request `locations` table.

## 5. Workflows and state

### Report lifecycle

| Current state                 | Action           | Actor and conditions                                              | Result                                                                                                                         |
| ----------------------------- | ---------------- | ----------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| New                           | Create           | Active, verified user; valid report fields                        | `open`; `created` activity                                                                                                     |
| Open lost                     | Edit             | Reporter only                                                     | Fields update; `updated` activity                                                                                              |
| Open lost                     | Close            | Reporter or administrator                                         | `closed`; `closed` activity                                                                                                    |
| Open found                    | Claim            | Active user other than finder, with no existing claim             | New `pending` claim; `claim_submitted` activity; finder is notified                                                            |
| Open found                    | Confirm handover | Finder only; selects a pending claim after in-person verification | Selected claim `returned`, other pending claims `not_selected`, report `returned`; `returned` activity; claimants are notified |
| Any report not already hidden | Hide             | Active administrator; reason required                             | Moderation fields set; `moderated_hidden` activity                                                                             |
| Hidden report                 | Restore          | Active administrator                                              | Moderation fields cleared; `moderated_restored` activity                                                                       |

Moderation is an independent visibility flag: hiding does not alter the report status or delete the report. New claims and handovers are unavailable while a found report is hidden. Report edits require the reporter and an open report. Claim and return operations lock the report row and re-check eligibility inside the transaction.

### Search and list behavior

- `GET /lost-found` lists 12 reports per page and defaults to `status=open`.
- The board excludes moderated reports. Users can filter by report type, category, and status.
- Text search matches report title, description, and free-text location.
- Results are newest first and preserve filters through pagination.
- Reporter name, email, and optional phone are included for signed-in viewers.
- The admin moderation list is separate, searchable by report text/location or reporter email, and paginated 15 per page.

## 6. Web routes and page map

The public `GET /` landing page is the only unauthenticated route listed here. Board, report, photo, claim, return, closure, and moderation routes require the `auth` and `verified` web middleware; global web middleware also logs out inactive users.

| Method and path                               | Route name                 | Purpose                                      |
| --------------------------------------------- | -------------------------- | -------------------------------------------- |
| `GET /`                                       | `home`                     | Public landing page                          |
| `GET /dashboard`                              | `dashboard`                | Signed-in campus dashboard                   |
| `GET /lost-found`                             | `lost-found.index`         | Search and browse reports                    |
| `GET /lost-found/create`                      | `lost-found.create`        | New report form                              |
| `POST /lost-found`                            | `lost-found.store`         | Create report                                |
| `GET /lost-found/{itemReport}`                | `lost-found.show`          | Report details and authorized claims         |
| `GET /lost-found/{itemReport}/edit`           | `lost-found.edit`          | Edit own open report                         |
| `PUT /lost-found/{itemReport}`                | `lost-found.update`        | Save report changes                          |
| `GET /lost-found/{itemReport}/photo`          | `lost-found.photo`         | Stream authorized private photo              |
| `POST /lost-found/{itemReport}/claims`        | `lost-found.claims.store`  | Submit a private claim                       |
| `POST /lost-found/{itemReport}/return`        | `lost-found.return`        | Finder confirms handover by pending claim ID |
| `POST /lost-found/{itemReport}/close`         | `lost-found.close`         | Close an open lost report                    |
| `GET /admin/lost-found`                       | `admin.lost-found.index`   | Admin moderation list                        |
| `POST /admin/lost-found/{itemReport}/hide`    | `admin.lost-found.hide`    | Hide with a required reason                  |
| `POST /admin/lost-found/{itemReport}/restore` | `admin.lost-found.restore` | Restore a hidden report                      |

The application uses Laravel web controllers and Inertia page responses rather than a separate JSON API. Laravel policies are the authorization boundary; hiding or disabling a Vue action is not authorization.

## 7. Privacy, security, and validation

### Access and disclosure

- Routes require a signed-in, email-verified account; inactive accounts are logged out by web middleware. Policies also check account activity.
- An unmoderated report can be viewed by active signed-in users. A hidden report can be viewed only by its reporter, existing claimants, or an administrator.
- Reporter contact information is visible to signed-in report viewers as an explicit product decision.
- Claimants can see only their own claim. The finder can review claims on their found report. Administrator status alone does not grant access to other users' claim text or claimant contact details.
- The moderation list contains report content, reporter identity, and moderation information, but does not load claims.
- A hidden report's reason is disclosed only to the reporter and administrators. Moderation is reversible and its activity history remains.
- Report photos are stored outside the public directory and streamed only after policy authorization.
- Vue renders user-provided text as escaped text; do not render report or claim content with `v-html`.

### Input and upload limits

| Input             | Rule                                            |
| ----------------- | ----------------------------------------------- |
| Report type       | Required enum: `lost` or `found`                |
| Title             | Required, 3–120 characters                      |
| Description       | Required, 10–3,000 characters                   |
| Category          | Required `ItemCategory` enum                    |
| Event date        | Required date, not later than today             |
| Location          | Required, 2–150 characters                      |
| Photo             | Optional image; JPG/JPEG/PNG; max 5 MB          |
| Claim message     | Required, 10–1,000 characters                   |
| Moderation reason | Required, trimmed, 5–500 characters             |
| Return selection  | Required pending claim belonging to that report |

All mutation inputs are validated server-side. Report type and status are not accepted as arbitrary workflow changes during update; the server controls status transitions.

## 8. Notifications and operations

Notifications are mail-only, queued, and configured to dispatch after database commit. They are sent only to active recipients.

| Event                            | Recipient                                          | Email content                                                    |
| -------------------------------- | -------------------------------------------------- | ---------------------------------------------------------------- |
| Claim submitted                  | Finder/report author                               | A claim arrived and link to review; no claim message is included |
| Handover recorded                | Every claimant on the report                       | Whether their claim was selected and the item marked returned    |
| Administrator closes lost report | Reporter, unless the administrator is the reporter | Notice that the lost report was closed                           |

For production, configure the database connection, mail transport, private file storage and backups; apply migrations and run a queue worker. The checked-in example configuration is local development configuration, not production credentials. Queue retries/failures must be monitored using the application's Laravel queue tooling.

## 9. UI and usability

- The public landing page explains reporting, contacting, and safe handover; authentication pages use the same campus identity.
- Signed-in pages share the application shell, page heading, navy-and-gold theme, card treatments, and responsive containers.
- The board uses responsive filters and a one/two/three-column report-card grid. The report form stacks fields on narrow screens and uses paired fields at wider breakpoints.
- Forms provide field labels, inline validation messages, disabled processing states, and clear cancel/submit actions.
- Safety guidance tells users not to publish passwords, identity documents, or private proof details, and to meet in a public campus location.
- Maintain keyboard focus visibility, semantic headings/labels, sufficient contrast in light and dark modes, and layouts without horizontal page overflow.

## 10. Tests and release boundaries

Pest feature tests are the source of truth for report creation/editing, policy access, photo privacy, claim privacy and uniqueness, handover transitions, notification behavior, moderation, and validation. Frontend changes are verified with ESLint, Prettier, and the production Vite build. The implementation plan tracks full-suite, database, accessibility, and deployment checks for release.

The CISRS issue/service-request routes, tables, and data are preserved alongside Lost & Found. Do not delete legacy data or migrations as part of the historical Lost & Found feature. Anonymous reports, automatic matching, online identity-document proof, in-app notifications, SMS, and real-time chat are outside the Lost & Found release scope.
