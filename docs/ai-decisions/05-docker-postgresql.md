# 05 — Docker and PostgreSQL readiness

| Field | Value |
|---|---|
| Date | 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free |
| Task | Prepare the Docker/PostgreSQL release environment and verify it, or record a precise blocker. |

## Prompt excerpt

> Install/verify Docker, build the Compose stack, migrate and seed PostgreSQL, and switch
> the test suite to `cmms_test`. Do not claim a check passed unless it actually ran.

## Useful output excerpt

```
$ docker --version
bash: docker: command not found
$ psql --version
bash: psql: command not found
$ sudo -n true
sudo: interactive authentication is required
```

The agent then produced `Dockerfile`, `docker-compose.yml`, the Nginx config, the PHP
entrypoint, the PostgreSQL test-database init script and backup/restore scripts, but
reported the execution status as blocked.

## Student evaluation

Creating the artifacts is useful and reviewable, but it is not evidence that PostgreSQL
works. The agent's refusal to describe the stack as verified was accepted. Installing
Docker requires an interactive sudo password and a host-level change, which is outside
what the agent may do unattended. The test suite therefore still runs on SQLite, and the
PostgreSQL-only constraints remain unexercised — this is recorded as the main open risk
rather than disguised.

A related browser limitation was also recorded: Playwright MCP started but Chromium
failed on missing system libraries (`sudo npx playwright install-deps chrome-for-testing`).
HTTP-level checks were used instead and saved as evidence.

## Accepted / rejected

- Accepted: Dockerfile, Compose topology, health checks, private database, test database
  init, env-based secrets, backup/restore scripts, and a clear blocked status.
- Rejected: claiming "PostgreSQL tested" because the SQLite suite passed; running
  `migrate:fresh` on a database of unknown provenance; installing system packages with a
  guessed or stored sudo password.
- Deferred: Docker execution, PostgreSQL test run, backup restore, Playwright walkthrough.

## File or commit reference

- `Dockerfile`
- `docker-compose.yml`
- `docker/php/entrypoint.sh`
- `docker/nginx/default.conf`
- `docker/postgres/init/01-create-test-database.sh`
- `docker/scripts/backup.sh`, `docker/scripts/restore.sh`
- `docs/deployment.md`, `docs/testing.md`

## Verification

Not verified. The recorded suite is a SQLite run. `docs/testing.md` lists TC17–TC19 as
pending and describes the exact PostgreSQL switch. This record must be updated with the
real output once Docker is installed.

## Update 2026-11-26 — Docker installed and verified

The student installed Docker 29.1.3 and Compose 2.40.3 on WSL2 Ubuntu. The agent then
built the stack and executed the deferred checks:

- `docker compose build app web` succeeded after excluding stale host
  `bootstrap/cache/*.php` from the production image (the cache referenced the dev-only
  Laravel Boost provider).
- `postgres:18-alpine` started healthy; the init script created both `cmms` and
  `cmms_test`.
- All 14 migrations ran on PostgreSQL; the 16 CHECK constraints and the partial unique
  index `work_orders_one_active_per_plan` exist in the live schema.
- A `test` image target with dev dependencies was added. `docker compose --profile test
  run --rm test` produced **48 tests, 48 passed, 202 assertions** against `cmms_test`.
- Every page and five CSV exports returned HTTP 200 through Nginx.
- A stock receipt survived `docker compose restart db app web` (TC17).
- A custom-format dump restored into `cmms_restore_check` with identical counts, the
  marker row, the partial index and all constraints (TC18); the scratch database was
  dropped after verification.

Evidence:

- `docs/evidence/phpunit-postgresql-docker-2026-11-26.txt`
- `docs/evidence/phpunit-postgresql-2026-11-26.xml`
- `docs/evidence/postgresql-schema-2026-11-26.txt`
- `docs/evidence/http-smoke-docker-postgresql-2026-11-26.txt`
- `docs/evidence/restart-persistence-2026-11-26.txt`
- `docs/evidence/backup-restore-2026-11-26.txt`

Remaining at the time of this record: the Playwright browser walkthrough (Chromium
system libraries were still missing) and the deferred public hostname/Cloudflare work.
The browser walkthrough was completed afterwards — see
`docs/evidence/phase-b-browser-2026-11-26.txt`; only the public hostname remains
deferred.
