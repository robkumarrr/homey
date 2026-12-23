---
paths:
  - 'app/**'
---

# App

## Log every change with a stable event name
Every change a user makes (create, update, archive, unarchive, delete, restore, amount changes) writes one `Log::info('<record>.<verb>', [...ids])` right next to the change. Write it in the action when one exists (e.g. RecordExpense), otherwise in the controller. Event names use code names (`commitment.*`, not `bill.*`). Context holds IDs, amounts in cents and `changes` (Arr::except getChanges(), updated_at), never credentials or free-text notes. Refused actions log `Log::warning('<record>.<verb>_refused', [..., 'reason' => ...])`. Don't add user/family/request IDs yourself: AddLogContext puts them on every line through Context. Cover each new event in tests/Feature/LoggingTest.php.

## Decide "today" in the family's timezone
The server runs on UTC, but a family's day and month start where it lives (ADR 0013). For a calendar date use `$tenant->today()` (requests, or jobs inside `Tenant::for()`) or `$family->today()`, and `$family->dateOf($moment)` to turn a stored timestamp like `archived_at` into the date it happened on. Never the server's clock for a date: no `today()`, `CarbonImmutable::today()`, `now()->startOfMonth()`, `now()->toDateString()`, `now()->format(...)` or `date(...)`. tests/Unit/ArchitectureTest.php catches the common forms in app/ and routes/, but it's a guard, not proof: follow the rule even where it can't see. Timestamps (`archived_at`, `deleted_at`) stay `now()`. The frontend reads the family's date from the shared `today` prop, never `new Date()`.
