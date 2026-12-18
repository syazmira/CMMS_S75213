# Demonstration plan

Total: 15 minutes plus questions. Use a fresh seeded database and a fixed, prepared
browser session. Have the test output and the ER diagram ready in separate tabs.

## Before the session

```bash
docker compose exec app php artisan migrate:fresh --seed   # local demo database only
npm run build
docker compose ps
```

Confirm:

- the dashboard shows 1 due, 4 overdue, 1 incomplete, 2 not due;
- work orders show 2 open, 1 in progress, 1 submitted, 2 closed;
- you can sign in as each role in a private window;
- the PHPUnit result and `docs/evidence/` are open.

If the live UI fails, fall back to the recorded HTTP smoke test and the test suite, and
explain the failure rather than improvising.

## Part 1 — Problem and design (6 minutes)

1. **Context (45 s).** Fictional vessel, mixed calendar and running-hour maintenance,
   evidence and approval needed for inspection.
2. **Roles (45 s).** Chief, Technician, Viewer. Point out that permissions are
   server-side.
3. **Data model (2 min).** Open `docs/design.md`:
   - one vessel → assets → plans;
   - work orders with submissions and histories;
   - spares with a movement ledger;
   - audit events.
4. **Integrity highlights (1.5 min).**
   - partial unique index: one active order per plan;
   - plan baseline check constraint: cannot store a malformed dual baseline;
   - stock balance cannot go negative;
   - closure advances the baseline from actual values, once.
5. **Due rules (1 min).** Equality is due; one unit past is overdue; dual uses OR and
   is counted once; missing data is `incomplete`.

## Part 2 — Live workflow (6 minutes)

Use the seeded **in progress** order (WO-3, PLN-004) or create a fresh one.

1. **Technician starts and submits (2 min).**
   - Sign in as `technician@cmms.test`.
   - Open the assigned order, choose **Start work**.
   - Submit with completion date, running hours and evidence.
   - Point out that the plan baseline has **not** moved yet.
2. **Chief returns (1 min).**
   - Sign in as `chief@cmms.test`.
   - Open the submitted order, enter a reason, choose **Return to in progress**.
   - Show the reason and preserved previous submission.
3. **Technician resubmits (1 min).**
   - Correct the evidence and submit again.
4. **Chief closes (1.5 min).**
   - Approve and close.
   - Show the plan's new baseline and next thresholds; explain that the actual
     completion date/hours were used, not today's date.
   - Try to close again; show the refusal.
5. **Viewer denial (0.5 min).**
   - Sign in as `viewer@cmms.test`.
   - Show a direct write is denied (or the absence of controls plus the 403 test).
6. **Evidence trail (1 min).**
   - Open **History** and **Audit**; show actor, action, reason and changes.
   - Download one CSV.

## Part 3 — Engineering evidence (3 minutes)

1. **Tests (1 min).** Show the completed PostgreSQL release evidence:
   `docker compose --profile test run --rm test` against `cmms_test` reported 131
   tests, 996 assertions, 0 failures and 0 errors (recorded in `docs/testing.md`).
   `php artisan test --compact` is the SQLite in-memory quick run, not the PostgreSQL
   release run. Name the boundary tests and the lifecycle test.
2. **Database and constraints (1 min).** Show the partial index, the baseline check and
   the stock check in the migrations. Explain why app-only validation is insufficient.
3. **Deployment and recovery (1 min).** Show the Compose topology, the verified
   Docker/PostgreSQL run, the replayable backup/restore evidence and the deferred
   Cloudflare/hostname work. Explain the recovery steps.

## Likely questions

| Question | Answer |
|---|---|
| Why is equality due rather than a day later? | A threshold is a deadline. The manual requires "due at equality; no one-day delay". |
| Why not update the baseline on submission? | A returned job would silently reset the schedule and hide overdue work. |
| How do you stop two active orders? | Service lock plus a partial unique index; a concurrent insert fails and is mapped to a clear message. |
| What happens with a missing meter reading? | The plan is `incomplete`, not zero and not silently skipped. A dual plan still reports a reached calendar trigger. |
| Are permissions only in the UI? | No. Route middleware, policies and service guards; tests assert 403 and unchanged data. |
| What is not finished? | Only the deferred public hostname/HTTPS (TC20), pending lecturer confirmation. Docker/PostgreSQL, backup restore, clean-checkout TC19, restored-database workflow and Playwright screenshots are all recorded. State them plainly. |
| How is stock kept correct? | Row lock, balance check, ledger row and balance in one transaction; idempotency key stops double submits. |

## Fallback evidence

- `docs/evidence/phpunit-2026-11-26.txt` — full suite result.
- `docs/evidence/http-smoke-2026-11-26.txt` — page and CSV responses.
- `docs/testing.md` — TC01–TC20 with expected/observed results.
- `docs/ai-decisions/` — ten decision records.
