# Design

## Architecture

One Laravel application serves server-rendered Blade views. There is no separate API,
SPA or front-end service. Business rules live in services so controllers, policies and
tests share the same behaviour.

```
Browser
  │  session cookie + CSRF
  ▼
Nginx (web container)
  ▼
PHP-FPM (app container) ── Laravel
  ├── Middleware: auth, role, verified CSRF
  ├── Controllers + Form Requests (validation)
  ├── Policies (authorisation)
  ├── Services
  │     ├── MaintenanceDueCalculator
  │     ├── WorkOrderWorkflow
  │     ├── StockService
  │     ├── DashboardMetrics
  │     └── AuditLogger
  ├── Eloquent models + enums
  └── PostgreSQL (private Compose network)
```

### Service responsibilities

| Service | Responsibility |
|---|---|
| `MaintenanceDueCalculator` | Pure read-side due computation for calendar, running-hour and dual plans. Returns a `MaintenanceDueResult` with status, thresholds, flags and reasons. |
| `WorkOrderWorkflow` | All state changes: open, start, submit, return, close. Locks rows, enforces transitions and roles, advances the baseline once, records history and audit events. |
| `StockService` | Issue, receive and correct stock inside a transaction with row locking. Prevents negative balances and honours idempotency keys. |
| `DashboardMetrics` | Reconciles plan due counts and work-order state counts. Each plan contributes to one due bucket only. |
| `AuditLogger` | Writes actor, action, target, reason and change summary. |

## Data model

```mermaid
erDiagram
    VESSELS ||--o{ ASSETS : has
    ASSETS ||--o{ MAINTENANCE_PLANS : has
    ASSETS ||--o{ METER_READINGS : records
    USERS ||--o{ METER_READINGS : records
    MAINTENANCE_PLANS ||--o{ WORK_ORDERS : generates
    WORK_ORDERS ||--o{ WORK_ORDER_SUBMISSIONS : has
    WORK_ORDERS ||--o{ WORK_ORDER_HISTORIES : has
    WORK_ORDERS ||--o{ SPARE_MOVEMENTS : consumes
    SPARE_ITEMS ||--o{ SPARE_MOVEMENTS : moves
    USERS ||--o{ WORK_ORDERS : creates
    USERS ||--o{ AUDIT_EVENTS : acts
```

### Tables and key constraints

| Table | Purpose | Notable constraints |
|---|---|---|
| `users` | Five roles + account status | `role CHECK IN ('chief_engineer','technician','viewer','storekeeper','supervisor')`, `is_active boolean NOT NULL DEFAULT true` |
| `vessels` | Ship identity | unique `code` |
| `assets` | Maintainable equipment | FK to vessel; enums as check constraints; index on vessel/subsystem |
| `maintenance_plans` | Schedule definition and baseline | trigger enum check; interval > 0; baseline shape check (see below) |
| `meter_readings` | Cumulative running hours | `reading_hours >= 0`; FK to asset and recorder |
| `work_orders` | Lifecycle record | state enum; one-active-per-plan partial unique index; submission check; closure check |
| `work_order_submissions` | Immutable per-submission evidence | completed hours >= 0; FK to work order |
| `work_order_histories` | State transitions with reason/metadata | FK to work order; JSON metadata |
| `spare_items` | Stock balance | `quantity >= 0`, `reorder_level >= 0` |
| `spare_movements` | Stock ledger | `quantity_delta <> 0`; type enum; unique `idempotency_key` |
| `audit_events` | Append-only audit | actor nullable for system actions; indexed target |

### Baseline shape constraint

A PostgreSQL check constraint prevents a plan from storing a baseline that does not
match its trigger:

- `calendar`: `interval_days` and `last_completed_on` set; hours columns null.
- `running_hours`: `interval_hours` and `last_completed_hours` set; date columns null.
- `dual`: all four set.

This is why a dual plan cannot be activated with a missing baseline even through a
direct database update; the application additionally returns a field-level error.

### One active work order per plan

```sql
CREATE UNIQUE INDEX work_orders_one_active_per_plan
    ON work_orders (maintenance_plan_id)
    WHERE state IN ('open', 'in_progress', 'submitted');
```

The service also takes `SELECT … FOR UPDATE` on the plan before creating an order. The
index is the last line of defence; the service converts a unique violation into the
domain message "This plan already has an active work order."

### No negative stock

`spare_items.quantity >= 0` is a database check, and `StockService` locks the row and
rejects an issue larger than the balance before writing. The ledger row and the balance
change in the same transaction.

## Due-state rules

| Situation | Status |
|---|---|
| Threshold not reached | `not_due` |
| Threshold reached on the day / hour | `due` |
| Past the threshold | `overdue` |
| Required baseline or reading absent | `incomplete` |

Dual plans combine the two sides with logical OR. If either side is overdue the result
is overdue; otherwise if either side is due the result is due. A reached calendar side
keeps its status even if the hours side cannot be evaluated, and the hours side is
flagged incomplete. Dashboard totals count each plan once.

## Dashboard visibility

The dashboard shows plan/work-order metrics and low-stock items to every authenticated
role. The **Recent activity** card is Chief Engineer-only: `DashboardController` queries
the latest 8 audit events only when the user is the Chief Engineer and passes an empty
collection otherwise; `dashboard.blade.php` renders the card only for that role. The
`/audit` page and audit CSV remain Chief Engineer-only. Covered by `AuthorizationTest`.

## Running-hour meter capability and audit

The `assets.has_running_hour_meter` flag controls where running-hour data may be used:

- Meter readings are accepted only for assets with the flag. `StoreMeterReadingRequest`
  validates `asset_id` with a `has_running_hour_meter = true` exists rule; the
  meter-reading form lists only metered assets. A meterless asset receives the field
  error `The selected asset does not have a running-hour meter.`
- Running-hour and dual-trigger plans require an asset with the meter.
  `MaintenancePlanRequest` rejects those triggers on meterless assets with the
  `asset_id` field error `Running-hour and dual-trigger plans require an asset with a
  running-hour meter.`; calendar plans remain valid on meterless assets.
- `AssetController::update` runs in a transaction with `lockForUpdate()`. Removing a
  previously set meter flag is rejected with the `has_running_hour_meter` field error
  when the asset has any meter readings or running-hour/dual plans; calendar-only plans
  remain removable.
- Asset creation and update write `asset.created` / `asset.updated` audit events in the
  same transaction. Updates record before/after values for changed fields only; denied
  or invalid requests write no audit event.

## Work-order lifecycle

```mermaid
stateDiagram-v2
    [*] --> open: Chief creates
    open --> in_progress: Assigned Technician or Chief starts
    in_progress --> submitted: Technician/Chief submits with evidence
    submitted --> in_progress: Chief returns with reason
    submitted --> closed: Chief approves
    closed --> [*]
```

Closure reads the stored submission values (`completed_on`, `completed_hours`) rather
than `now()`, updates the plan baseline, stamps the submission as closed and records
both an audit event and a history row. A second close request is rejected before any
write, so the baseline cannot advance twice.

## Permission matrix

| Action | Chief Engineer | Technician | Viewer | Storekeeper | Maintenance Supervisor |
|---|---|---|---|---|---|
| View dashboard, assets, plans, orders, spares, history | yes | yes | yes | yes | yes |
| Dashboard recent audit activity | yes | no | no | no | no |
| View audit trail / export audit CSV | yes | no | no | no | no |
| Create/edit assets and plans | yes | no | no | no | no |
| Create work orders | yes | no | no | no | no |
| Assign/reassign work order | yes | no | no | no | yes (open/in_progress, active Technicians only) |
| Start/submit assigned work order | yes | assigned only | no | no | no |
| Return work order (`submitted → in_progress`) | yes | no | no | no | yes (mandatory reason) |
| Close work order (advances baseline) | yes | no | no | no | no |
| Record meter reading | yes (metered assets only) | yes (metered assets only) | no | no | no |
| Issue spare | yes | any active order they may work on | no | any active work order | no |
| Receive/correct stock | yes | no | no | yes (correction requires a reason) | no |
| Export plans/orders/spares/history CSV | yes | yes | yes | yes | yes |

Enforcement is layered: route `role:` middleware, policy checks in controllers, and
service-level guards. A denied request produces 403 before any write. The Storekeeper
column is the lecturer-approved Stage 1 change (requirement R23) and the Maintenance
Supervisor column is the lecturer-approved Stage 2 change (requirement R24); the
Chief Engineer, Technician and Viewer columns are unchanged from the original
three-role design.

Work-order creation or assignment accepts only an active Technician as assignee;
inactive and other-role users are rejected with the `assigned_to_id` validation error
(or a `DomainException` at the service layer) and no rows are written. Meter readings
may be recorded only for assets with a running-hour meter, and meter-capability removal
follows the rules in **Running-hour meter capability and audit**.

## Timezone and formatting

- `APP_TIMEZONE=Asia/Kuala_Lumpur`; timestamps are written with timezone-aware columns
  (`timestampsTz`).
- Dates are compared as dates, not datetimes, so a threshold day is due for the whole
  day.
- Hours are decimal(12,2) and compared at scale 2.

## Request flow example: closing a work order

1. `POST /work-orders/{id}/close` passes `auth` and `role:chief_engineer`.
2. `WorkOrderPolicy::close` confirms the Chief Engineer role.
3. `WorkOrderWorkflow::close` opens a transaction and locks the work order.
4. State is checked (`submitted` only); completion data is re-validated.
5. The plan row is locked, the order is marked `closed`, the baseline is advanced from
   the stored completion values, and the latest open submission is stamped closed.
6. History and audit rows are written in the same transaction.
7. The user is redirected with a flash message; errors are returned as field errors.

## Request flow example: assigning a work order (Stage 2)

1. `PATCH /work-orders/{id}/assign` passes `auth` and `role:chief_engineer,supervisor`.
2. `WorkOrderPolicy::assign` confirms Chief Engineer or Maintenance Supervisor **and**
   that the order is `open` or `in_progress`.
3. `AssignWorkOrderRequest` validates that `assigned_to_id` is a real user.
4. `WorkOrderWorkflow::assign` opens a transaction and locks the work order row and
   the target user row.
5. Service guards re-check the actor role, the state, and that the target is an
   **active Technician**; anything else throws a `DomainException` with no write.
6. The assignee is updated and a `work_order.assigned` audit event (previous and new
   assignee) is written in the same transaction.
7. The user is redirected with a flash message; rejections come back as the
   `assigned_to_id` field error.

## Deliberate exclusions

- No Livewire/Inertia/Vue; Blade keeps the assignment focused on server-side rules.
- No in-app AI, QR codes or predictive maintenance.
- No public API; CSV is the export boundary.
- No multi-vessel tenancy beyond the vessel FK.

## Known limitations

- Docker/PostgreSQL execution and backup/restore are verified locally (see
  `docs/testing.md`).
- Browser evidence comes from manual/interactive browser walkthroughs on isolated
  databases (no automated Playwright test suite is committed). Records: Phase B
  `docs/evidence/phase-b-browser-2026-11-26.txt`, Stage 1 Storekeeper
  `docs/evidence/stage1-storekeeper-2026-12-02.txt`, Stage 2 Maintenance Supervisor
  `docs/evidence/stage2-supervisor-2026-12-03.txt` and Help
  `docs/evidence/help-section-2026-12-03.txt`. Release-hardening fixes were verified
  with PHPUnit and HTTP/header checks, not a new browser walkthrough.
- The public hostname and HTTPS deployment remain deferred pending lecturer
  confirmation.
