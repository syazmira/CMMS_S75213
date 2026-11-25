# 01 — Requirements and scope

| Field | Value |
|---|---|
| Date | 2026-11-25 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free (`opencode/deepseek-v4.1-flash-free`) |
| Task | Turn the student manual and rubric into an implementable, evidence-oriented plan without expanding scope. |

## Prompt excerpt

> Read the manual and rubric. Prioritise the mandatory workflow, PostgreSQL and Docker,
> but do not invent a domain or deploy anything until the lecturer confirms hosting.

## Useful output excerpt

> Mandatory scope first. Exclude in-app AI, QR codes and predictive maintenance until
> the required lifecycle, integrity and testing evidence are complete. Defer Cloudflare,
> the hostname and HTTPS; keep the deployment procedure ready. Use Laravel's built-in
> authentication with three seeded roles and no registration.

## Student evaluation

The mandatory-first ordering matched the marking rubric and the available time. The
suggestion to keep one Laravel application and avoid optional front-end frameworks was
accepted because it keeps the integrity rules testable. The proposal to describe a
deployed hostname was rejected: no domain or hosting had been approved, and claiming one
would be false evidence.

## Accepted / rejected

- Accepted: one Laravel app, Blade + Tailwind, built-in auth, service-layer rules,
  PostgreSQL primary database, Docker as the release environment.
- Rejected: in-app AI, QR codes, predictive maintenance, purchasing a domain, creating a
  tunnel or claiming a public URL.
- Deferred: Cloudflare Tunnel, HTTPS hostname, second-device check.

## File or commit reference

- `docs/development-plan.md`
- `docs/requirements.md`
- Baseline commit `cfa029f`

## Verification

The student approved the plan before implementation. The scope is visible in
`routes/web.php`, the migrations and the six feature test files; deferred items remain
documented as pending in `docs/testing.md` and `docs/deployment.md`.
