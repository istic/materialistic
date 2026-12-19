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

### Which date's rate does a pledge use?

`Pledge::valueIn()` converts at the rate on the **campaign's end date** when the
campaign has ended, and at the latest rate otherwise. This is a deliberate
choice (decided with the owner on 2026-12-19) and it **differs from the original
app**: the original had a bug (`$this->date_ended` does not exist on a pledge)
that made it convert every pledge at **today's** rates. On the real data that
reproduces the original's totals to the pound with today's rates (£11,286 total,
£10,384 delivered, £356 waiting, £546 failed) while the end-date method gives
about £10,737, roughly 5% lower. The end-date method reflects what a pledge
cost at the time and does not drift as exchange rates move; its price is that
old campaigns need historical rates (`rates:backfill`, below). The original also
rounded each converted amount to a whole unit; the rebuild keeps decimals.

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

`php artisan rates:backfill [--limit=50] [--all]` fetches the exact historical
rate for past campaign end dates (`campaigns.date_end`), oldest first, at most
`--limit` per run.

- **By default** it fetches only the dates that have **no stored rate on or before
  them** (older than the first stored rate). Those are the pledges that cannot be
  converted at all. On the real data that was 41 dates (2011-07-29 to 2013-11-16).
- Dates that already have an earlier stored rate convert using the nearest
  earlier rate, so they are skipped; the command says how many (236 on the real
  data). **`--all`** fetches exact rates for those as well (277 requests in
  total on the real data, over a quarter of a free plan's monthly 1,000, so use
  it deliberately and with `--limit`).
- Only campaigns that have at least one pledge are considered, since nothing
  else is ever converted. Campaigns with no end date or one in the future are
  ignored; two campaigns
  ending on the same day cost one request. It prints `Backfilled N of M missing
  dates.`, stops at the first failure (quota or network) and reports the date it
  stopped on, and says `Nothing to backfill.` when nothing qualifies.

**Each date costs one Open Exchange Rates request**, so mind the plan's monthly
quota. Both `rates:fetch` and `rates:backfill` call `FetchExchangeRatesAction`,
which holds the hardened HTTP call and validation.

The `home_currency` choice lives on the profile page (see `profile.md`); the
dashboards convert pledges to it using the service above.
