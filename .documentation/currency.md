# Currency conversion and account settings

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
  date uses the newest row overall. Conversion goes via the base currency.
- Results are not rounded; callers format.
- It returns `null` when there is no row for the date or either currency is
  missing. Callers decide what to show (do not treat `null` as zero).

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

Run `rates:fetch --date=...` once per missing day. The imported legacy rates
already cover 2013 onward.

## Account settings

`GET/PUT /account/settings` (auth and verified) lets a user edit their `name`,
`pronoun` (optional) and `home_currency` (optional 3-letter code, stored
upper-case). Only these fields are validated and written, so email, password
and roles cannot be changed there. The dashboards convert pledges to the home
currency using the service above.
