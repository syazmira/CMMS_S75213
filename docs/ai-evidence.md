# AI workflow evidence

## Method

- Tool: OpenCode coding agent with the configured model **DeepSeek V4.1 Flash Free**
  (`opencode/deepseek-v4.1-flash-free`), Code Mode tools and shell.
- Project context: `AGENTS.md`, Laravel Boost MCP (`database-schema`,
  `database-query`, `search-docs`), the `.agents/skills/` library and the custom
  `cmms-schedule-review` skill.
- Human role: the student set the constraints, approved the development plan, and
  accepted or rejected the changes summarised here.
- Records were kept as a running log across the implementation session and finalised
  on 2026-11-26. Prompt and output excerpts are representative, not full transcripts;
  secrets and long stack traces are omitted.

## Bounded roles

| Role | Definition | Boundary |
|---|---|---|
| Builder | `.opencode/agents/cmms-builder.md` | Edits only `app/`, `database/`, `resources/`, `routes/`, `tests/`; may run focused tests, Pint, `make:*`, plain `migrate`, and `npm run build`; cannot edit `.env`, deploy, push, or change accounts. |
| Reviewer | `.opencode/agents/cmms-reviewer.md` | Read-only: all edit and shell actions denied; reports findings against the scheduling, lifecycle, permission, stock and test contracts. |

## Custom skill

`.agents/skills/cmms-schedule-review/SKILL.md` (mirrored to `.claude/skills/`) encodes
the scheduling contract: equality is due, dual uses OR, missing data is incomplete,
submission does not move the baseline, closure uses actual values once, and how to
review boundary tests.

## Read-only MCP use

Laravel Boost was used for read-only schema and data inspection and for documentation
lookups. No Boost tool used here writes to the database or the filesystem. Playwright
MCP was configured for browser verification; it initially could not start because the
host lacked the Chromium system libraries, and once those dependencies were installed
the full walkthrough was executed and recorded in
`docs/evidence/phase-b-browser-2026-11-26.txt`.

## Decision records

1. [Requirements and scope](ai-decisions/01-requirements-and-scope.md)
2. [Database and concurrency](ai-decisions/02-database-and-concurrency.md)
3. [Scheduling boundary correction](ai-decisions/03-scheduling-boundaries.md)
4. [Server-side permission enforcement](ai-decisions/04-server-side-permissions.md)
5. [Docker and PostgreSQL readiness](ai-decisions/05-docker-postgresql.md)
6. [Testing, recovery and a rejected suggestion](ai-decisions/06-testing-and-recovery.md)
7. [Review-driven hardening](ai-decisions/07-review-driven-hardening.md)

## Honest limits

- Docker/PostgreSQL behaviour was verified only after the student installed Docker; the
  results and remaining risks are recorded in decision 05 and `docs/testing.md`.
- The assistant cannot install Chromium system dependencies without interactive sudo;
  browser verification remains pending.
- All generated code was reviewed by the student and exercised by the test suite; the
  assistant is not treated as the authority on marks, scope or deployment.
