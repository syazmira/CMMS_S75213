# 02 — Database and concurrency design

| Field | Value |
|---|---|
| Date | 2026-11-25 to 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free |
| Task | Guarantee one active work order per plan and prevent negative stock under concurrent requests. |

## Prompt excerpt

> Design the schema so two users cannot create two active work orders for the same plan,
> and so a stock issue can never take the balance below zero. Prefer database guarantees.

## Useful output excerpt

> Add a partial unique index on `work_orders (maintenance_plan_id)` where the state is
> active. Lock the plan row with `SELECT … FOR UPDATE` before the check, and map a unique
> violation to a domain message. For stock, lock the spare row, compare at decimal scale,
> write the ledger row and the new balance in one transaction, and add a `quantity >= 0`
> check.

## Student evaluation

The database-level index is stronger than an application check because it also covers a
direct insert or a race between two requests. The service-level pre-check improves the
message but is not the guarantee. The stock design was accepted with one addition: an
idempotency key on movements so a double-submitted form does not deduct twice.

## Accepted / rejected

- Accepted: partial unique index, `lockForUpdate`, `QueryException` mapping,
  `quantity >= 0`, `quantity_delta <> 0`, unique `idempotency_key`, one transaction per
  movement.
- Rejected: relying only on `exists()` in the controller; it passes sequential tests but
  loses a concurrent race.
- Rejected: recalculating stock from the ledger on every read; the stored balance plus a
  locked transaction is simpler and the ledger remains the audit source.

## File or commit reference

- `database/migrations/2026_11_25_155556_create_work_orders_table.php`
- `database/migrations/2026_11_25_155559_create_spare_items_table.php`
- `database/migrations/2026_11_25_155600_create_spare_movements_table.php`
- `app/Services/WorkOrderWorkflow.php`
- `app/Services/StockService.php`

## Verification

`WorkOrderWorkflowTest::test_database_rejects_a_second_active_work_order_for_the_same_plan`
and `test_second_active_order_is_rejected_by_the_service_with_a_clear_message` pass.
`StockAndMeterTest` covers successful issue, insufficient stock and repeated idempotent
issue. The same suite now also passes against PostgreSQL `cmms_test`, and the live
schema evidence shows the partial index and CHECK constraints; see record 05.
