# 10 — In-app Help & User Guide (`/help`)

**Date:** 2026-12-03
**Status:** Implemented after explicit user approval of the proposed plan
(client-side search kept, all nine sections A–I on one page, role-aware
highlighting only, local commit only).

## Context

`docs/user-guide.md` is the full written guide, but it lives in the repository —
someone using the running CMMS cannot see it. The user asked for a complete
Help section inside the website so a first-time user can operate the system
without assistance, while matching the implemented permissions exactly and
without changing any business logic.

## Decision

Add a single read-only page, `GET /help`, served by a trivial invokable
`HelpController` (no queries, no writes, no database tables), linked from the
existing sidebar partial so all five roles get it with zero permission logic.

### Files

| File | Role |
|---|---|
| `routes/web.php` | one `GET /help` inside the existing `auth` group (guest users are redirected by existing middleware) |
| `app/Http/Controllers/HelpController.php` | invokable, returns the view + current user |
| `resources/views/help/index.blade.php` | the nine sections A–I, TOC, role banner, search |
| `resources/views/components/help-section.blade.php` | section wrapper with `data-help-section` + keywords for search |
| `resources/views/partials/navigation.blade.php` | one `Help` entry appended for every role |
| `tests/Feature/HelpPageTest.php` | 10 tests |

### Accuracy rules followed

- Every quoted message, button label and route was verified against the source
  before writing (`AssignWorkOrderRequest`, `WorkOrderWorkflow`,
  `StockService`, `MeterReadingController`, `LoginController`, Blade button
  texts). Three defects were caught this way: the meter button is
  **"Save reading"** (not "Record reading"), the return/close state errors are
  two distinct messages, and missing baselines surface as
  *"Calendar baseline is missing." / "Running-hour baseline is missing."*
- The role table mirrors `docs/design.md`'s permission matrix row for row.
- Role-aware highlighting derives from the same booleans the enforced
  permissions imply (chief/supervisor assign & return, technician start/submit,
  etc.), so the help cannot contradict the server.

### UX decisions

- **Highlight, never hide:** every topic is visible to every role. Actions the
  signed-in role may perform get a `data-help-highlight` "✓ For your role"
  marker; the legend at the top is deliberately *not* a marker (tests assert on
  the attribute, not the text).
- **Client-side search** filters sections by text + `data-help-keywords`,
  syncs the TOC, shows a "no topic matches" message, and Escape clears it.
  Vanilla JS in the view — no npm dependency, no build change.
- **No duplication:** the in-app page is the operational quick guide;
  `docs/user-guide.md` gets only a short pointer section.

## What was deliberately not changed

- No policy, middleware, `UserRole`, workflow, stock, audit or migration change.
- No new database tables; the page writes nothing (asserted by test).
- No changes to `docs/development-plan.md`, `cmms`, or existing tests except
  adding new ones (suite 70 → 80 tests).

## Consequences

- 10 new tests (access for five roles, guest redirect, GET-only route,
  nothing hidden from Viewer, badge per role, highlight counts, no writes,
  no secret leakage, nav link); suite now 80 tests / 442 assertions on both
  SQLite and PostgreSQL.
- Evidence: `docs/evidence/help-section-2026-12-03.txt` + `help-*.png`
  (desktop 1280px, mobile 375px, supervisor role view).
- If permissions change in a future stage, the Help role table and highlight
  booleans must be updated in the same change — recorded here as the
  maintenance hook.
