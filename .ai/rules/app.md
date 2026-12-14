---
paths:
  - 'app/**'
---

# App

## Log every change with a stable event name
Every change a user makes (create, update, archive, unarchive, delete, restore, amount changes) writes one `Log::info('<record>.<verb>', [...ids])` right next to the change. Write it in the action when one exists (e.g. RecordExpense), otherwise in the controller. Event names use code names (`commitment.*`, not `bill.*`). Context holds IDs, amounts in cents and `changes` (Arr::except getChanges(), updated_at), never credentials or free-text notes. Refused actions log `Log::warning('<record>.<verb>_refused', [..., 'reason' => ...])`. Don't add user/family/request IDs yourself: AddLogContext puts them on every line through Context. Cover each new event in tests/Feature/LoggingTest.php.
