# Deployment and recovery

## Status

| Item | Status |
|---|---|---|
| Dockerfile, Compose, Nginx, PHP entrypoint | Created and built |
| PostgreSQL schema and migrations | Verified on PostgreSQL 18.7 |
| Backup/restore scripts | Executed and verified (TC18) |
| Docker/PostgreSQL verification | **Passed** on Docker 29.1.3 / Compose 2.40.3 (WSL2 Ubuntu) |
| Restart persistence | **Passed** (TC17) |
| Cloudflare Tunnel and HTTPS | **Deferred** until the lecturer confirms hosting and hostname |
| Public student hostname | **Not created** |

Nothing in this document should be read as proof that a public deployment already
exists. The current delivery decision is a **local demonstration** served from the
Compose stack on localhost; the Cloudflare section is retained as the future procedure
and is not part of the current release. The rest of this document is the reproducible
local procedure and the recovery plan.

## Topology

```
Internet
  │ HTTPS (only after Cloudflare is configured)
  ▼
Cloudflare edge ──Tunnel──► web (Nginx :80)
                                 │ fastcgi
                                 ▼
                              app (PHP-FPM :9000)
                                 │ private Compose network
                                 ▼
                              db (PostgreSQL :5432, no public port)
```

- Only Nginx is intended to be exposed publicly; the database stays on the private
  network and is bound to `127.0.0.1` for local administration.
- The app container owns migrations; seeding is opt-in.
- Uploaded files are not part of the scope; storage is a named volume for framework
  files and logs.

## Prerequisites

- Docker Engine 24+ with the Compose plugin.
- About 2 GB free disk for images and the database volume.
- No domain is required for local verification.

On Ubuntu the packages are available from the distribution repository. Docker must be
installed by the host administrator; the application agent cannot authenticate sudo.

```bash
sudo apt-get update
sudo apt-get install -y docker.io docker-compose-v2
sudo systemctl enable --now docker
sudo usermod -aG docker "$USER"
# start a new login session, or run Compose through: sg docker -c '...'
```

## Environment

```bash
cp .env.example .env
```

Set at least:

```dotenv
APP_NAME="Ship CMMS"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<student-hostname>
APP_KEY=base64:...
APP_TIMEZONE=Asia/Kuala_Lumpur
SESSION_SECURE_COOKIE=true
TRUSTED_PROXIES=172.18.0.0/16

DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=cmms
DB_USERNAME=cmms
DB_PASSWORD=<strong-local-password>
DB_TEST_DATABASE=cmms_test

CMMS_DEMO_PASSWORD=<demo-password>
CLOUDFLARE_TUNNEL_TOKEN=<only when the tunnel is enabled>
```

`CMMS_DEMO_PASSWORD` is mandatory for seeding: the seeder refuses to create the
demonstration accounts when it is absent. Supply it through the environment or the
hosting secret store and never commit a real value.

Generate the key once:

```bash
docker compose run --rm app php artisan key:generate
```

Never commit `.env`, the database password, the demo password or the tunnel token.
`.env.example` contains placeholders only.

The Compose file refuses to start without `DB_PASSWORD` because the variable is
required (`${DB_PASSWORD:?Set DB_PASSWORD in .env}`).

Local HTTP development uses `APP_URL=http://localhost:8080`,
`SESSION_SECURE_COOKIE=false` and `TRUSTED_PROXIES=172.18.0.0/16`. Public HTTPS
behind Cloudflare Tunnel uses the HTTPS `APP_URL`,
`SESSION_SECURE_COOKIE=true` and the same proxy CIDR.

### Trusted proxies and forwarded headers

`TRUSTED_PROXIES` is loaded into `config('app.trusted_proxies')` and passed to
Laravel's `trustProxies()` middleware in `bootstrap/app.php`:

- Missing or empty: default `172.18.0.0/16`, matching the private Compose network
  between `web` (nginx) and `app` (PHP-FPM).
- Comma-separated IPs/CIDRs: supported; entries are trimmed and empty entries
  dropped.
- `*` alone: passed to Laravel as its wildcard. Use it only when the web port is
  not publicly reachable (the `web` service is bound to `127.0.0.1`) and the
  proxy controls forwarded headers.
- A list containing `*` alongside other entries: not passed to Laravel; safely
  falls back to `172.18.0.0/16`.

Laravel trusts only the forwarded headers that Nginx explicitly controls:
`X-Forwarded-Proto` and `X-Forwarded-For` (`bootstrap/app.php`). It does not
trust `X-Forwarded-Host` or `X-Forwarded-Port`, and Nginx also sends those two
headers to PHP blanked (`docker/nginx/default.conf`).

Laravel sees nginx as its direct peer over the private Compose network, so trust
the Compose network CIDR (or the nginx address/CIDR), not Cloudflare's public
ranges. Rebuild the cached configuration after changing this value:
`docker compose exec app php artisan config:cache`.

## First start (local)

```bash
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --seed
docker compose ps
```

Then open <http://localhost:8080> and sign in with a seeded account.

What happens on startup:

1. `db` starts and passes `pg_isready`.
2. `docker/postgres/init/01-create-test-database.sh` creates `cmms_test` on first
   initialisation of the volume.
3. `app` waits for PostgreSQL, caches configuration, runs `migrate --force`, and starts
   PHP-FPM.
4. `web` serves the built assets and proxies PHP to `app`.

If the database volume already existed before the init script was added, create the
test database manually:

```bash
docker compose exec db sh -c 'createdb -U "$POSTGRES_USER" cmms_test'
```

## Verification checklist

```bash
docker compose ps
docker compose exec app php artisan migrate:status
docker compose --profile test run --rm test
docker compose exec app php artisan route:list --except-vendor
curl -I http://localhost:8080/login
```

Expected:

- All services healthy; `db` is published only on `127.0.0.1`.
- Every migration `Ran`.
- Seeded dashboard: 1 due, 4 overdue, 1 incomplete, 2 not due; work orders 2/1/1/2.
- Login as Chief, Technician and Viewer works; a Viewer write is denied with 403.

Recorded results (2026-11-26):

- `48 tests, 202 assertions` passed against PostgreSQL 18.7 / `cmms_test`.
- All pages and five CSV exports returned HTTP 200 through Nginx.
- A stock receipt survived `docker compose restart db app web`.
- A custom dump restored into a separate `cmms_restore_check` database with identical
  counts, the marker row, the partial unique index and all 16 CHECK constraints.

Evidence: `docs/evidence/phpunit-postgresql-docker-2026-11-26.txt`,
`docs/evidence/http-smoke-docker-postgresql-2026-11-26.txt`,
`docs/evidence/restart-persistence-2026-11-26.txt`,
`docs/evidence/backup-restore-2026-11-26.txt`.

## Backup

```bash
docker/scripts/backup.sh                 # writes backups/cmms-YYYYmmdd-HHMMSS.dump
docker/scripts/backup.sh /path/to/dir
```

The script runs `pg_dump --format=custom --no-owner --no-privileges` inside the `db`
container using the container's `POSTGRES_*` values. It writes to a host directory
outside the database volume, which is the point: a volume snapshot and an independent
dump protect against different failures.

Record the database version, dump creation time and dump location. Do not publish
credentials.

## Restore into a separate database

```bash
docker/scripts/restore.sh backups/cmms-YYYYmmdd-HHMMSS.dump cmms_restore_check
```

The script creates a new database and restores into it. It never restores over the
live database.

Verify the restored copy before promoting it:

```bash
docker compose exec db psql -U "$POSTGRES_USER" -d cmms_restore_check -c \
  "select (select count(*) from work_orders) as orders,
          (select count(*) from maintenance_plans) as plans,
          (select count(*) from spare_movements) as movements;"
```

Then compare with the source, inspect a closed work order and its plan baseline, and
run a login plus one representative workflow against the restored environment.

## Cloudflare Tunnel (deferred)

The Compose file includes a `tunnel` service behind the `tunnel` profile:

```bash
docker compose --profile tunnel up -d
```

Required steps once hosting is confirmed:

1. Create the tunnel in Cloudflare and store the token outside source control.
2. Configure the public hostname to `http://web:80`.
3. Set `APP_URL` to the HTTPS hostname.
4. Set `TRUSTED_PROXIES=172.18.0.0/16` (or the actual Compose network CIDR) in
   `.env`; `bootstrap/app.php` reads it through `config('app.trusted_proxies')`.
   This trusts only the private nginx → PHP network.
5. Set secure cookies and HTTPS-only behaviour:

   ```dotenv
   SESSION_SECURE_COOKIE=true
   ```

6. Rebuild configuration: `docker compose exec app php artisan config:cache`.
7. Confirm HTTPS redirects, HSTS (at the edge), and that the database port is not
   reachable publicly.
8. From a second device or network, log in and perform one permitted and one denied
   action.

`TRUSTED_PROXIES=*` is only acceptable when the web port is not publicly
reachable and a trusted proxy controls forwarded headers; prefer explicit Compose
network CIDRs. A mixed list containing `*` is not passed to Laravel and falls
back to `172.18.0.0/16`.

### Forwarded-protocol trust model

`TRUSTED_PROXIES` restricts which source IPs Laravel trusts for forwarded
headers; the default covers the private Compose network between nginx and PHP.
Nginx overwrites `X-Forwarded-Proto` and `X-Forwarded-For` before passing them to
PHP, and blanks `X-Forwarded-Host` and `X-Forwarded-Port`
(`docker/nginx/forwarded-headers.conf`, `docker/nginx/default.conf`). The `web`
service remains bound to `127.0.0.1` in `docker-compose.yml`.

- `X-Forwarded-Proto` is accepted only when the request carries a Cloudflare
  `CF-Ray` header and the value is `https` or `http`; otherwise it falls back to
  `$scheme`. Map matching is case-insensitive, so `X-Forwarded-Proto: HTTPS` is
  treated as `https`; missing or unexpected values fall back to `$scheme`.
- `X-Forwarded-For` is set from `CF-Connecting-IP` only when `CF-Ray` is present
  and Nginx's `realip` address parser accepts `CF-Connecting-IP` as a valid IPv4
  or IPv6 address; Nginx ignores missing or malformed values. Requests without
  `CF-Ray` use the pre-`realip` peer address (`$realip_remote_addr`), so
  client-supplied `CF-Connecting-IP` and `X-Forwarded-For` values are ignored.
- Client-supplied `X-Forwarded-Host` and `X-Forwarded-Port` are blanked and are
  not trusted by Laravel.
- PHP's `REMOTE_ADDR` is set to the pre-`realip` peer address
  (`$realip_remote_addr`) so Laravel still sees Nginx as the trusted proxy, while
  `X-Forwarded-For` carries the validated client IP to the application.

This relies on the `web` service remaining bound to `127.0.0.1` and on
Cloudflare setting `CF-Ray` and `CF-Connecting-IP`; a local process that can
reach the web port could still spoof both headers.

## Persistence, restart and rebuild

- `postgres-data` holds the database cluster.
- `app-storage` holds framework cache, sessions, views and logs.
- `docker compose restart` keeps both volumes.
- `docker compose down` keeps volumes; `docker compose down -v` destroys them. Do not
  use `-v` on an environment whose data matters without a verified dump.
- A rebuild replaces images, not volumes. Re-run migrations after pulling changes.

## Recovery procedure

1. Provision a host with Docker and the repository at the recorded commit.
2. Create `.env` with new secrets and the same application settings.
3. `docker compose up -d` (database volume may be empty).
4. `docker compose exec app php artisan migrate --force`.
5. Restore the latest verified dump into a new database and verify counts and key
   records.
6. Point the application at the verified database and restart `app`.
7. Log in as each role and run one permitted and one denied action.
8. Record the recovery date, dump used, commit and result.

Do not depend on a secret that exists only in an AI session or on the author's machine.

## Limitations

- Docker and PostgreSQL have been executed and verified locally, including a literal
  clean-checkout TC19 build, seed, login and full workflow
  (`docs/evidence/tc19-clean-checkout-2026-12-02.txt`).
- Browser evidence for the role workflow, lifecycle, validation feedback, Viewer
  403s and responsive layouts consists of manual/interactive Playwright-assisted
  walkthroughs recorded on 2026-11-26
  (`docs/evidence/phase-b-browser-2026-11-26.txt`), not a committed automated
  Playwright test suite. No new browser walkthrough was recorded for the
  release-hardening fixes; those were verified with PHPUnit feature tests and
  command-line HTTP/header/config checks (`docs/testing.md`).
- The Cloudflare named tunnel, final student hostname and TC20 second-device check
  remain deferred/pending. A temporary Cloudflare Quick Tunnel returned the login
  page over HTTP/2 with `Secure` cookies and `CF-Ray` headers, as recorded in
  `docs/testing.md`.
- Roles and cluster-wide PostgreSQL objects are cluster state, not part of a single
  database dump; recreate them as part of provisioning.
