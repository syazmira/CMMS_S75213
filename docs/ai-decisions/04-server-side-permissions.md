# 04 — Server-side permission enforcement

| Field | Value |
|---|---|
| Date | 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free |
| Task | Enforce the three-role matrix on every write, including direct HTTP requests. |

## Prompt excerpt

> Technician must not close a submitted order even by posting directly. Viewer must not
> update anything. Design the checks so the Blade interface is not the security boundary.

## Useful output excerpt

> Use route `role:` middleware for coarse grouping, policies for record-level rules
> (assigned technician, submitted state, Chief-only closure), and repeat the critical
> guard inside the service transaction so a future controller cannot bypass it. Denied
> requests should return 403 before any write, leaving state and baseline unchanged.

## Student evaluation

The layered approach was accepted. A suggestion to rely on `@can` in Blade and a single
`abort_unless` in each controller was rejected: it duplicates rules and still misses a
direct request or a future route. The service guard was kept because closure changes the
plan baseline, so the invariant must hold even if a controller is changed later.

## Accepted / rejected

- Accepted: `EnsureUserRole` middleware, `WorkOrderPolicy`, `AssetPolicy`,
  `MaintenancePlanPolicy`, `SpareItemPolicy`, service-level role and assignment checks.
- Rejected: hiding buttons as the only control; trusting the `assigned_to_id` from the
  form; checking only the work-order state without checking the actor.
- Extra: the close policy allows the Chief Engineer role and defers state validation to
  the workflow, so a direct Open → Closed request returns a clear error instead of a
  misleading 403.

## File or commit reference

- `app/Http/Middleware/EnsureUserRole.php`
- `app/Policies/WorkOrderPolicy.php`
- `app/Services/WorkOrderWorkflow.php`
- `routes/web.php`
- `tests/Feature/AuthorizationTest.php`
- `tests/Feature/WorkOrderWorkflowTest.php`

## Verification

Tests assert 403 for Viewer writes and for an unassigned technician, and assert that
stock, work-order state and history are unchanged afterwards. TC11–TC13 pass; the
recorded suite is green.
