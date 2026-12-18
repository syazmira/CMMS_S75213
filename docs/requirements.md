# Requirements and traceability

## Context

The system is a shipboard CMMS for the fictional training vessel **MV Northern
Resolute** (student ID S75213). It is a teaching artefact; every vessel, asset, plan,
reading and work order is synthetic.

The operational problem is that planned maintenance on a ship is easy to lose track of
when some tasks are due by calendar date and others by running hours, while completion
evidence, spare usage and approvals have to remain traceable for inspection.

## Actors

| Role | Responsibilities |
|---|---|
| Chief Engineer | Owns the maintenance programme: assets, plans, work allocation, returns, approvals, closure, stock receipt/correction, audit review. |
| Technician | Carries out assigned work: starts, submits with evidence, records meter readings, issues spares for work they may perform. |
| Viewer | Read-only oversight for the demonstration: plans, assets, work orders, stock, history. |
| Storekeeper | Owns the stores domain: receives stock, corrects stock with a mandatory reason, issues spares against any active work order, and reads maintenance data. Cannot touch the work-order lifecycle, edit plans or assets, record meter readings, or open the audit trail. *(Lecturer-approved Stage 1 scope change.)* |
| Maintenance Supervisor | Oversees execution: assigns and reassigns work orders in `open` and `in_progress` state to active Technicians only, and returns submitted work orders to `in_progress` with a mandatory reason. Cannot close work orders (Chief Engineer only), create or start/submit work, or manage assets, plans, stock, meter readings or audit records. *(Lecturer-approved Stage 2 scope change.)* |

There is no public registration. Five accounts are seeded.

## Functional requirements

| ID | Requirement |
|---|---|
| R1 | Users authenticate with email and password. A Viewer cannot perform any write action, including direct HTTP requests. |
| R2 | The Chief Engineer can create and edit assets and maintenance plans. Technicians and Viewers cannot. |
| R3 | A plan uses exactly one trigger type: calendar (`interval_days`), running hours (`interval_hours`), or dual (both). |
| R4 | Due status is computed from the stored baseline: threshold − 1 is not due, threshold is due, threshold + 1 is overdue. Calendar uses days; hours use 0.01 precision. |
| R5 | A dual plan is due when either trigger is reached, and is counted once in dashboard totals. |
| R6 | A missing calendar baseline or missing meter reading is reported as `incomplete`, never treated as zero. A reached calendar trigger still reports due/overdue on a dual plan while flagging the hours side incomplete. |
| R7 | A plan cannot be activated with a trigger baseline missing. The field error must identify the missing value. |
| R8 | Work orders follow `open → in_progress → submitted → closed`; the only backward edge is `submitted → in_progress` (return). Any other transition is rejected without changing state or baseline. |
| R9 | Only the Chief Engineer creates work orders and assigns them. Only the assigned Technician or the Chief Engineer starts/submits. Only the Chief Engineer returns or closes. |
| R10 | At most one active (`open`, `in_progress`, `submitted`) work order may exist per plan. The rule survives direct database writes. |
| R11 | Submission requires a completion date and completion evidence; running-hour plans also require completed hours. Submission does not change the plan baseline. |
| R12 | Closure applies the actual completion date, and actual completed hours where the trigger uses them, to the plan baseline. Repeating closure has no second effect and does not duplicate history. |
| R13 | A return requires a non-empty reason, preserves the previous submission and its reason, and returns the order to `in_progress`. |
| R14 | Stock can be issued against active work orders, received, or corrected. An issue cannot exceed available stock and no balance may become negative. Every movement records actor, quantity, type, time and reference. |
| R15 | Repeating the same stock issue with the same idempotency key does not deduct twice. |
| R16 | Meter readings are cumulative and are accepted only for assets with a running-hour meter; a decrease is rejected unless an authorised correction records a reason. Running-hour and dual-trigger maintenance plans require an asset with a running-hour meter; the meter capability cannot be removed while meter readings or running-hour/dual plans exist (calendar-only plans remain allowed). |
| R17 | Material actions (create, start, submit, return, close, baseline advance, stock movement, plan/asset update) write an audit event with actor, target, reason and change summary. Asset creation/update records before/after changed fields in the same transaction and writes no audit on denial or validation failure. Dashboard recent audit activity is visible only to the Chief Engineer. |
| R18 | The dashboard reconciles plan due states and work-order states with stored data. |
| R19 | Plans, work orders, spares, closed history and audit events can be exported as CSV. The audit export is Chief Engineer only. |
| R20 | Closed work orders and their completion evidence remain readable as history. |
| R21 | The release runs on PostgreSQL, with a separate `cmms_test` database for the automated suite, and is reproducible with Docker Compose. |
| R22 | Secrets (database password, demo password, tunnel token) are supplied by the environment and are not committed. |
| R23 | The Storekeeper can receive stock, correct stock with a mandatory reason and issue spares against any active work order. A Storekeeper cannot create, assign, start, submit, return or close work orders, edit plans or assets, record meter readings, or read the audit trail. Existing Chief Engineer, Technician and Viewer permissions are unchanged. *(Lecturer-approved scope change, Stage 1.)* |
| R24 | The Maintenance Supervisor can assign and reassign work orders only in `open` and `in_progress` state, and only to an **active** user whose role is Technician; inactive users and users with any other role are rejected. Assignment is validated, runs inside a transaction with row locks and writes an audit event. The Supervisor can return a `submitted` work order to `in_progress` with a mandatory reason and an audit event. The Supervisor cannot close work orders (closure stays Chief Engineer-only) and cannot create/start/submit work orders or manage assets, plans, stock, meter readings or audit records. The active-Technician assignee rule also applies when the Chief Engineer creates a work order assigned to a Technician. All other roles keep their existing permissions. *(Lecturer-approved scope change, Stage 2.)* |
| R25 | Every authenticated role can open a read-only in-app **Help & User Guide** at `/help` from the sidebar. It covers getting started, assets, maintenance plans, work orders, spares, meter readings, reports/history, the five roles and troubleshooting; every instruction, button, route, permission and error message matches the implemented application. All topics stay visible to all roles; the signed-in role's own actions are highlighted only. A client-side search filters topics. The page performs no writes, grants no permissions, requires no database tables and changes no business rules. |
| R26 | An inactive account cannot authenticate: login requires an active account and returns the generic credential error while existing rate limiting applies. When an account becomes inactive, any existing session is terminated on the next request and remember-me cookies for inactive accounts are rejected; rejected requests write no business records, while the existing session is invalidated and any existing remember token is rotated so old cookies are rejected. *(Release-hardening fix, BUG-05.)* |

## Non-functional requirements

- Server-side enforcement: hiding a control is not a permission check.
- Denied requests must leave no partial update.
- Timestamps are stored with timezone; the application timezone is
  `Asia/Kuala_Lumpur`.
- The interface is usable on a phone-width viewport for deck use.
- Validation errors are shown next to the relevant field.

## Assumptions

1. Interval semantics are "baseline + interval". A 30-day plan completed on 1 November
   is due on 1 December; a 250-hour plan last completed at 1200 hours is due at 1450.
2. Running hours are cumulative for the asset and come from the latest accepted meter
   reading. A meter replacement is an exceptional, explained correction.
3. One vessel is modelled. The schema keeps a vessel foreign key so the scope can grow
   without reshaping the data.
4. The plan baseline is updated only on approved closure, not on submission, so a
   returned job does not silently reset the schedule.
5. The fictional vessel and its data are acceptable for assessment; no real ship data
   is used.

## Traceability

| Requirement | Implementation | Verification |
|---|---|---|
| R1 | `Auth\LoginController`, `EnsureUserRole`, policies | `AuthenticationTest`, `AuthorizationTest` |
| R2 | `AssetController`, `MaintenancePlanController`, `role:chief_engineer` routes | `AuthorizationTest` |
| R3 | `TriggerType`, plan form request, DB check constraint | `DueCalculationTest` |
| R4 | `MaintenanceDueCalculator` | `DueCalculationTest::...boundaries...` (TC01–TC04) |
| R5 | `MaintenanceDueCalculator`, `DashboardMetrics` | `DueCalculationTest` dual tests (TC05, TC06) |
| R6 | `MaintenanceDueCalculator` incomplete flags | `DueCalculationTest` missing-reading tests |
| R7 | `MaintenancePlanRequest` required-if rules | `DueCalculationTest::test_dual_plan_activation...` (TC08) |
| R8 | `WorkOrderWorkflow::ensureState`, controller guards | `WorkOrderWorkflowTest` (TC14) |
| R9 | `WorkOrderPolicy`, route role middleware, service checks | `AuthorizationTest`, `WorkOrderWorkflowTest` (TC11–TC13) |
| R10 | Partial unique index + `lockForUpdate` + `QueryException` mapping | `WorkOrderWorkflowTest` duplicate tests (TC09) |
| R11 | `SubmitWorkOrderRequest`, `WorkOrderWorkflow::submit` | `WorkOrderWorkflowTest` (TC15) |
| R12 | `WorkOrderWorkflow::close` | `WorkOrderWorkflowTest` lifecycle + repeated closure (TC10) |
| R13 | `ReturnWorkOrderRequest`, `WorkOrderWorkflow::returnToProgress` | `WorkOrderWorkflowTest` (TC13) |
| R14 | `StockService`, stock policies, DB checks | `StockAndMeterTest` (TC16) |
| R15 | `spare_movements.idempotency_key` | `StockAndMeterTest` repeated issue |
| R16 | `StoreMeterReadingRequest`, `MeterReadingController`, `MaintenancePlanRequest`, `AssetController` | `StockAndMeterTest` (TC07), `MeterReadingAssetEligibilityTest`, `MaintenancePlanMeterEligibilityTest`, `AssetAuditTest` meter-capability cases |
| R17 | `AuditLogger`, `WorkOrderWorkflow`, `StockService`, `AssetController` (created/updated before/after), `DashboardController` (Chief-only recent activity) | `ReportingTest` audit export, `AssetAuditTest`, `AuthorizationTest` dashboard activity tests, feature assertions |
| R18 | `DashboardMetrics`, dashboard view | `ReportingTest` reconciliation |
| R19 | `ReportController` | `ReportingTest` |
| R20 | `history.index`, closed state retention | `WorkOrderWorkflowTest`, `ReportingTest` |
| R21 | Dockerfile, Compose, PostgreSQL migrations | Docker/PostgreSQL run, restart and backup/restore recorded in `docs/testing.md` |
| R22 | `.env.example`, env-based seed password | Review only; no secret in repository |
| R23 | `UserRole::Storekeeper`, `SpareItemPolicy`, `StockService`, `role:` routes, `MeterReadingPolicy`, `UserSeeder` | `StorekeeperAuthorizationTest`, `DemoUserSeederTest`, Stage 1 manual browser walkthrough evidence (`docs/evidence/stage1-storekeeper-2026-12-02.txt`) |
| R24 | `UserRole::Supervisor`, `WorkOrderPolicy::assign/returnToProgress`, `WorkOrderWorkflow::assign`, `AssignWorkOrderRequest`, `StoreWorkOrderRequest`, `MaintenancePlanController`, `users.is_active`, `role:` routes, `UserSeeder` | `SupervisorAuthorizationTest`, `WorkOrderCreationAssignmentTest`, `InactiveAccountTest`, `DemoUserSeederTest`, Stage 2 manual browser walkthrough evidence (`docs/evidence/stage2-supervisor-2026-12-03.txt`) |
| R25 | `HelpController`, `GET /help` route, `partials/navigation` Help link, `help/index` view, `help-section` component | `HelpPageTest`, Help manual browser walkthrough evidence (`docs/evidence/help-section-2026-12-03.txt`) |
| R26 | `LoginController`, `EnsureAccountIsActive`, `routes/web.php`, `bootstrap/app.php` (`active` middleware alias) | `InactiveAccountTest`, `AuthenticationTest` |
