# 06 — Testing, recovery and a rejected suggestion

| Field | Value |
|---|---|
| Date | 2026-11-26 |
| Tool and model | OpenCode, DeepSeek V4.1 Flash Free |
| Task | Turn failing tests into meaningful evidence without weakening the contract. |

## Prompt excerpt

> The suite has two failures. Fix the cause, not the expectation. Do not delete a test to
> make the run green, and keep the lifecycle assertions checking stored state.

## Useful output excerpt

```
FAIL ExampleTest: expected 200, received 302
FAIL ReportingTest: CSV contains "1" where the test expects "WO-1"
```

The first failure was caused by `/` intentionally redirecting to the dashboard for an
authenticated session; the old scaffold test asserted a public 200 page that no longer
exists. The second was caused by the work-order CSV exporting the raw id while the rest of
the UI and the history export use the `WO-{id}` label.

## Student evaluation

- For `/`, the product behaviour is correct. The test was updated to assert the redirect
  to the dashboard, preserving the intent (the root is reachable and routes correctly)
  instead of deleting the test.
- For the CSV, the product was inconsistent. The export was changed to emit `WO-{id}`,
  matching the UI and the other export, and the test stayed as the specification.
- A suggestion to drop the reporting assertion because "CSV formatting is cosmetic" was
  rejected: the export is a rubric deliverable and must be traceable.
- A `withoutVite()` call was added to the base `TestCase` so HTTP tests do not depend on a
  built manifest. This does not hide a product defect; it isolates the test environment.
- A completion date in a lifecycle fixture was moved from a future date to a valid past
  date because the form correctly rejects future completion.

## Accepted / rejected

- Accepted: redirect assertion for `/`, `WO-` prefix in both work-order CSV paths,
  `withoutVite()`, valid past completion dates.
- Rejected: deleting the failing example test; removing the CSV assertion; weakening the
  future-date validation; changing a boundary expectation to match an implementation.

## File or commit reference

- `tests/Feature/ExampleTest.php`
- `tests/TestCase.php`
- `app/Http/Controllers/ReportController.php`
- `tests/Feature/WorkOrderWorkflowTest.php`
- `docs/evidence/phpunit-2026-11-26.txt`

## Verification

Final recorded run: **48 tests, 48 passed, 202 assertions** (`php artisan test --compact`,
2026-11-26). Recovery (backup restore) could not be executed without Docker; the scripts
and the verification steps are prepared and the gap is recorded, not hidden.
