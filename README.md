# Ship CMMS — MNA4003 (S75213)

A small, self-contained Computerised Maintenance Management System for the fictional
training vessel **MV Northern Resolute**. The application covers planned maintenance
for a ship's engineering assets: maintenance plans with calendar, running-hour and
dual triggers; a controlled work-order lifecycle with technician submission and Chief
Engineer approval; spare-stock control; meter readings; an audit trail; dashboard
reconciliation and CSV exports.

All vessel, asset, plan and history records are **synthetic teaching data**. Nothing
here represents a real vessel.

## Stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13 (PHP 8.4) |
| Database | PostgreSQL 18 (tests use a separate `cmms_test` database) |
| Front end | Blade + Tailwind CSS 4, Vite 8 |
| Auth | Laravel's built-in session authentication, no starter kit |
| Local runtime | Docker Compose (PostgreSQL, PHP-FPM app, Nginx) |
| Tests | PHPUnit 12 |
| Style | Laravel Pint |

## Features

- Five roles seeded, no registration: Chief Engineer, Technician, Viewer, Storekeeper,
  Maintenance Supervisor.
- Assets grouped by vessel and subsystem, with criticality and service status.
- Maintenance plans with `calendar`, `running_hours` and `dual` triggers.
- Due engine: equality is due, one unit past is overdue; dual plans use OR and are
  counted once. Missing baselines or readings report `incomplete` instead of zero.
- Work orders: `open → in_progress → submitted → closed`, with
  `submitted → in_progress` on return. Only one active order per plan, enforced by a
  PostgreSQL partial unique index.
- Submission records evidence; closure applies the **actual** completion date and,
  when relevant, actual running hours to the plan baseline — exactly once.
- Spare items with issue, receipt and audited correction; negative stock is
  impossible at the database level.
- Meter readings reject unexplained cumulative decreases.
- Audit event for every material action, plus status history and submission history.
- Dashboard metrics reconciled against the stored plan and work-order state.
- CSV exports for plans, work orders, spares, closed history and the audit trail
  (audit export is Chief Engineer only).

## Quick start (Docker)

Requirements: Docker Engine with the Compose plugin, and Node only if you rebuild
assets outside the image.

```bash
cp .env.example .env
# set APP_KEY and a local DB_PASSWORD / CMMS_DEMO_PASSWORD
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --seed
```

The web UI is served at <http://localhost:8080>. The app container runs migrations on
startup; seeding is opt-in with `RUN_SEED=true`.

If you are preparing the `.env` by hand instead of copying:

```bash
docker compose run --rm app php artisan key:generate
```

### Local (non-Docker) alternative

Docker is the supported environment, but the application also runs directly:

```bash
composer install
npm install && npm run build
php artisan migrate --seed
php artisan serve
```

Point `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` at
your PostgreSQL instance first. SQLite is not a supported release target because the
integrity constraints are PostgreSQL-specific.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Chief Engineer | `chief@cmms.test` | the value of `CMMS_DEMO_PASSWORD` |
| Technician | `technician@cmms.test` | same |
| Viewer | `viewer@cmms.test` | same |

`CMMS_DEMO_PASSWORD` is required before seeding. There is no repository fallback;
`php artisan db:seed` stops with a clear error when the variable is missing. Set it in
the local `.env` (or the hosting secret store) and never commit a real value.

## Seed data

`php artisan db:seed` creates:

- 1 vessel, 10 assets across deck, engine, electrical and auxiliary systems.
- 8 maintenance plans: 3 calendar, 3 running-hour and 2 dual.
- Meter readings, including one asset deliberately without a reading so the
  `incomplete` due state is visible.
- 6 work orders spanning open, in progress, submitted and closed states.
- 6 spare items including low-stock and out-of-stock examples with movement history.
- Audit events for the closed orders and a stock receipt.

Expected dashboard after a fresh seed: 1 due, 4 overdue, 1 incomplete, 2 not due;
work orders 2 open, 1 in progress, 1 submitted, 2 closed.

## Tests

```bash
# Release evidence: full suite against PostgreSQL cmms_test inside the stack
docker compose --profile test run --rm test

# Quick local run without a database container (SQLite in memory)
php artisan test --compact

vendor/bin/pint --dirty --format agent
```

Tests are organised by behaviour:

- `tests/Feature/DueCalculationTest.php` — trigger boundaries, dual OR, incomplete
  states, dashboard counting.
- `tests/Feature/WorkOrderWorkflowTest.php` — full lifecycle, baseline advancement,
  return, repeated closure, duplicate active order, direct open→closed rejection.
- `tests/Feature/AuthorizationTest.php` — role permissions and denied writes.
- `tests/Feature/StockAndMeterTest.php` — stock issue/receipt/correction, insufficient
  stock, idempotency, meter decrease handling.
- `tests/Feature/AuthenticationTest.php` — login, logout, rate limiting.
- `tests/Feature/ReportingTest.php` — CSV exports and dashboard reconciliation.

`phpunit.xml` defaults to an in-memory SQLite database for fast local runs.
`phpunit.pgsql.xml` runs the identical suite against PostgreSQL `cmms_test`; the
Compose `test` profile builds a test image with the dev dependencies and joins the
database network:

```bash
docker compose --profile test run --rm test
```

The production `app` image is built with `--no-dev`, so PHPUnit is not present there.
See `docs/testing.md` for recorded results and evidence.

## Backup and restore

```bash
docker/scripts/backup.sh                 # custom-format dump in backups/
docker/scripts/restore.sh <dump> [db]    # restore into a separate database
```

Restores target a new database so the live data is never overwritten. See
`docs/deployment.md`.

## Deployment status

Verified locally on Docker 29.1.3 / Compose 2.40.3 with PostgreSQL 18.7:

- images build and the stack starts with health checks;
- migrations and seed run against PostgreSQL;
- the full suite passes against `cmms_test`;
- a record survives a full service restart;
- a custom-format dump restores into a separate database with matching counts and
  constraints;
- every page and CSV export returns 200 through Nginx.

The current delivery decision is a **local demonstration** on localhost with Docker
Compose. The public hostname and Cloudflare Tunnel remain deferred until the lecturer
confirms the hosting requirements. No domain, DNS record or tunnel was created.

## Documentation

- `docs/development-plan.md` — approved scope and roadmap.
- `docs/requirements.md` — vessel, roles, requirements and traceability.
- `docs/design.md` — architecture, data model, constraints and workflow.
- `docs/testing.md` — TC01–TC20 mapping, results and evidence.
- `docs/deployment.md` — Docker, PostgreSQL, backup/restore and Cloudflare steps.
- `docs/user-guide.md` — role-based task instructions.
- `docs/demo-script.md` — demonstration plan.
- `docs/ai-evidence.md` and `docs/ai-decisions/` — AI workflow evidence.

## Limitations

- Browser-level Playwright verification is complete: the role workflow, lifecycle,
  validation feedback, Viewer 403s and desktop/tablet/mobile layouts were checked and
  recorded in `docs/evidence/phase-b-browser-2026-11-26.txt`.
- A literal clean-checkout TC19 run and a restored-database workflow (TC18) are
  recorded in `docs/evidence/tc19-clean-checkout-2026-12-02.txt` and
  `docs/evidence/tc18-restored-workflow-2026-12-02.txt`.
- Optional features (in-app AI, QR codes, predictive maintenance) are out of scope.
- The student hostname and public HTTPS deployment are not yet available.
