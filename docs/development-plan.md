# MNA4003 Ship CMMS — Development Plan

**Project:** AI Assisted Ship Computerized Maintenance Management System  
**Course:** MNA4003, Semester 1 2026/2027  
**Student ID:** S75213  
**Repository:** CMMS_S75213  
**Document status:** Planning — not yet approved for implementation  
**Date:** 25 November 2026

> This is the working plan. Implementation must not begin until the student approves it.
> The final project copy of this document is intended to live at `docs/development-plan.md` once the build phase begins.

---

## 1. Current Project State

The Laravel application already exists and must not be recreated or reinstalled.

### Verified environment

- Laravel **13.44.1**
- PHP **8.4.23**
- Laravel Boost **2.10.4**
- PHPUnit **12.5**
- Laravel Pint **1.32**
- Tailwind CSS **4**
- Vite **8**
- Node **24**
- Composer **2.11**
- SQLite currently configured as the default database
- Git repository initialised, remote configured, but **no commits yet**
- Docker, Docker Compose, `psql`, `pg_dump`, `pg_restore` and `cloudflared` are **not installed**
- PHP extensions `pdo_pgsql`, `pgsql` and `sqlite3` are available

### Current application contents

- One `/` route returning the Laravel welcome page
- One `User` model
- Framework migrations for `users`, `cache`, and `jobs` tables
- One test user in SQLite
- Example unit and feature tests only
- `AGENTS.md` and `CLAUDE.md` contain only the generated Laravel Boost guidelines
- `.agents/skills` and `.claude/skills` contain only stock Boost skills
- No CMMS domain models, authentication, roles, maintenance workflow, Docker setup, or deployment evidence

### Important preservation rules

- Do not create another Laravel application.
- Do not reinstall Laravel or Laravel Boost.
- Preserve the assignment PDFs, rubric and reference files unchanged.
- Preserve existing working configuration until a replacement has been verified.
- Do not commit real credentials, `.env` files, database dumps, or tunnel tokens.
- Keep the final database as PostgreSQL.
- Keep local execution reproducible with Docker and Docker Compose.

---

## 2. Assignment Scope Extracted from the Manual and Rubric

### Required starting scope

- One fictional vessel
- Ten assets across at least three ship systems
- Eight maintenance plans:
  - Three calendar plans
  - Three running-hour plans
  - Two dual-trigger plans
- Six seed work orders across useful lifecycle states
- Six spare items, including stock and shortage examples
- Three roles:
  - Chief Engineer
  - Technician
  - Viewer
- PostgreSQL as the required persistent database
- Docker for at least local execution
- Cloudflare Tunnel for the recommended deployment path
- An authorised hostname containing the student ID
- One reusable AI skill
- Two bounded AI roles
- One documented read-only MCP workflow or approved fallback
- Six substantive, honest AI decision records

### Required work-order lifecycle

```
Open → In progress → Submitted → Closed
                ↑          |
                └─ Return ─┘
```

- Open → In progress: assigned Technician or authorised Chief Engineer
- In progress → Submitted: assigned Technician or authorised Chief Engineer
- Submitted → In progress: Chief Engineer, with a required reason
- Submitted → Closed: Chief Engineer, with atomic baseline advancement
- Closed orders remain as history

### Required due rules

```
calendar_due_date = last_completion_date + interval_days
hours_due_at      = last_completion_hours + interval_hours
calendar_due      = today >= calendar_due_date
hours_due         = current_hours >= hours_due_at
dual_due          = calendar_due OR hours_due
```

- Equality means **Due**
- After a threshold has been exceeded, the status is **Overdue**
- Dual plans are due when either trigger is reached, not both
- The causing trigger must be shown
- Missing meter readings must produce an incomplete check and warning
- Plan baselines must not change on opening or submission
- Baselines advance only on Chief Engineer closure, using actual completion date and hours
- Approval timestamps are audit fields and must not determine the next due date

### Required integrity behaviour

- One active work order per plan, enforced at database level, including concurrent requests
- Closure, baseline update, status history and audit record in one transaction
- Repeated closure must not apply the baseline twice
- Stock issues must be traceable, reject insufficient stock, and never allow a negative balance
- Closed work orders and evidence must be retained
- Meter readings must reject unexplained cumulative decreases
- All role restrictions must be enforced on the server, not only in the interface

### Required evidence areas

- Requirements and maritime relevance
- PostgreSQL schema and data integrity
- Core maintenance workflow
- AI workflow and development judgement
- Docker and Cloudflare deployment/reproducibility
- Security and robustness
- Testing and verification
- Usability and documentation
- Individual demonstration

---

## 3. Rubric Gap Assessment

| Rubric area | Current state | Required work |
|---|---|---|
| C1 Requirements and maritime relevance | Nothing documented | Define vessel, roles, requirements, assumptions and traceability |
| C2 Database design and data integrity | SQLite starter tables only | Full PostgreSQL schema, constraints, migrations, seed data |
| C3 Core maintenance functions | None | Plans, due engine, lifecycle, approval, baselines, spares, dashboard, exports |
| C4 AI workflow | Stock Boost skills only | Custom skill, two bounded agents, read-only MCP evidence, six records |
| C5 Deployment and reproducibility | No Docker or deployment | Dockerfile, Compose, PostgreSQL, Cloudflare Tunnel, HTTPS, student hostname |
| C6 Security and robustness | Starter only | Authentication, policies, validation, audit, secret handling |
| C7 Testing and verification | Two example tests | At least 15 of the 20 assignment test cases, boundary/invalid/permission coverage, recovery evidence |
| C8 Usability and documentation | Laravel README | Responsive UI, validation feedback, project README and user guide |
| C9 Individual demonstration | Nothing prepared | Demo script and requirement-to-code-to-test traceability |

---

## 4. Proposed Architecture

Use one Laravel application. Do not introduce separate frontend or backend services. Avoid optional AI-in-application features until the mandatory workflow is complete.

### Application structure

```
app/
├── Enums/
│   ├── UserRole.php
│   ├── TriggerType.php
│   ├── WorkOrderState.php
│   ├── DueStatus.php
│   ├── Criticality.php
│   ├── ServiceStatus.php
│   └── SpareMovementType.php
├── Models/
│   ├── Vessel.php
│   ├── Asset.php
│   ├── MaintenancePlan.php
│   ├── MeterReading.php
│   ├── WorkOrder.php
│   ├── WorkOrderSubmission.php
│   ├── WorkOrderHistory.php
│   ├── SpareItem.php
│   ├── SpareMovement.php
│   └── AuditEvent.php
├── Data/
│   └── MaintenanceDueResult.php
├── Services/
│   ├── MaintenanceDueCalculator.php
│   ├── WorkOrderWorkflow.php
│   ├── StockService.php
│   ├── AuditLogger.php
│   └── DashboardMetrics.php
├── Policies/
│   ├── WorkOrderPolicy.php
│   ├── MaintenancePlanPolicy.php
│   ├── AssetPolicy.php
│   └── SpareItemPolicy.php
├── Http/
│   ├── Controllers/
│   ├── Requests/
│   └── Middleware/
└── Providers/
```

### Frontend approach

- Blade templates
- Tailwind CSS 4
- No Livewire, Inertia, Vue, or React
- Small amount of vanilla JavaScript only where necessary
- Responsive layouts with accessible labels and validation feedback

This keeps the system small enough to explain during the individual demonstration.

### Authentication approach

Use Laravel's built-in session authentication without adding a starter kit or unnecessary dependency.

- Login and logout controller
- No public registration
- Three seeded demonstration accounts
- Password hashing handled by Laravel
- Session regeneration after login
- Login rate limiting
- CSRF protection on all state-changing forms
- Role checks on every write route and action

---

## 5. PostgreSQL Data Model

### Entities

| Table | Purpose and important fields |
|---|---|
| `users` | Name, unique email, password, role enum |
| `vessels` | Unique code, name, description |
| `assets` | Unique code, vessel FK, name, subsystem, location, criticality, service status, running-hour capability |
| `maintenance_plans` | Asset FK, task, trigger type, intervals, last completion date/hours, source label, active flag |
| `meter_readings` | Asset FK, cumulative hours, recorded timestamp, recording user, note |
| `work_orders` | Plan FK, state, assignee, creator, start/submission/return/closure fields, actual completion date/hours, evidence |
| `work_order_submissions` | One record per submission; preserves earlier submission after a return |
| `work_order_histories` | State changes, actor, reason, timestamp, metadata |
| `spare_items` | Unique code, description, unit, current quantity, reorder level |
| `spare_movements` | Spare FK, optional work-order FK, signed quantity, movement type, actor, timestamp, note |
| `audit_events` | Actor, action, record type/ID, reason, JSON change data, timestamp |

### Key constraints

- Unique vessel, asset, spare and user codes/emails
- Positive calendar-day and running-hour intervals
- Trigger-specific baseline requirements:
  - Calendar plans require days and last completion date
  - Hours plans require hours and last completion hours
  - Dual plans require both baselines
- Required work-order completion fields for Submitted and Closed states
- Required approval fields for Closed orders
- Non-negative stock quantity and reorder level
- Non-zero spare movement quantity
- Non-negative meter readings
- Restricted enum values for roles, trigger types, states, criticality and service status
- **Partial unique index** on `maintenance_plan_id` for `open`, `in_progress` and `submitted` work orders
- Foreign keys configured to preserve history
- PostgreSQL check constraints added with raw DDL where Laravel's schema builder is insufficient

### Numeric and time handling

- Hours and stock quantities: `numeric(12,2)`
- Hours comparisons: decimal-string comparison or `bccomp`, not floating point
- Application timezone: `Asia/Kuala_Lumpur`
- Calendar due dates: plain `date` interpreted in the application timezone
- Timestamps: timezone-aware database columns
- Actual completion values kept separate from submission and approval timestamps

---

## 6. Maintenance Due Engine

Create one service, `MaintenanceDueCalculator`, and reuse it in the dashboard, plan list, reports and tests.

### Result object

`MaintenanceDueResult` should expose:

- Overall status: `not_due`, `due`, `overdue`, or `incomplete`
- Calendar due date
- Hours due threshold
- Current hours
- Calendar due flag
- Hours due flag
- Trigger description
- Missing-meter warning
- Whether the hours check is incomplete

### Calendar status

- Today before due date: Not due
- Today equal to due date: Due
- Today after due date: Overdue

### Running-hour status

- Current hours below threshold: Not due
- Current hours equal to threshold: Due
- Current hours above threshold: Overdue
- No current reading: Incomplete

### Dual status

- Either trigger due means the plan is due
- Either trigger overdue means the plan is overdue
- Do not require both triggers
- Preserve a known calendar status when the meter reading is missing
- Show the trigger that caused the result
- Count a dual plan only once on the dashboard

### Baseline update

Only Chief Engineer closure may update the plan baseline:

```
new last_completed_on   = actual completion date
new last_completed_hours = actual completion hours (where applicable)
```

This is done inside the same transaction as closure, status history and audit recording.

---

## 7. Work-Order Workflow

Implement a `WorkOrderWorkflow` service. Every transition uses a transaction and row lock.

| Transition | Permitted actor | Required behaviour |
|---|---|---|
| Open → In progress | Assigned Technician or Chief Engineer | Record starter and start time |
| In progress → Submitted | Assigned Technician or Chief Engineer | Validate completion date, hours, evidence; create submission record |
| Submitted → In progress | Chief Engineer | Require reason; preserve previous submission |
| Submitted → Closed | Chief Engineer | Revalidate; close; advance plan baseline atomically |
| Invalid transition | Any role | Reject with clear error; change nothing |

### Closing rules

1. Lock the work order row.
2. Confirm it is still Submitted.
3. Validate completion data again.
4. Set state to Closed.
5. Write submission closure fields.
6. Update the plan baseline from actual completion values.
7. Write history and audit events.
8. Commit once.

A repeated close request must detect the already-closed state and make no further changes.

### Duplicate prevention

- Database partial unique index prevents two active orders for one plan.
- Application catches PostgreSQL unique violation `23505` and reports a clear message.
- A feature test must inspect the stored rows, not only the interface response.

### Spare handling

- Stock is deducted when a spare movement is recorded.
- Spare row is locked during the transaction.
- Insufficient stock is rejected.
- Repeated issue requests must not deduct twice.
- Corrections are separate audited movements.
- Closed work orders are retained.

---

## 8. Roles and Security

| Capability | Chief Engineer | Technician | Viewer |
|---|---|---|---|
| View dashboard, assets, plans and history | Yes | Yes | Yes |
| Manage assets and plans | Yes | No | No |
| Assign work orders | Yes | No | No |
| View work orders | All | Assigned | All, read-only |
| Start and submit work | Yes | Assigned only | No |
| Return work | Yes | No | No |
| Close work | Yes | No | No |
| Record spare usage | Yes | Assigned active work orders | No |
| Manage stock receipts and corrections | Yes | No | No |
| Export reports | Yes | Yes | Yes |

### Enforcement

- Route middleware denies whole role groups.
- Policies enforce object-level and action-level rules.
- Controllers and services call authorisation checks.
- Interface hiding is supplementary only.
- Direct requests from Viewer or Technician must be tested and must leave the database unchanged.

### Additional controls

- Login rate limiting
- Session regeneration and invalidation
- CSRF protection
- Form Request validation
- Mass-assignment protection
- Generic production error responses
- Trusted proxy configuration for Cloudflare
- Secure cookies under HTTPS
- Secrets excluded from source control
- Audit trail records actor, action, record, time and reason without passwords or tokens

---

## 9. User Interface Plan

Build the interface in vertical slices:

1. Login page
2. Authenticated layout with role-aware navigation
3. Dashboard
   - Due now
   - Overdue
   - Incomplete checks
   - Open work orders by state
   - Low-stock items
   - Due list with trigger reason
4. Asset list and detail
5. Maintenance-plan list, detail, create and edit
6. Meter-reading entry
7. Work-order list and detail
8. Work-order transition actions
9. Spare list, movement history and issue form
10. Closed-order history and audit history
11. CSV exports that preserve active filters

Requirements:

- Responsive at mobile and desktop sizes
- Clear validation errors and old-input handling
- Accessible labels and focus states
- Readable tables with horizontal scrolling on small screens
- Empty states and confirmation messages
- No optional AI assistant inside the application at this stage

---

## 10. Seed Data Plan

Seed the required dataset:

- One fictional training vessel
- Ten assets across propulsion, transmission, electrical, bilge, fire, steering, cooling and compressed air
- Eight maintenance plans:
  - Three calendar
  - Three running-hour
  - Two dual-trigger
- Six work orders across Open, In progress, Submitted and Closed
- No plan with more than one active work order
- Six spare items with at least one low-stock and one shortage example
- Three demonstration accounts: Chief Engineer, Technician, Viewer
- Meter readings for hours and dual assets, with one deliberate missing reading to demonstrate the incomplete state

All intervals and records are synthetic teaching data and must be labelled accordingly.

Passwords must come from an environment variable such as `CMMS_DEMO_PASSWORD`, not from committed source. Real credentials must be provided to the lecturer through the approved private channel.

---

## 11. PostgreSQL Migration Plan

The current SQLite database contains only framework tables and one test user. It is safe to rebuild.

### Transition steps

1. Commit the current skeleton as the recoverable baseline.
2. Copy `database/database.sqlite` to an ignored backup location and record a checksum.
3. Update `.env.example` for PostgreSQL and set `APP_TIMEZONE=Asia/Kuala_Lumpur`.
4. Change the configuration fallback from SQLite to PostgreSQL.
5. Add Docker and Compose, start PostgreSQL, and verify connectivity.
6. Run migrations and seeders in the container.
7. Inspect the PostgreSQL schema and seed rows through Boost read-only tools.
8. Switch the local `.env` only after PostgreSQL is verified.
9. Update `phpunit.xml` to use a separate PostgreSQL test database, `cmms_test`.
10. Run the complete test suite against PostgreSQL.
11. Verify persistence across a container restart.
12. Run a backup and restore test into a separate database.

Do not delete the SQLite file without explicit approval. Do not import SQLite data because there is no domain data to preserve.

---

## 12. Docker and Compose Plan

Docker is not installed. Environment setup is therefore a required first task.

### Proposed services

| Service | Purpose |
|---|---|
| `web` | Nginx, serves the Laravel public directory |
| `app` | PHP 8.4 FPM with `pdo_pgsql` |
| `db` | PostgreSQL 18 with a persistent volume and health check |
| `tunnel` | Optional Cloudflare Tunnel service, opt-in profile |

### Requirements

- Multi-stage Dockerfile:
  - Composer dependency stage
  - Vite asset build stage
  - Runtime stage
- Nginx configuration with `public/` as document root
- PostgreSQL named volume
- Health check using `pg_isready`
- Application health endpoint `/up`
- `depends_on: condition: service_healthy`
- Entrypoint that runs migrations; seeding is explicit
- `.dockerignore` excludes `.env`, `vendor`, `node_modules`, build output and backups
- Commit `package-lock.json` for reproducible frontend builds
- Separate `cmms_test` database created for tests
- Backup and restore scripts using `pg_dump` and `pg_restore` inside the database container
- Tunnel token supplied outside the repository

### Acceptance gate

- `docker compose config --quiet` passes
- `docker compose up --build -d` starts healthy services
- `php artisan db:show` reports PostgreSQL
- `/up` returns HTTP 200
- `migrate:fresh --seed` succeeds from a clean volume
- Data survives a restart
- A documented backup restores successfully into a separate database

---

## 13. Cloudflare, Hosting and Domain — Deferred

These items are intentionally unresolved and must not be purchased or configured yet.

### Unresolved requirements

- Final hostname and domain: **not decided**
- Domain ownership and DNS control: **not decided**
- Always-on origin host: **not decided**
- Cloudflare account access: **not decided**
- Lecturer-specific hosting constraints: **not confirmed**
- Whether a lecturer-managed subdomain will be provided: **not confirmed**

### Later deployment approach

Once confirmed:

- Use an always-on host running Docker Compose.
- Publish the web service through Cloudflare Tunnel.
- Use HTTPS only.
- Use a hostname containing student ID `S75213`.
- Keep PostgreSQL on the private network.
- Configure trusted proxies and secure cookies.
- Verify login, a permitted action and a denied action from a second device or network.
- Record the public URL, final commit and deployment date.
- Keep tunnel tokens and database credentials outside source control.
- Document persistence, recovery and the difference between local and hosted architecture.

No domain, DNS, hosting or Cloudflare resources will be created during the current phase.

---

## 14. AI Workflow Evidence Plan

### Project instruction files

Append project-specific guidance to `AGENTS.md` and `CLAUDE.md`, preserving the existing Boost sections:

- Fictional vessel CMMS purpose
- PostgreSQL and migration rules
- Docker, migration, seed and test commands
- Role and lifecycle rules
- Synthetic data and secret-handling rules
- Verification and review expectations

### Custom reusable skill

Create `.agents/skills/cmms-schedule-review/SKILL.md` and mirror it under `.claude/skills/` if required by the harness.

The skill will review:

- Calendar, hours and dual OR rules
- Equality and overdue boundaries
- Missing baselines and missing readings
- Completion baseline updates
- Expected versus observed behaviour
- Required focused tests

### Two bounded agent roles

Document and configure:

- **Builder** — limited to a selected feature and its tests; cannot deploy or change accounts.
- **Reviewer** — read-only; checks requirements, boundary cases and test evidence.

The actual role definitions, permissions and use will be recorded.

### Read-only MCP

Use Laravel Boost's read-only `database-schema` and `database-query` tools as the primary documented MCP workflow.

Do not claim a server is read-only unless the tools actually used are read-only. Add the official Cloudflare documentation MCP only if useful and available.

### Six AI decision records

Create six focused records under `docs/ai-decisions/`:

1. Requirements and scope
2. Database and concurrency design
3. Scheduling boundary correction
4. Server-side permission enforcement
5. Docker/PostgreSQL readiness or persistence issue
6. Testing, recovery, or a rejected AI suggestion

Each record must contain:

- Date
- Tool and model
- Task
- Relevant prompt excerpt
- Useful output excerpt
- Student evaluation
- Accepted or rejected changes
- File or commit reference
- Verification result

Records must be written during the work, not fabricated at the end.

---

## 15. Testing Plan

### Unit tests

`MaintenanceDueCalculator`:

- Calendar 30 November: not due
- Calendar 1 December: due
- Calendar 2 December: overdue
- Hours 1449: not due
- Hours 1450: due
- Hours 1451: overdue
- Dual date-only due
- Dual hours-only due
- Dual both triggers reached
- Equality boundaries
- Missing baseline rejection
- Missing meter reading warning
- Timezone behaviour
- Baseline update from actual completion values

### Feature tests

- Authentication and login rate limiting
- Role permissions for every write route
- Direct Viewer and Technician requests
- Valid and invalid work-order transitions
- Submission without completion details
- Return without reason
- Return preserving previous submission
- Duplicate active order prevention
- Repeated closure idempotency
- Successful stock issue
- Insufficient stock rejection
- Repeated stock issue
- Meter reading decrease rejection
- Audit event creation
- Dashboard reconciliation, including overdue and dual plans
- CSV export matching filtered results

### Assignment test mapping

Map tests to TC01–TC20 in `docs/testing.md`. Aim for all 20, with at least 15 automated. Persistence, clean-checkout installation, backup restore and second-device HTTPS remain documented manual checks where automation is not practical.

### Browser verification

After implementation, use Playwright MCP to verify:

- Login as each role
- Chief Engineer creates and assigns work
- Technician starts and submits
- Chief Engineer returns with reason
- Technician resubmits
- Chief Engineer closes
- Plan baseline and dashboard update
- Viewer direct actions denied
- Mobile layout and validation feedback

Capture evidence under `docs/evidence/`.

---

## 16. Documentation Deliverables

- `README.md` — project purpose, setup, Docker, migrations, seed, tests, accounts, backup, deployment, limitations
- `docs/requirements.md` — vessel, roles, testable requirements and traceability
- `docs/design.md` — architecture, ER diagram, constraints and workflow
- `docs/testing.md` — TC01–TC20 expected/observed results and evidence
- `docs/deployment.md` — Docker, PostgreSQL, Cloudflare, HTTPS and recovery
- `docs/ai-evidence.md` and `docs/ai-decisions/01–07.md`
- `docs/user-guide.md` — role-based task instructions
- `docs/demo-script.md` — 6 + 6 + 3 minute demonstration plan
- Final report outline and evidence appendix

Assignment PDFs, the rubric and duplicate reference files must remain untouched.

---

## 17. Six Confirmed Decisions

1. **Docker is required.** Docker and Docker Compose installation and configuration are an explicit environment setup task. Docker is not currently installed.
2. **PostgreSQL is the primary database.** A separate `cmms_test` database will be used for automated tests.
3. **Student ID is S75213.** The final domain or hostname is not assumed and remains unresolved.
4. **Hosting and Cloudflare are deferred.** No domain, hosting, DNS or Cloudflare resources will be purchased or configured until the lecturer's requirements are confirmed.
5. **Authentication uses Laravel's built-in approach.** No unnecessary additional authentication dependency or starter kit will be added.
6. **Mandatory scope first.** Optional features are excluded or deferred until the required workflow, testing and deployment evidence are complete.

---

## 18. Development Roadmap

| Phase | Work | Acceptance gate |
|---|---|---|
| 0 | Baseline commit, SQLite backup, confirm environment | Recoverable starting point |
| 1 | Install Docker and Compose; add Dockerfile, Compose, PostgreSQL, health checks and backup scripts | PostgreSQL reachable; clean migration and seed work |
| 2 | Enums, schema, models, factories, seeders and constraints | 1 vessel, 10 assets, 8 plans, 6 work orders, 6 spares; integrity proven |
| 3 | Authentication, roles, policies, layout and navigation | Three logins; Viewer writes denied server-side |
| 4 | Due calculator, assets, plans and meter readings | Calendar, hours and dual boundary tests pass |
| 5 | Work orders, submissions, returns, closure, spares and audit | Full lifecycle and stock tests pass |
| 6 | Dashboard, history, filters and CSV exports | Dashboard reconciles; exports match filters |
| 7 | Full test matrix, permission, invalid-input, persistence, backup restore and clean-checkout checks | Required TC coverage green; restore verified |
| 8 | Cloudflare Tunnel, HTTPS, student hostname and second-device verification — **only after lecturer confirmation** | Public URL and role behaviour verified |
| 9 | AI evidence, README, user guide, report and demo rehearsal | Release frozen; evidence complete |

Pint will be run on changed PHP files at each phase. Meaningful commits will be made after review rather than one final bulk commit.

---

## 19. Risks and Open Items

| Risk / open item | Impact | Planned response |
|---|---|---|
| Docker not installed | Cannot verify PostgreSQL or Compose locally | Install Docker and Compose as Phase 1 setup |
| Final domain and hostname unresolved | Cannot complete public deployment evidence | Defer until lecturer confirms; document local release meanwhile |
| Hosting and Cloudflare access unresolved | Cannot publish HTTPS release | Defer Phase 8; keep deployment instructions ready |
| PostgreSQL-only constraints | SQLite tests would not prove integrity | Run tests against `cmms_test` PostgreSQL database |
| No commits yet | Changes are not recoverable through git history | Make a baseline commit before implementation |
| Optional feature creep | Risks incomplete mandatory workflow | Freeze scope after required features are stable |
| Backup restore only tested manually | Recovery evidence could be weak | Use a documented, repeatable `pg_dump`/`pg_restore` procedure and record results |
| Real credentials in repository | Security and rubric failure | Keep `.env`, dumps and tunnel tokens ignored; use placeholders |

---

## 20. Approval Status

**Implementation has not started.**

This plan requires explicit approval before major project changes begin. The immediate next steps after approval are:

1. Create the baseline commit.
2. Back up and checksum the current SQLite database.
3. Install Docker and Docker Compose.
4. Add the Docker/PostgreSQL environment.
5. Verify a clean migration and seed before any domain feature work.
