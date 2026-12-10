# Historical Design — Campus Issue & Service Request System

> **Status: Superseded and retained for historical reference.** This proposal describes the former issue/service-request product, not the current application design. Do not use its API, roles, schema, technology choices, or roadmap as current requirements. See [the active Lost & Found system design](./Campus%20Lost%20%26%20Found%20System%20-%20Design.md) and [implementation plan](./Campus%20Lost%20%26%20Found%20Implementation%20Plan.md).

Dec 10, 2026 · @Mafuz Alam

## 1. Overview and scope

The Campus Issue & Service Request System (CISRS) is a Laravel + Vue.js web app where students and staff report campus problems or ask for services, and university departments assign, track and close them against deadlines.

**Problem.** Campus issues (broken fan, no WiFi, dirty washroom) and service needs (ID card reissue, projector setup) are reported by phone, paper or word of mouth. Nothing is tracked, nobody is accountable, and management cannot see patterns.

**Goals**

- One place to submit, track and close every request.
- Automatic routing to the right department by category.
- Deadlines (SLA) per category, with automatic escalation when missed.
- A full history of who did what and when.
- Dashboards and reports for supervisors and admins.

**Key terms.** An *Issue* is something broken or unsafe. A *Service Request* is a request for something to be done. Both follow the same workflow and live in one `requests` table, separated by a `type` column.

| In scope (v1) | Out of scope (v1) |
| --- | --- |
| Register / login, role-based access | Native mobile app (the Vue UI is responsive) |
| Submit, track, comment, attach files | SMS and push notifications (email + in-app only) |
| Assign, update status, resolve, close, reopen | Payments |
| SLA deadlines and escalation | Integration with the university ERP |
| Notifications (in-app + email) | Real-time chat |
| Dashboards, reports, CSV export | AI auto-categorisation |
| Admin panel for users and master data | Multi-campus support |

## 2. Users and roles

The system has four roles, stored in one `users.role` column and enforced with Laravel Policies. Requesters self-register with a university email and ID; handlers and supervisors are created by an admin.

| Role | Who | Core job |
| --- | --- | --- |
| Requester | Student, faculty or staff (`requester_type`) | Submit and follow requests, comment, rate the result |
| Handler | Technician or officer in a department | Work the requests assigned to them and update status |
| Supervisor | Department head | Triage the department queue, assign, set priority, receive escalations |
| Admin | University IT / administration | Manage users and master data, see everything |

**Permission matrix** (Own = own requests, Assigned = assigned to me, Dept = own department, All = whole system)

| Action | Requester | Handler | Supervisor | Admin |
| --- | --- | --- | --- | --- |
| Submit a request | Yes | Yes | Yes | Yes |
| View requests | Own | Assigned + own | Dept | All |
| Edit request details | Own, while pending | No | No | No |
| Cancel | Own, while pending or assigned | No | No | All |
| Public comment | Own | Assigned | Dept | All |
| Internal note | No | Assigned | Dept | All |
| Assign / reassign | No | No | Dept | All |
| Change status | Cancel, reopen, confirm close | Assigned: in progress, on hold, resolved | Dept: all transitions incl. reject | All |
| Change priority | No | No | Dept | All |
| Rate the result | Own, once resolved | No | No | No |
| Dashboard and reports | Own stats | Own stats | Dept | All |
| Manage users, departments, categories, locations | No | No | No | Yes |

## 3. Functional requirements

29 requirements in 8 modules. Priority uses MoSCoW: M = must, S = should, C = could. Build all M first, then S.

| ID | Module | Requirement | Roles | Pri |
| --- | --- | --- | --- | --- |
| FR-01 | Auth | Register with university email, university ID, name, phone | Requester | M |
| FR-02 | Auth | Login and logout (Sanctum SPA session) | All | M |
| FR-03 | Auth | Forgot and reset password by email link | All | S |
| FR-04 | Auth | Edit profile, change password | All | M |
| FR-05 | Submit | Submit an issue or service request: type, category, location, title, description, up to 5 attachments | All | M |
| FR-06 | Submit | Generate a unique ticket number `CIS-YYYY-NNNNNN` | System | M |
| FR-07 | Submit | Route to the category's department and set `due_at` from the category SLA | System | M |
| FR-08 | Submit | Edit or cancel a request while it is still pending | Requester | M |
| FR-09 | Submit | Submit anonymously (name hidden from handlers) | Requester | C |
| FR-10 | Track | List my requests with status filter, search and pagination | Requester | M |
| FR-11 | Track | Request detail page: status, details, attachments, comments, timeline | All | M |
| FR-12 | Track | Public comment thread between requester and staff | All | M |
| FR-13 | Track | Activity timeline built from the audit log | All | M |
| FR-14 | Workflow | Assign or reassign a handler | Supervisor, Admin | M |
| FR-15 | Workflow | Update status along the allowed transitions, with a note | Handler, Supervisor | M |
| FR-16 | Workflow | Internal notes visible to staff only | Handler, Supervisor | S |
| FR-17 | Workflow | Change priority; reject with a mandatory reason | Supervisor, Admin | M |
| FR-18 | Workflow | Confirm closure or reopen within 7 days of resolution | Requester | M |
| FR-19 | Workflow | Auto-close requests resolved for 72 hours with no reply | System | S |
| FR-20 | Workflow | Rate the result 1 to 5 with an optional comment | Requester | S |
| FR-21 | SLA | Mark overdue requests and escalate to supervisor, then admin | System | S |
| FR-22 | Notify | In-app notification bell with unread count | All | M |
| FR-23 | Notify | Email on created, assigned, status change, comment, escalation | All | S |
| FR-24 | Reports | Role-based dashboard cards and charts | All | M |
| FR-25 | Reports | Reports by status, category, department, SLA compliance, handler performance, with date filter | Supervisor, Admin | S |
| FR-26 | Reports | Export the filtered request list to CSV | Supervisor, Admin | C |
| FR-27 | Admin | Create, edit, deactivate users; set role and department | Admin | M |
| FR-28 | Admin | Manage departments, categories (SLA hours, default priority), locations | Admin | M |
| FR-29 | Admin | Browse all requests and the audit log | Admin | S |

## 4. Non-functional requirements

These are design targets sized for a single campus; adjust the numbers to your university.

| ID | Area | Requirement |
| --- | --- | --- |
| NFR-01 | Performance | List endpoints answer in under 500 ms with 10,000 requests (indexed columns, pagination of 20); pages load in under 2 s on campus WiFi |
| NFR-02 | Security | Passwords hashed with bcrypt, CSRF protection on, login limited to 5 attempts per minute, a Policy check on every endpoint |
| NFR-03 | Uploads | Max 5 files per request, 5 MB each, only jpg, png, pdf; stored outside the public folder and served through an authorised route |
| NFR-04 | Auditability | Every assignment, status or priority change is stored with user, time, old and new value; audit rows are never edited or deleted |
| NFR-05 | Usability | Responsive from 360 px wide; a new request can be submitted in under one minute |
| NFR-06 | Reliability | Daily database backup; scheduler and queue worker restart automatically |
| NFR-07 | Maintainability | PSR-12 via Laravel Pint; thin controllers, business rules in service classes; feature tests for every workflow transition |
| NFR-08 | Compatibility | Latest Chrome, Edge, Firefox and Safari |

## 5. Request lifecycle, SLA and escalation

A request has eight statuses and only the transitions below are allowed; each one is checked by `RequestWorkflowService` and written to `request_activities`. Admins may perform any allowed transition on behalf of a role.

&#91;embedded content: request status flow · 8 statuses\]

| From | To | Who | Rule |
| --- | --- | --- | --- |
| (new) | pending | Requester | Ticket number and `due_at` are set on submit |
| pending | assigned | Supervisor, Admin | A handler of the same department is chosen |
| pending | rejected | Supervisor, Admin | Reason required: invalid, duplicate, out of scope |
| pending | cancelled | Requester | Withdraws the request |
| assigned | in\_progress | Handler | Starts work |
| assigned | on\_hold | Handler | Waiting for information or parts |
| assigned | rejected | Supervisor, Admin | Reason required |
| assigned | cancelled | Requester | Withdraws the request |
| in\_progress | on\_hold | Handler, Supervisor | Waiting for information or parts |
| on\_hold | in\_progress | Handler, Supervisor | Work resumes |
| in\_progress | resolved | Handler, Supervisor | `resolution_note` required; `resolved_at` is set |
| resolved | closed | Requester, System | Requester confirms, or the system closes after 72 hours |
| resolved | in\_progress | Requester | Reopen within 7 days, reason required |

Reassigning a handler does not change the status.

**SLA and escalation rules**

1. `due_at` = `created_at` + the category's `sla_hours`. Priority `urgent` halves the hours (rounded up), measured from `created_at`.
2. A request is overdue when the current time is past `due_at` and its status is pending, assigned, in\_progress or on\_hold.
3. `requests:check-overdue` runs every 15 minutes. An overdue request at level 0 moves to level 1 and the department supervisor is notified. A request that has been at level 1 for 24 hours moves to level 2 and admins are notified. Each step writes an `escalated` activity.
4. `requests:auto-close` runs hourly and closes requests that have been resolved for more than 72 hours, writing an `auto_closed` activity.
5. Reopening sets a new `due_at` (now + `sla_hours`) and resets `escalation_level` to 0.
6. The SLA clock does not pause while a request is on hold in v1; pausing it is a good future improvement.

## 6. Architecture and tech stack

One Laravel project serves both the JSON API and the compiled Vue app. Controllers stay thin and every business rule sits in the service layer.

&#91;embedded content: system architecture · browser, Laravel, background jobs, data\]

| Layer | Choice | Why |
| --- | --- | --- |
| Back end | PHP 8.2+, Laravel 11 or newer | Routing, Eloquent, policies, queues and scheduler are built in |
| Authentication | Laravel Sanctum, SPA cookie mode | Same origin, no token kept in browser storage |
| Front end | Vue 3, Vue Router 4, Pinia, Axios | Standard SPA stack |
| Styling and charts | Tailwind CSS, Chart.js via `vue-chartjs` | Fast to build, enough for dashboards |
| Build | Vite with `laravel-vite-plugin` | One dev command for the front end |
| Database | MySQL 8 | Works with XAMPP or Laragon |
| Queue and cache | `database` driver | No Redis to install |
| Mail | SMTP; Mailtrap in development | Test emails safely |
| Testing | PHPUnit or Pest | Feature tests for workflow and policies |
| Code style | Laravel Pint, ESLint, Prettier | Consistent code |

**Project setup**

```bash
composer create-project laravel/laravel campus-issue-system
cd campus-issue-system
php artisan install:api            # Sanctum and routes/api.php
npm install vue@3 vue-router@4 pinia axios chart.js vue-chartjs
npm install -D @vitejs/plugin-vue  # add Tailwind CSS from its Vite install guide
php artisan migrate --seed
```

During development keep four terminals open: `php artisan serve`, `npm run dev`, `php artisan queue:work` and `php artisan schedule:work`.

## 7. Database design

MySQL 8 (InnoDB, utf8mb4), created through Laravel migrations. Tables are snake\_case plurals, every table has `id` (bigint, PK) and `created_at` / `updated_at` unless noted. There are 9 custom tables plus Laravel's own `notifications` table.

### 7.1 Relationships

| From | Relation | To | Foreign key |
| --- | --- | --- | --- |
| departments | 1 to many | users (handlers, supervisors) | users.department\_id |
| departments | 1 to many | categories | categories.department\_id |
| departments | 1 to many | requests (routed department) | requests.department\_id |
| categories | 1 to many | requests | requests.category\_id |
| locations | 1 to many | requests | requests.location\_id |
| locations | 1 to many | locations (building contains rooms) | locations.parent\_id |
| users | 1 to many | requests (as requester) | requests.requester\_id |
| users | 1 to many | requests (as handler) | requests.assigned\_to |
| requests | 1 to many | request\_comments | request\_comments.request\_id |
| requests | 1 to many | request\_attachments | request\_attachments.request\_id |
| requests | 1 to many | request\_activities | request\_activities.request\_id |
| requests | 1 to 1 | request\_feedback | request\_feedback.request\_id (unique) |
| users | 1 to many | comments, attachments, activities, feedback (author) | \*.user\_id / uploaded\_by |
| users | 1 to many | notifications (polymorphic) | notifications.notifiable\_id |

### 7.2 Tables

**users**

| Column | Type | Notes |
| --- | --- | --- |
| name | varchar(100) |  |
| email | varchar(150) | unique |
| password | varchar | hashed |
| role | enum | requester, handler, supervisor, admin |
| requester\_type | enum, null | student, faculty, staff |
| university\_id | varchar(30), null | unique; student or employee ID |
| phone | varchar(20), null |  |
| department\_id | FK, null | set for handler and supervisor |
| is\_active | boolean | default true |
| email\_verified\_at, remember\_token | standard Laravel |  |

**departments**

| Column | Type | Notes |
| --- | --- | --- |
| name | varchar(100) | unique |
| code | varchar(10) | unique, e.g. IT, EST |
| email | varchar(150), null | shared inbox for the department |
| description | text, null |  |
| is\_active | boolean | default true |

**categories**

| Column | Type | Notes |
| --- | --- | --- |
| department\_id | FK | the department that handles it |
| name | varchar(100) | unique with department\_id |
| type | enum | issue, service, both |
| default\_priority | enum | low, medium, high, urgent |
| sla\_hours | smallint | hours until `due_at` |
| is\_active | boolean |  |

**locations**

| Column | Type | Notes |
| --- | --- | --- |
| name | varchar(100) | e.g. Academic Building A, Room 304 |
| type | enum | building, hostel, ground, other |
| parent\_id | FK, null | self reference |
| is\_active | boolean |  |

**requests** (the core table)

| Column | Type | Notes |
| --- | --- | --- |
| ticket\_no | varchar(20) | unique, `CIS-2026-000123` |
| type | enum | issue, service |
| title | varchar(150) |  |
| description | text |  |
| requester\_id | FK users |  |
| category\_id | FK |  |
| department\_id | FK | copied from the category; supervisor may re-route |
| location\_id | FK, null |  |
| location\_detail | varchar(150), null | free text, e.g. second floor, near the stairs |
| priority | enum | low, medium, high, urgent; default from category |
| status | enum | pending, assigned, in\_progress, on\_hold, resolved, closed, rejected, cancelled |
| assigned\_to | FK users, null | handler |
| is\_anonymous | boolean | default false |
| due\_at | datetime | created\_at + sla\_hours |
| resolved\_at, closed\_at | datetime, null |  |
| resolution\_note | text, null | written by the handler |
| rejection\_reason | text, null | required when rejected |
| escalation\_level | tinyint | 0, 1 (supervisor), 2 (admin) |
| escalated\_at | datetime, null |  |
| deleted\_at | datetime, null | soft delete |

Indexes: `status`; `(department_id, status)`; `(assigned_to, status)`; `requester_id`; `due_at`.

**request\_comments**

| Column | Type | Notes |
| --- | --- | --- |
| request\_id | FK | cascade on delete |
| user\_id | FK | author |
| body | text |  |
| is\_internal | boolean | true = staff only |

**request\_attachments**

| Column | Type | Notes |
| --- | --- | --- |
| request\_id | FK |  |
| comment\_id | FK, null | set when attached to a comment |
| uploaded\_by | FK users |  |
| path | varchar | path on the private disk |
| original\_name | varchar(255) |  |
| mime\_type | varchar(100) |  |
| size\_kb | integer |  |

**request\_activities** (audit log, insert only, no `updated_at`)

| Column | Type | Notes |
| --- | --- | --- |
| request\_id | FK |  |
| user\_id | FK, null | null = done by the system |
| action | enum | created, assigned, status\_changed, priority\_changed, commented, escalated, reopened, auto\_closed, feedback\_given |
| from\_value, to\_value | varchar, null | e.g. pending, assigned |
| note | text, null |  |
| created\_at | datetime |  |

**request\_feedback**

| Column | Type | Notes |
| --- | --- | --- |
| request\_id | FK | unique: one rating per request |
| user\_id | FK | the requester |
| rating | tinyint | 1 to 5 |
| comment | text, null |  |

### 7.3 Seed data (editable samples)

| Department | Categories (SLA hours) |
| --- | --- |
| IT Support | WiFi or network problem (24), Lab computer fault (48), Portal or email account (24) |
| Estate and Maintenance | Electrical fault (24), Plumbing or washroom (24), Classroom furniture repair (72), Cleanliness (24) |
| Hostel | Room maintenance (48), Mess or food quality (48) |
| Library | Book or resource request (72), Reading room issue (48) |
| Security | Safety concern (4, default urgent), Lost and found (48) |
| Academic Office | Transcript or certificate request (120), ID card reissue (120) |
| Transport | Bus schedule issue (48), Vehicle problem (24) |

## 8. REST API design

Base path `/api/v1`, JSON in and out, Sanctum cookie authentication (the Vue app first calls `/sanctum/csrf-cookie`, then logs in). Lists are paginated Laravel-style (`data`, `links`, `meta`). Errors: 401 not logged in, 403 not allowed by policy, 404 not found, 422 validation (`message` + `errors`), 429 rate limited. Every endpoint below runs through a Policy, so the role column shows who passes it.

**Auth and lookups**

| Method | Endpoint | Purpose | Who |
| --- | --- | --- | --- |
| POST | /auth/register | Create a requester account | Guest |
| POST | /auth/login | Log in | Guest |
| POST | /auth/logout | Log out | Any user |
| GET | /auth/me | Current user and role | Any user |
| PUT | /auth/profile | Update name, phone | Any user |
| PUT | /auth/password | Change password | Any user |
| POST | /auth/forgot-password, /auth/reset-password | Password reset by email | Guest |
| GET | /departments, /categories, /locations | Dropdown data (`/categories?department_id=&type=`) | Any user |
| GET | /users?role=handler&department\_id= | Handler list for the assign dropdown | Supervisor, Admin |

**Requests**

| Method | Endpoint | Purpose | Who |
| --- | --- | --- | --- |
| GET | /requests | List, scoped by role. Filters: `status`, `priority`, `type`, `category_id`, `department_id`, `assigned_to`, `q`, `from`, `to`, `overdue=1`, `page`, `per_page` | Any user |
| POST | /requests | Create (multipart, with `attachments[]`) | Any user |
| GET | /requests/{id} | Detail with category, department, requester, handler | Per policy |
| PUT | /requests/{id} | Edit title, description, location while pending | Requester (own) |
| POST | /requests/{id}/cancel | Cancel | Requester (own), Admin |
| POST | /requests/{id}/assign | `{assigned_to}` assign or reassign | Supervisor, Admin |
| POST | /requests/{id}/status | `{status, note}` move along the allowed transitions | Handler, Supervisor, Admin |
| POST | /requests/{id}/priority | `{priority}` | Supervisor, Admin |
| POST | /requests/{id}/reopen | `{reason}` resolved back to in progress | Requester (own, within 7 days) |
| POST | /requests/{id}/close | Confirm the resolution | Requester (own) |
| POST | /requests/{id}/feedback | `{rating, comment}` | Requester (own) |
| GET, POST | /requests/{id}/comments | List and add (`body`, `is_internal`) | Per policy |
| GET | /requests/{id}/activities | Audit timeline | Per policy |
| POST | /requests/{id}/attachments | Upload more files | Per policy |
| GET, DELETE | /attachments/{id} | Download (authorised) and delete | Per policy |

**Notifications, dashboard, reports**

| Method | Endpoint | Purpose | Who |
| --- | --- | --- | --- |
| GET | /notifications, /notifications/unread-count | Own notifications | Any user |
| POST | /notifications/{id}/read, /notifications/read-all | Mark read | Any user |
| GET | /dashboard | Role-aware cards and chart data | Any user |
| GET | /reports/by-status, /by-category, /by-department, /sla, /handlers | Report data, `from` and `to` filters | Supervisor, Admin |
| GET | /reports/export | CSV of the filtered list | Supervisor, Admin |

**Admin**

| Method | Endpoint | Purpose |
| --- | --- | --- |
| apiResource | /admin/users, /admin/departments, /admin/categories, /admin/locations | Full CRUD |
| POST | /admin/users/{id}/toggle-active | Activate or deactivate an account |

**Example: create a request**

```json
POST /api/v1/requests   (multipart/form-data)
type=issue  category_id=2  location_id=14  location_detail="Room 304, second row"
title="Ceiling fan not working"  description="Fan stopped since morning..."
attachments[]=fan.jpg

201 Created
{
  "data": {
    "id": 123,
    "ticket_no": "CIS-2026-000123",
    "type": "issue",
    "title": "Ceiling fan not working",
    "status": "pending",
    "priority": "medium",
    "due_at": "2026-12-11T10:00:00+00:00",
    "category": { "id": 2, "name": "Electrical fault" },
    "department": { "id": 2, "name": "Estate and Maintenance" },
    "assigned_to": null
  }
}
```

## 9. Laravel backend structure

Controllers stay thin: validate with a FormRequest, authorise with a Policy, call a Service, return an API Resource. All workflow rules live in `RequestWorkflowService`, so the rules exist in exactly one place and are easy to test.

```text
app/
  Enums/        Role, RequestType, RequestStatus, Priority, ActivityAction
  Models/       User, Department, Category, Location, ServiceRequest,
                RequestComment, RequestAttachment, RequestActivity, RequestFeedback
  Http/
    Controllers/Api/V1/        AuthController, RequestController, RequestWorkflowController,
                               CommentController, AttachmentController, NotificationController,
                               DashboardController, ReportController, LookupController
    Controllers/Api/V1/Admin/  UserController, DepartmentController, CategoryController, LocationController
    Requests/    StoreRequestRequest, UpdateRequestRequest, ChangeStatusRequest, AssignRequest, ...
    Resources/   RequestResource, UserResource, CommentResource, ActivityResource, ...
    Middleware/  EnsureUserIsActive
  Policies/      ServiceRequestPolicy, UserPolicy
  Services/      TicketNumberService, RequestWorkflowService, SlaService, ReportService
  Notifications/ RequestCreated, RequestAssigned, StatusChanged, NewComment, RequestEscalated
  Console/Commands/ CheckOverdueRequests, AutoCloseResolved
database/        migrations, factories, seeders (AdminSeeder, DepartmentCategorySeeder, DemoDataSeeder)
routes/          api.php, web.php (SPA catch-all), console.php (schedule)
tests/Feature/   AuthTest, SubmitRequestTest, WorkflowTransitionTest, PolicyTest, SlaEscalationTest
```

**Rules to follow while coding**

- Name the model `ServiceRequest` (a class called `Request` clashes with Laravel's). Set `protected $table = 'requests'` and pass `'request_id'` as the foreign key in every `hasMany` and `belongsTo`.
- Cast enum columns to PHP enums in `$casts`; the same enums feed validation (`Rule::enum`) and the API.
- `RequestWorkflowService` has one public method per action (`create`, `assign`, `transition`, `reopen`, `close`, `escalate`). Each runs in a DB transaction, updates timestamps, writes a `request_activities` row and dispatches notifications.
- Scope lists by role in one place: `ServiceRequest::visibleTo(User $user)` (requester: own; handler: assigned + own; supervisor: department; admin: all).
- Notifications implement `ShouldQueue` and use the `database` and `mail` channels. Use the `database` queue driver, so no Redis is needed.
- Set the timezone in `config/app.php` and store `due_at` as a normal datetime.

**Allowed status transitions in code**

```php
enum RequestStatus: string
{
    case Pending = 'pending';   case Assigned = 'assigned';
    case InProgress = 'in_progress'; case OnHold = 'on_hold';
    case Resolved = 'resolved'; case Closed = 'closed';
    case Rejected = 'rejected'; case Cancelled = 'cancelled';

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending    => [self::Assigned, self::Rejected, self::Cancelled],
            self::Assigned   => [self::InProgress, self::OnHold, self::Rejected, self::Cancelled],
            self::InProgress => [self::OnHold, self::Resolved],
            self::OnHold     => [self::InProgress],
            self::Resolved   => [self::Closed, self::InProgress],
            default          => [],   // closed, rejected, cancelled are final
        };
    }
}
```

**Scheduler** (`routes/console.php`)

```php
Schedule::command('requests:check-overdue')->everyFifteenMinutes();
Schedule::command('requests:auto-close')->hourly();
```

Run `php artisan schedule:work` and `php artisan queue:work` next to `php artisan serve` in development.

## 10. Vue.js frontend structure

Vue 3 (Composition API, `<script setup>`), Vite via `laravel-vite-plugin`, Vue Router 4, Pinia, Axios and Tailwind CSS; Chart.js through `vue-chartjs` for charts. The SPA is served by Laravel itself: a catch-all route in `routes/web.php` returns one Blade view with `<div id="app">`. One repo, one origin, so Sanctum cookies work without CORS setup. (If you prefer Inertia, models, services, policies and tests stay identical; only routes and controller return values change.)

```text
resources/js/
  main.js, App.vue
  router/index.js        routes + guards (logged in, role)
  stores/                auth.js, lookups.js, notifications.js
  services/              http.js (axios, CSRF, 401/419 handling), auth.js, requests.js, admin.js, reports.js
  layouts/               GuestLayout.vue, AppLayout.vue (sidebar, top bar, bell)
  pages/
    auth/                Login, Register, ForgotPassword, ResetPassword
    dashboard/           Dashboard
    requests/            RequestList, RequestCreate, RequestDetail
    notifications/       NotificationList
    profile/             Profile
    reports/             Reports
    admin/               Users, Departments, Categories, Locations
    errors/              NotFound, Forbidden
  components/            StatusBadge, PriorityBadge, SlaBadge, RequestTable, RequestFilters,
                         CommentThread, ActivityTimeline, FileUploader, StatCard, ChartCard,
                         AssignModal, StatusModal, RatingStars, ConfirmDialog, Pagination,
                         EmptyState, NotificationBell
  composables/           usePermissions, useToast, useDebounce
  utils/                 constants.js (status and priority labels, colours), formatDate.js
```

**Routes and guards**

| Path | Page | Roles |
| --- | --- | --- |
| /login, /register, /forgot-password, /reset-password/:token | Auth pages | Guest only |
| /dashboard | Dashboard (content depends on role) | All |
| /requests | Request list with tabs: My requests, Assigned to me, Department queue, All (tabs shown by role) | All |
| /requests/new | New request form | All |
| /requests/:id | Request detail | Per policy |
| /notifications | Notification list | All |
| /profile | Profile and password | All |
| /reports | Reports | Supervisor, Admin |
| /admin/users, /admin/departments, /admin/categories, /admin/locations | Master data | Admin |

The router guard reads `auth.user.role` from the Pinia store and redirects to `/login` or `/403`. `usePermissions().can('assign', request)` only decides what to show; the API policy is the real gate.

**Key screens**

- **New request:** type toggle (issue or service) → department-filtered category → location → title → description → priority (preselected from category) → drag-and-drop files with preview.
- **Request list:** ticket no, title, category, priority badge, status badge, SLA badge, assignee, created date. Filter bar on top, 20 rows per page, search debounced 300 ms.
- **Request detail:** header with ticket number and badges; left column with description, attachments and tabs (Comments, Activity); right column with department, location, requester, handler, due date and the action buttons.
- **Dashboard:** stat cards and charts per role (section 11).

**Action buttons on the detail page**

| Status | Requester | Handler (assigned) | Supervisor / Admin |
| --- | --- | --- | --- |
| pending | Edit, Cancel | none | Assign, Set priority, Reject |
| assigned | Cancel | Start work, Put on hold | Reassign, Set priority, Reject |
| in\_progress | none | Put on hold, Mark resolved (note required) | Reassign, Set priority |
| on\_hold | none | Resume | Reassign, Resume |
| resolved | Confirm closure, Reopen, Rate | none | none |
| closed, rejected, cancelled | Rate (closed only, if not yet rated) | none | none |

**Colour conventions** (kept in `utils/constants.js`)

| Group | Mapping |
| --- | --- |
| Status | pending grey, assigned blue, in\_progress indigo, on\_hold amber, resolved green, closed slate, rejected red, cancelled grey |
| Priority | low grey, medium blue, high orange, urgent red |
| SLA | on track green, due soon (under 25% of time left) amber, overdue red |

The notification bell polls `GET /notifications/unread-count` every 30 seconds; no websockets are needed in v1.

## 11. Notifications, dashboard and reports

**Notification events**

| Event | Who is notified | Channel |
| --- | --- | --- |
| Request created | Supervisors of the routed department | In-app, email |
| Request created | Requester (confirmation with ticket number) | In-app |
| Assigned or reassigned | Handler | In-app, email |
| Assigned | Requester | In-app |
| Status changed | Requester | In-app; email for on hold, resolved, rejected |
| New public comment | The other side (requester or assigned handler) | In-app, email |
| Resolved, awaiting confirmation | Requester | Email that mentions the 72-hour auto-close |
| Escalation level 1 | Department supervisor | In-app, email |
| Escalation level 2 | Admins | In-app, email |
| Auto-closed | Requester | In-app |

Internal notes never trigger a notification to the requester.

**Dashboard by role** (`GET /dashboard` returns the numbers; the front end draws them)

| Role | Stat cards | Charts |
| --- | --- | --- |
| Requester | Total, Open, Resolved, Waiting for my confirmation | Latest 5 requests |
| Handler | Assigned to me, In progress, Due today, Overdue | My workload by status (doughnut) |
| Supervisor | Unassigned, Open, Overdue, Average resolution hours | By status (doughnut), by category (bar), last 14 days (line) |
| Admin | Total, Open, Overdue, Active users, SLA compliance % | By department (bar), by status (doughnut), last 30 days (line) |

**Reports** (all take `from` and `to` dates; supervisors see their department only)

| Report | Definition | Display |
| --- | --- | --- |
| By status | Count of requests per status | Doughnut |
| By category | Count per category, top 10 | Horizontal bar |
| By department | Count and average resolution hours per department | Bar + table |
| SLA compliance | Resolved on or before `due_at` divided by all resolved, in % | Number + weekly line |
| Handler performance | Per handler: resolved count, average resolution hours, average rating | Table |

Average resolution hours = average of (`resolved_at` minus `created_at`). Build each report as one method in `ReportService` that returns plain arrays, using `selectRaw` and `groupBy`, so it is easy to test and to export to CSV.

## 12. Security and validation

**Controls**

| Area | Rule |
| --- | --- |
| Login | Sanctum cookie session; `EnsureUserIsActive` blocks deactivated accounts; limit 5 attempts per minute per email and IP; password at least 8 characters with a letter and a number |
| Registration | Accept only university email domains (set in `.env`); `university_id` unique; role is always forced to `requester` on the server, never read from the request |
| Authorization | A Policy on every action; every list goes through `ServiceRequest::visibleTo($user)`; never trust an ID sent by the browser |
| Mass assignment | Use `$fillable` and FormRequest rules; never pass `$request->all()` to `create()` |
| Uploads | `mimes:jpg,jpeg,png,pdf`, `max:5120`, at most 5 files; store on the private disk under a random name; download only through an authorised controller |
| XSS | Vue escapes output; never use `v-html` on user text |
| SQL injection | Eloquent and query builder only; any `selectRaw` uses bindings |
| CSRF and cookies | Sanctum CSRF cookie; in production use HTTPS and `SESSION_SECURE_COOKIE=true` |
| Privacy | Anonymous requests return a null requester to handlers; supervisors and admins still see it |
| Production | `APP_DEBUG=false`, `.env` never committed, daily database backup |

**Validation rules**

| Field or action | Rule |
| --- | --- |
| type | required, `issue` or `service` |
| category\_id | required, exists, active, and its `type` is the request type or `both` |
| location\_id | optional, exists |
| title | required, 5 to 150 characters |
| description | required, 10 to 3000 characters |
| priority | optional enum; defaults to the category's default priority |
| attachments | array, max 5; each jpg, jpeg, png or pdf, max 5 MB |
| Reject | `rejection_reason` required, at least 10 characters |
| Resolve | `resolution_note` required |
| Reopen | only the requester, only when `resolved_at` is within the last 7 days |
| Feedback | rating integer 1 to 5; once per request; only the requester; status resolved or closed |
| Status change | the new status must be in `allowedNext()` of the current one, else 422 |

## 13. Build roadmap

Seven phases over eight weeks for one or two developers; the MVP (submit, assign, resolve, close) works at the end of week 5, which leaves three weeks for SLA, dashboards and polish.

&#91;embedded content: build roadmap · 7 phases over 8 weeks\]

| Phase | Done when |
| --- | --- |
| 1. Project setup | `php artisan migrate --seed` builds every table and the seeded admin can log in from the Vue app |
| 2. Accounts and master data | Admin manages users, departments, categories and locations; role guards work in both the router and the API |
| 3. Submit and track | A requester submits a request with files and sees it, with its ticket number, in the list and detail page |
| 4. Workflow | Supervisor assigns, handler resolves, requester closes; every step shows in the timeline; transition and policy tests pass |
| 5. SLA and notifications | An overdue request escalates and notifies; assignment and status changes send in-app and email notifications |
| 6. Dashboards and reports | Every role sees its dashboard; report numbers match the seeded data |
| 7. Test, polish, document | UAT scenarios 1 to 10 pass; the documents in section 15 are written; demo data is loaded |

Write each phase's feature tests in the same week as the feature. If time runs short, drop the requirements marked C first, then S (section 3).

## 14. Testing plan

Backend: PHPUnit or Pest feature tests with `RefreshDatabase`. Frontend: manual user acceptance testing (UAT) with the scenarios below; add Vitest for `StatusBadge` and `usePermissions` if time allows.

**Automated tests**

| Test class | What it proves |
| --- | --- |
| AuthTest | Register always creates a requester; login works; a deactivated user is blocked; the login rate limit triggers |
| SubmitRequestTest | Ticket number is unique and well formed; department comes from the category; `due_at` equals created time plus SLA hours; files are stored; invalid input returns 422 |
| WorkflowTransitionTest | Every transition in `allowedNext()` succeeds; every other one returns 422; each change writes a `request_activities` row |
| PolicyTest | The permission matrix in section 2: requester sees only own, handler only assigned, supervisor only own department, admin all |
| SlaEscalationTest | Overdue request reaches level 1, then level 2 after 24 more hours; resolved requests are ignored; auto-close after 72 hours |
| ReportTest | Dashboard and report numbers equal the seeded data |

**UAT scenarios**

| # | Scenario | Expected result |
| --- | --- | --- |
| 1 | Student submits a fan issue with a photo | Ticket created, listed under My requests, department supervisor notified |
| 2 | Supervisor assigns it to a handler | Status assigned; handler sees it; requester notified |
| 3 | Handler starts work, puts on hold, resumes, resolves with a note | Timeline shows each step with time and user |
| 4 | Requester confirms and rates 5 stars | Status closed; rating appears in handler performance |
| 5 | Requester reopens within 7 days | Status back to in progress |
| 6 | A request passes `due_at` | Overdue badge; supervisor notified; admin notified 24 hours later |
| 7 | Requester opens another user's request URL | 403 page |
| 8 | Handler calls the assign endpoint | 403 |
| 9 | User uploads an .exe file | 422 with a clear message |
| 10 | Admin deactivates a user | User cannot log in; current session ends |

**Demo data.** `DemoDataSeeder` creates 1 admin, 2 supervisors, 4 handlers, 20 requesters and about 150 requests spread over all statuses and dates. Use it for screenshots, report screens and the final demo.

## 15. Deriving the other project documents

Every university document comes from a section above, so write them by copying and reformatting, not by inventing.

| Document | Take it from |
| --- | --- |
| SRS (Software Requirements Specification) | Sections 1 to 4 and the status flow in section 5 |
| Use case diagram and descriptions | Actors = the 4 roles (section 2); one use case per row of the FR table (section 3) |
| ERD | The Mermaid source below; relationships in 7.1 |
| Data dictionary | The column tables in 7.2, as they are |
| Class diagram | Models and services in section 9 |
| Flowchart / activity diagram | The status lifecycle in section 5; submit-request flow from FR-05 to FR-07 |
| Sequence diagrams (draw 3) | Submit request, assign and resolve, SLA escalation; use the endpoints in section 8 and the services in section 9 |
| DFD level 0 and 1 | Level 0: four roles and the system. Level 1 processes: Authenticate, Submit, Assign and work, Notify, Report; data stores = tables in section 7 |
| API documentation | Section 8; generate a browsable version with the Scribe package or export a Postman collection |
| UI wireframes | Key screens and the action-button table in section 10 |
| Test plan and test cases | Section 14 |
| Project plan / Gantt chart | Section 13 |
| User manual | Screens in section 10 with the UAT scenarios as step-by-step tasks |
| Presentation slides | Sections 1, 5 and 6, the ERD, three screenshots, test results |

Suggested tools: draw.io or Mermaid for diagrams, Figma for wireframes, Scribe for API docs, Laravel Pint for code style.

**ERD source** (paste into mermaid.live or the draw.io Mermaid import)

```mermaid
erDiagram
  DEPARTMENTS ||--o{ USERS : employs
  DEPARTMENTS ||--o{ CATEGORIES : owns
  DEPARTMENTS ||--o{ REQUESTS : handles
  CATEGORIES ||--o{ REQUESTS : classifies
  LOCATIONS ||--o{ LOCATIONS : contains
  LOCATIONS ||--o{ REQUESTS : "happens at"
  USERS ||--o{ REQUESTS : submits
  USERS ||--o{ REQUESTS : "works on"
  USERS ||--o{ REQUEST_COMMENTS : writes
  USERS ||--o{ REQUEST_ACTIVITIES : performs
  REQUESTS ||--o{ REQUEST_COMMENTS : has
  REQUESTS ||--o{ REQUEST_ATTACHMENTS : has
  REQUESTS ||--o{ REQUEST_ACTIVITIES : logs
  REQUESTS ||--o| REQUEST_FEEDBACK : receives
```
