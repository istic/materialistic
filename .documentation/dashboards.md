# Dashboards

Signed-in, verified users see their own pledges summarised as charts and tables,
all valued in their home currency.

## Routes

All routes require the `auth` and `verified` middleware.

| Route | Purpose |
| --- | --- |
| `GET /dashboard`, `GET /my/stats` | Stats summary: pie charts, totals table, per-category averages. Redirects to `/my/projects` when the user has no pledges |
| `GET /my/by-category` | Table per category: total, median value, median lateness (weeks) |
| `GET /my/by-month` | Stacked bar of value by campaign end month, plus a table of pledges per month |
| `GET /my/by-lateness[/{status}]` | Bubble chart and table of lateness against time allowed; `status` is `delivered` or `waiting` (anything else is a 404 via the route constraint) |
| `GET /my/in-flight` | Redirects to `/my/projects?status=waiting` (the old page was empty) |

## Values and currency

- Values use the user's `home_currency`; with none set they are valued in USD
  (the rates base) and a notice links to the Profile page.
- `Pledge::valueIn()` converts through `CurrencyConversionService` (see
  `currency.md`) at the campaign's end-date rates once the campaign has ended,
  otherwise at the latest rates.
- A pledge with no available rate is left out of money totals and counted in
  `unconverted`; each page shows a note. Counts and lateness still include it.

## Definitions

- **Waiting** is `No` or `Partially`; **Delivered** is `Yes`; **Failed** is
  its own group. (The `waiting()` scope used by `/my/projects` also includes
  Failed, but the lateness chart drops Failed pledges.)
- Lateness is the days or weeks between the deadline and delivery (or today if
  undelivered). The deadline is the promised date, or the reasonable date when
  reasonable mode is on (session flag `reasonable_mode`).
- "How late" buckets (stats page, late pledges only, by days late): Days
  (0-14), Weeks (2-6), Months (2-6), More Months (6-14), Years.
- Categories come from the campaign; no category is shown as `Uncategorised`.
- **By month** groups by the campaign's end month. Months run continuously from
  the first to the last, gaps zero-filled. Pledges whose campaign has no end
  date are skipped and counted as `undated`.
- **Lateness chart** points: allocated time is the weeks from campaign end to
  deadline, lateness is the weeks late. Excluded: Failed pledges, pledges with
  no deadline or no campaign end date, and waiting pledges whose deadline is
  still in the future. Pledges whose allocated time is zero or negative cannot
  be shown on the log axis and are counted as `dropped`. Bubble radius is
  `4 + 20 * sqrt(value / maxValue)`; one dataset per category.
  Pledges whose value cannot be converted are **not plotted** (they used to sit
  at zero); they are counted as `unconverted`, noted above the chart and still
  listed in the table with `-`. The built-in legend is off (a long category list
  squashed the chart); instead a category `<select>` above the chart shows one
  category's bubbles (`setDatasetVisibility`). The chart is 600px tall on large
  screens (min 420px otherwise). Tooltips show name, category, status, value with
  currency, allocated weeks and lateness weeks.

## Chart.js data-attribute contract

`resources/js/charts.js` finds `<canvas data-chart="...">` elements and builds a
chart. Blade only echoes prepared data with `{{ json_encode(...) }}` into
attributes (escaped); there is no inline JavaScript.

| `data-chart` | Attributes |
| --- | --- |
| `pie` | `data-title`, `data-labels` (JSON array), `data-values` (JSON array), optional `data-colors` (JSON array) |
| `stacked-bar` | `data-title`, `data-labels`, `data-datasets` (Chart.js datasets JSON) |
| `bubble` | `data-title`, `data-datasets`, `data-currency`, optional `data-legend="off"` and an `id`; points are `{x, y, r, name, category, status, value}`; x is a log axis. A `<select data-category-filter="{canvas id}">` filters the datasets by label |

Calculation lives in `App\Actions\Dashboard\Build*Action` classes, which return
plain arrays (including the prepared chart datasets); controllers only load the
user's pledges (with `campaign`) and pass the result to the view.
