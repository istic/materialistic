# Currency conversion

Pledge values can be converted between currencies using daily exchange rates
held in the database. Rates are fetched by a scheduled job, never during a page
request.

## Storage and lookup

The `exchange_rates` table holds one row per date: `date`, `base` (normally
`USD`) and `rates`, a JSON map of currency code to units per 1 base. The base
itself is implicit (`base => 1`).

`CurrencyConversionService::convert($value, $from, $to, ?Carbon $date)`:

- Same currency returns the value unchanged, even with no rates stored.
- Otherwise it uses the newest row on or before `$date`; a `null` or future
  date uses the newest row overall. If no row exists on or before `$date`
  (campaigns that ended before the earliest stored rate), it falls back to the
  **earliest row after it**, so old pledges still convert at an approximate
  rate. An exact historical row, once backfilled, always wins over the
  fallback. Conversion goes via the base currency.
- Results are not rounded; callers format.
- It returns `null` only when no rates are stored at all or either currency is
  missing from the chosen row. Callers decide what to show (do not treat `null`
  as zero).

The service is a singleton, so rate lookups are memoised per request.

## Fetching rates

`php artisan rates:fetch [--date=YYYY-MM-DD]` pulls Open Exchange Rates
(`latest.json`, or `historical/{date}.json` with `--date`) and stores a row for
that date. A date already stored is skipped without calling the API. It fails
(non-zero exit) on a missing app id, a malformed date, an HTTP or connection
error, or an unexpected response, and stores nothing in those cases. Requests
use a 10s timeout, 5s connect timeout and 3 retries.

Configuration: set `OPENEXCHANGERATES_APP_ID` (`services.openexchangerates.app_id`).

### Schedule

The command runs daily at 02:15 (`onOneServer`, `withoutOverlapping`). This needs
the scheduler running, for example via cron:

```
* * * * * php artisan schedule:run
```

### Backfill

`php artisan rates:backfill [--limit=50]` fetches the exact historical rate for
every distinct past campaign end date (`campaigns.date_end`) that has no
`exchange_rates` row for that date, oldest first, at most `--limit` per run.
Campaigns with no end date or one in the future are ignored; two campaigns
ending on the same day cost one request. It prints `Backfilled N of M missing
dates.`, stops at the first failure (quota or network) and reports the date it
stopped on, and says `Nothing to backfill.` when everything is covered.

**Each date costs one Open Exchange Rates request**, so mind the plan's monthly
quota. To fill a fresh install: `php artisan rates:backfill --limit=100`,
repeating until it reports nothing left. Both `rates:fetch` and `rates:backfill`
call `FetchExchangeRatesAction`, which holds the hardened HTTP call and
validation.

The `home_currency` choice lives on the profile page (see `profile.md`); the
dashboards convert pledges to it using the service above.
