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
