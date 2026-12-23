# "Today" is decided in each family's timezone

The server runs on UTC, so at 9pm in Toronto it's already tomorrow there, and on the evening of the last day of a month it's already next month. Without a fix, Finances opened on November 30 at 9pm would show December, the next due date of a bill due that day would jump a month ahead, and a bill archived that evening would count as archived a day late.

Each family has a `timezone` (an IANA name like `America/Toronto`), and every calendar decision uses the family's date: the current month, today, the next due date, the date a bill was archived on, and the months whose amounts are kept when a bill starts changing each time (ADR 0012). The helpers are `Family::today()` and `Family::dateOf()`, with `Tenant::today()` as a shortcut for the resolved family, so jobs working inside `Tenant::for()` get the same answer as requests. They return plain dates that compare with stored date columns. The frontend gets the family's date as the shared `today` prop and never asks the browser for it.

A new family starts in the timezone its first member's browser reports, or Toronto if that isn't a known one. Families that existed before this decision start in Toronto, where all of them were made. It can be changed under Settings → Family.

## Considered Options

- **Set the app's timezone to Toronto.** One line, but wrong for any family elsewhere, and timestamps would be stored in local time, which breaks across daylight-saving changes.
- **A timezone per member.** Two members of one family could then see different months for the same bills. The family shares one calendar, so it shares one timezone.
- **Let the browser decide today.** The server also needs today (next due dates, archive cutoffs, and later scheduled reminders), and it can't depend on a browser being open.

## Consequences

Timestamps (`created_at`, `archived_at`, `deleted_at`) stay in UTC and are only converted when a date is needed from them. Code that needs a date asks the family, and a test fails if app code asks the server for today. Changing the timezone moves where days start from then on; it never moves stored dates. A bill's archive date is worked out from its timestamp, so a bill archived close to midnight can shift by a day if the family later changes timezone.

A bill due on the day it's archived keeps that day's bill as its last one, whatever the time of day, because it's probably still owed or was just paid. Bills due after that day are dropped.
