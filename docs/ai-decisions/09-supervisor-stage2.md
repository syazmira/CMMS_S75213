# 09 — Maintenance Supervisor role (lecturer-approved Stage 2)

**Date:** 2026-12-03
**Status:** Approved by the lecturer for Stage 2. Implemented after Stage 1
(`08-storekeeper-stage1.md`) was reviewed and accepted. No further roles are
approved; Part 2's remaining proposed roles stay out of scope.

## Context

Stage 1 added the Storekeeper. The lecturer then approved Stage 2: a Maintenance
Supervisor that shares the Chief Engineer's *oversight* duties (assignment and
returns) without ever touching closure, the baseline, or the stores domain.

## Decision

Add a fifth role, `supervisor` (`Maintenance Supervisor`), with exactly these
capabilities:

| Area | Supervisor |
|---|---|
| Assign / reassign work order | yes — only in `open` or `in_progress` state, only to an **active Technician** |
| Return `submitted → in_progress` | yes — mandatory reason, audited |
| Close work order | **no** — closure and baseline advancement stay Chief Engineer-only |
| Create / start / submit work | no |
| Assets, plans, stock, meter readings, audit | no |
| Read pages, CSV exports | yes |

## Enforcement (three layers, unchanged pattern)

1. **Middleware** — `role:chief_engineer,supervisor` on `work-orders.assign` and
   `work-orders.return`; every other write route keeps its original roles.
2. **Policy** — `WorkOrderPolicy::assign` (role + `open|in_progress` state) and
   `WorkOrderPolicy::returnToProgress` widened to Chief + Supervisor;
   `WorkOrderPolicy::close` remains Chief-only; `work()` now returns `false`
   for Supervisor and Storekeeper instead of an unhandled match.
3. **Service** — `WorkOrderWorkflow::assign` runs in `DB::transaction`, locks the
   work-order row *and* the target user row (`lockForUpdate`), re-checks the actor
   role, state, target role and `is_active`, then updates and writes a
   `work_order.assigned` audit event with previous/new assignee.
   `returnToProgress` now uses `ensureCanReturn` (Chief or Supervisor);
   `close` keeps `ensureChiefEngineer`.

## New account-status column

The requirement "reject inactive users" needed a status flag: migration
`2026_12_03_000000_add_supervisor_role_and_user_status.php` adds
`users.is_active boolean NOT NULL DEFAULT true` (both drivers) and widens the
PostgreSQL `users_role_check` constraint to five values (pgsql-guarded, reversible).
All seeded accounts are active. The column currently gates assignment only;
blocking login for inactive accounts is a possible follow-up, not implemented here.

## UI follows capability, not role identity

- The assignment form is wrapped in `@can('assign', $workOrder)` and lists only
  active Technicians (the server re-validates regardless).
- The return form already used `@can('returnToProgress')`, so it appears for the
  Supervisor automatically; the close form keeps `@can('close')` (Chief-only).
- Stage 1 left two spare-issue blocks on `isViewer()` gates; the Supervisor would
  have seen a form its POST could not use. Both are now capability-based:
  `@can('issue', [$availableSpares->first(), $workOrder])` on the work-order page
  and `@unless (isViewer() || isSupervisor())` on the spare page (the single-argument
  `@can('issue', [$spare])` form would hide the block from Technicians because of
  the policy's null-work-order branch — documented in decision 08).

## What was deliberately not changed

- `MaintenanceDueCalculator`, closure idempotency, the one-active-work-order
  partial unique index, and submission/baseline rules are untouched.
- Chief Engineer, Technician, Viewer and Storekeeper permissions are unchanged;
  `SupervisorAuthorizationTest` re-asserts their denials.
- No User Management or Safety Records module; no extra roles.

## Consequences

- Test suite grows from 56 to 70 tests (329 assertions) on SQLite and PostgreSQL;
  `DemoUserSeederTest` expects five users.
- A fifth seeded account, `supervisor@cmms.test`, shares `CMMS_DEMO_PASSWORD` with
  the other demo accounts. All five seeded accounts share `CMMS_DEMO_PASSWORD`;
  separate per-account credentials are recommended for any real deployment.
- `docs/development-plan.md` remains unedited (original approved scope).

## Later correction — 2026-12-19 (BUG-05)

The Stage 2 statement above that blocking login for inactive accounts was "a
possible follow-up, not implemented here" described the scope at that time. It was
subsequently implemented under BUG-05:

- `LoginController` now requires `users.is_active = true` when attempting login and
  returns the generic credential error; existing login rate limiting still applies.
- `EnsureAccountIsActive` (registered as the `active` middleware alias in
  `bootstrap/app.php` and applied to the authenticated route group in
  `routes/web.php`) terminates existing sessions for accounts made inactive and
  invalidates sessions and remember tokens on the next request.
- `InactiveAccountTest` covers all roles, active-account regression, rate limiting,
  session termination, remember-me rejection and no-business-record behaviour
  (session invalidated and existing remember token rotated on logout).

The historical Stage 2 content above is otherwise unchanged.
