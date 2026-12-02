# 08 — Storekeeper role (lecturer-approved Stage 1)

**Date:** 2026-12-02
**Status:** Approved by the lecturer for Stage 1 only. Stage 2 (Maintenance
Supervisor) and all other proposed roles remain out of scope pending separate
approval.

## Context

The original application ships three roles (`chief_engineer`, `technician`,
`viewer`). The rubric's Part 2 asks for a role evaluation against an extended
roster. After review, the decision (D1) was to split the expansion into two
stages; the lecturer approved **Stage 1: a Storekeeper** that owns the stores
domain only.

## Decision

Add a fourth role, `storekeeper`, with these capabilities and nothing else:

| Area | Storekeeper |
|---|---|
| Receive stock | yes (Chief Engineer unchanged) |
| Correct stock | yes, mandatory `reason` (unchanged validation) |
| Issue spares | yes, against **any** active work order |
| Work-order lifecycle | denied (403 on create/start/submit/return/close) |
| Plans / assets | denied |
| Meter readings | denied — new `MeterReadingPolicy::create` (chief, technician) |
| Audit trail | denied (stays Chief-only, decision D2) |
| Read pages, CSV exports | yes |

Enforcement keeps the existing three layers: `role:` route middleware, policy
checks, and service-level guards in `StockService`. The Blade conditions that
previously hard-coded `isChiefEngineer()` / `isViewer()` were converted to
`@can('manage', $spareItem)` and `@can('create', MeterReading::class)` so the UI
follows capability rather than role identity.

## Migration

`2026_12_02_000000_expand_role_check_for_storekeeper.php` widens the PostgreSQL
`users_role_check` constraint from three to four values. It is guarded with
`DB::getDriverName() === 'pgsql'` because SQLite test runs never carried the
constraint. Verified on a scratch database: `storekeeper` inserts succeed, an
invalid role still fails the constraint.

## What was deliberately not changed

- `MaintenanceDueCalculator` and `WorkOrderWorkflow` are untouched; the
  work-order lifecycle and baseline rules are identical.
- Existing Chief Engineer, Technician and Viewer permissions are unchanged;
  technician/viewer stock denials are re-asserted by tests.
- No new modules, no Stage 2 supervisor behaviour, no extra roles.

## Consequences

- Test suite grows from 48 to 56 tests (248 assertions) on both SQLite and
  PostgreSQL; `DemoUserSeederTest` now expects four users.
- A fourth seeded account, `storekeeper@cmms.test`, shares
  `CMMS_DEMO_PASSWORD` with the other demo accounts. All four seeded accounts share
  `CMMS_DEMO_PASSWORD`; separate per-account credentials are recommended for any real
  deployment.
- The permission matrix in `docs/design.md` gained a Storekeeper column; other
  columns are unchanged.
