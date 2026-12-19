# Materialistic Laravel Rebuild: Plan 7 (Parity Fixes From Side-by-Side Review) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Close the gaps found by comparing the new app with the running original (`material.istic.net`) in a browser on 2026-12-19, using the real data.

**Evidence (from that review):**
1. **44 of 295 pledges cannot be converted to GBP.** Cause, confirmed with a query: every one belongs to a campaign that ended between 2011-07-29 and 2013-11-16, before the earliest stored exchange rate (2013-11-17); 41 distinct dates. Effects: stats total £9,543 vs the original's £11,286; blank 2011-2013 months on the by-month chart; 39 lateness bubbles plotted at £0. The old app fetched historical rates from the API for any date.
2. **Pledge list.** Original: tabs Waiting / Complete / Failed (opens on Waiting: 8 rows), site icon, Name, Status, Concluded (campaign end), Deadline, Value in the home currency, and Arrived / Failed / Edit buttons; "Arrived" opens a form where the arrival date is chosen. New: all 295 pledges alphabetically, values in each campaign's own currency, four text links per row, and a one-click "Mark delivered" that stamps **today's date** (silently corrupts lateness if used for a past arrival).
3. **Profile.** Original: name, **email**, pronoun, home currency (dropdown) and a current-password field, plus a separate change-password page. New: no email change, no password change, free-text currency.
4. **Lateness chart** is squashed to about 100px by a 40+ category legend (original: about 800px tall with a paged legend).
5. **Navigation.** Original: Stats, Campaigns, By Category, Monthly Spend, Lateness, the deadline toggle, Profile, Logout. New: a long bar with In flight, Add a campaign, Settings, Passkeys, Admin and Log out. The user wants it back to the original shape, with Settings / Passkeys / Admin / Log out on the Profile page.

Not covered (not compared yet): add-campaign and pledge forms, docs text, mobile layout, the original's red Bootswatch look (not requested).

**Architecture:** extend `CurrencyConversionService` with a nearest-rate fallback and add `FetchExchangeRatesAction` (extracted from the `rates:fetch` command) used by `rates:fetch` and a new `rates:backfill`; rework the pledge list around three tabs; a delivery-date form; a taller bubble chart with a category filter instead of a legend; a `/profile` page (details, email, password, passkeys link, bookmarklet, admin link, log out) replacing `/account/settings`; a slimmer navigation.

**Tech Stack:** Laravel 13 (Http client, scheduler, Fortify), Blade + Tailwind, Chart.js, Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers/beforeEach, factories only).

**Conventions:** `.ai/guidelines/*.md`, `.claude/skills/laravel-best-practices`. Spec: `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`.

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views/JS change). Commit messages end with BOTH trailer lines `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` and `Claude-Session: https://claude.ai/code/session_01VRZvsPWEKe2eCMSxL8ZZKc`. Never stage `.claude/settings.json`. The detect-secrets hook flags credential-looking strings (including `'password' => '...'` lines): mark such lines `// pragma: allowlist secret`.

---

## File structure

- `app/Services/CurrencyConversionService.php`; `app/Actions/FetchExchangeRatesAction.php`; `app/Console/Commands/{FetchExchangeRates,BackfillExchangeRates}.php`
- `app/Models/Pledge.php` (scopes); `app/Http/Controllers/{ListPledgesController,EditPledgeDeliveryController,UpdatePledgeDeliveryController}.php`; `app/Http/Requests/{ListPledgesRequest,UpdatePledgeDeliveryRequest}.php`; `resources/views/pledges/{index,delivery}.blade.php`; site images under `public/images/sites/`
- `app/Actions/Dashboard/BuildLatenessPointsAction.php`; `resources/views/dashboard/lateness.blade.php`; `resources/js/charts.js`
- The profile controllers, requests and actions listed in Task 4; `resources/views/profile.blade.php`; `resources/views/components/layouts/app.blade.php` (nav); `routes/web.php`
- Docs: `.documentation/{currency,pledges,dashboards,profile}.md`; `CHANGELOG.md`; `README.md`

---

### Task 1: Close the currency gap

**Files:**
- Create: `app/Actions/FetchExchangeRatesAction.php`, `app/Console/Commands/BackfillExchangeRates.php`, `tests/Feature/BackfillExchangeRatesTest.php`
- Modify: `app/Services/CurrencyConversionService.php`, `app/Console/Commands/FetchExchangeRates.php`, `tests/Feature/CurrencyConversionServiceTest.php`, `tests/Feature/FetchExchangeRatesTest.php` (only where behavior legitimately changes)

Behaviour:
- **Fallback:** `ratesFor($date)` returns the newest row on or before the date; if there is none, the **earliest row after it**; `null` only when no rates exist at all. (Exact historical rows, once backfilled, win.) Update the existing service test that expects `null` before the first row, and add a test for the fallback and for "exact row beats fallback".
- **`FetchExchangeRatesAction::execute(?Carbon $date): ExchangeRate`** holds the code now in `FetchExchangeRates::handle` (hardened Http call, timeouts, retry, `throw()`, validation of the response, `ExchangeRate::create`, "already stored" short-circuit returning the existing row). Throws `RuntimeException`-derived exceptions with the same messages the command prints today; `rates:fetch` becomes a thin wrapper and its existing tests stay green.
- **`rates:backfill {--limit=50}`:** collects the distinct past `campaigns.date_end` dates (as `Y-m-d`) with no `exchange_rates` row for that exact date, oldest first, takes at most `--limit`, and calls the action for each (a short `usleep(200000)` between calls). Prints `Backfilled N of M missing dates.`; stops at the first failure (quota/network) and returns failure with the date it stopped on; skips `null` end dates; returns success with "Nothing to backfill." when none are missing; refuses a `--limit` that is not a positive integer. Add a note in the command description that each date costs one Open Exchange Rates request.

- [ ] **Step 1: Failing tests** (`BackfillExchangeRatesTest` with `Http::preventStrayRequests()` + `Http::fake()` for `openexchangerates.org/api/historical/*`, factories for campaigns/rates, hand-computed): fetches exactly the missing distinct dates (two campaigns on the same date cost one request; a date that already has a row costs none; a campaign with no end date and one ending in the future are ignored); respects `--limit` and fetches oldest first (assert the order with `Http::assertSentInOrder` or recorded requests); stops at the first failure and stores nothing for that date and later ones; "Nothing to backfill."; invalid `--limit`; a missing app id fails without any request. Service tests as above.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🪳 Convert pre-2013 pledges: nearest-rate fallback and rates:backfill`).

---

### Task 2: Pledge list rework and the arrival-date form

**Files:**
- Create: `app/Http/Controllers/EditPledgeDeliveryController.php`, `resources/views/pledges/delivery.blade.php`, `public/images/sites/{kickstarter,indiegogo,fig}.png`, `tests/Feature/PledgeTabsTest.php`
- Modify: `app/Models/Pledge.php`, `app/Http/Controllers/ListPledgesController.php`, `app/Http/Requests/{ListPledgesRequest,UpdatePledgeDeliveryRequest}.php`, `app/Http/Controllers/UpdatePledgeDeliveryController.php`, `resources/views/pledges/index.blade.php`, `routes/web.php`, existing `PledgeListTest`/`PledgeDeliveryTest` where behavior legitimately changes

Behaviour:
- `GET /my/projects?status=waiting|complete|failed`, **default `waiting`**. Waiting = delivered `No` or `Partially`; Complete = `Yes`; Failed = `Failed`. Add scopes `inProgress()` and `failed()` on `Pledge` (keep the existing `waiting()` scope, which includes Failed, unchanged: the lateness page relies on it; rename nothing). The old query value `delivered` keeps working as an alias for `complete`; `all` is no longer offered. Invalid values are a validation error as today. Tab links with counts (`Waiting (8)` etc.) computed with one grouped query.
- Rows, sorted by campaign name (case-insensitive): **Site** (a small image for kickstarter/indiegogo/fig; for `backerkit` and `manual` a neutral text badge; restore the old icons from git history: `git show 3bd2b63^:htdocs/assets/img/kickstarter.png` etc. into `public/images/sites/`), **Name** (link to the campaign URL only when it matches `^https?://`, `rel="noopener"`), **Status**, **Concluded** (campaign `date_end` as `Y-m-d`, `-` when none), **Deadline (Original|Reasonable)**, **Value** in the user's home currency (`$user->home_currency ?? 'USD'`, via `Pledge::valueIn()` and the shared `CurrencyConversionService` singleton; `-` when null; header shows the currency code), and actions: **Arrived** (link to the delivery form), **Failed** (a small PATCH form posting `delivered=Failed`, hidden on the Failed tab), **Edit** (link), and **Reset** (PATCH `delivered=No`) only on the Complete and Failed tabs. Remove the one-click "Mark delivered" that stamped today's date.
- `GET /pledges/{pledge}/delivery` (`EditPledgeDeliveryController`, name `pledges.delivery.edit`, policy `update`): a form with radio buttons `Yes` / `Partially` / `No` and a date input for the delivery date. **Prefill** the date with today's date as an editable suggestion (not saved without the user submitting); it posts to the existing `PATCH /pledges/{pledge}/delivery`. `UpdatePledgeDeliveryRequest` adds: `date_delivered` is **required** when `delivered` is `Yes` or `Partially` (message "Say when it arrived."), and must not be in the future (`before_or_equal:today`).
- Avoid N+1: eager load `campaign`; query count independent of the number of pledges (test it).

- [ ] **Step 1: Failing tests** (`PledgeTabsTest`, hand-computed): default tab shows only waiting (No/Partially) pledges and none of the others; `?status=complete` and `?status=failed` show the right rows; `?status=delivered` behaves as complete; an invalid status is a validation error; tab counts are correct; rows are sorted by campaign name and exclude other users' pledges; the value column shows the home-currency amount (create an `ExchangeRate` row and assert the converted number) and `-` when no rate exists at all; the Concluded column shows the end date and `-`; the site column renders the image for kickstarter and a badge for manual; a `javascript:` campaign URL is not rendered as a link; Failed/Reset buttons appear only on the right tabs and the old "Mark delivered" link is gone; the delivery form renders for the owner with today's date suggested and is 403 for another user; submitting Yes without a date, with a future date, or with an invalid date fails with the right errors and changes nothing; Partially needs a date too; No needs none and clears any stored delivery date; the query count is the same for 3 and 30 pledges.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set including `npm run build`. **Step 5: Commit** (`🖼️ Rework the pledge list: tabs, concluded date, home-currency values, arrival date form`).

---

### Task 3: A readable lateness chart

**Files:**
- Modify: `app/Actions/Dashboard/BuildLatenessPointsAction.php`, `resources/views/dashboard/lateness.blade.php`, `resources/js/charts.js`, `tests/Feature/LatenessPageTest.php`

Behaviour:
- The chart canvas container is **600px tall** on large screens (min 420px on small ones). The built-in Chart.js legend is turned off (it was the cause of the squashing). Instead a **category filter** (`<select>` above the chart: "All categories" plus each category that has points, sorted by name) shows only the chosen category's bubbles; the choice is handled in `charts.js` with `chart.setDatasetVisibility()` + `chart.update()`, driven by `data-*` attributes on the canvas/select (no inline JS).
- Tooltips show campaign name, category, status, value (with currency code), allocated weeks and lateness weeks.
- Pledges whose value cannot be converted are **left out of the chart** (counted in the existing note) instead of being plotted at 0; they still appear in the table with `-`. The note text becomes "N pledge(s) could not be converted to GBP (no exchange rate); they are listed below but not plotted." Update `unconverted` handling and its tests accordingly.

- [ ] **Step 1: Failing tests:** the page contains the filter `<select>` with the right category options (sorted) and `data-chart="bubble"` with no legend flag (put `data-legend="off"` or equivalent on the canvas, and assert it); the tall container class is present; unconverted pledges are absent from the datasets but present in the table with `-`; the note wording; the dataset JSON still excludes Failed / no-end-date / non-positive-allocation pledges (existing tests stay green). Run `npx biome format --write resources/` on the JS.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set including `npm run build` and `npx biome ci resources/`. **Step 5: Commit** (`🖼️ Make the lateness chart readable: taller, category filter, no legend`).

---

### Task 4: Profile page and the slimmer navigation

**Files:**
- Create: `app/Http/Controllers/{ShowProfileController,UpdateProfileController,UpdatePasswordController}.php`, `app/Http/Requests/{UpdateProfileRequest,UpdatePasswordRequest}.php`, `app/Actions/{UpdateProfileAction,UpdatePasswordAction}.php`, `resources/views/profile.blade.php`, `tests/Feature/ProfileTest.php`
- Modify: `routes/web.php` (profile routes; `/account/settings` redirects to `/profile`), `resources/views/components/layouts/app.blade.php`, `resources/views/account/passkeys.blade.php` (back link), the page titles/headings of the dashboard pages, existing tests that reference the old nav or `/account/settings`
- Delete: `resources/views/account/settings.blade.php`, `ShowAccountSettingsController`, `UpdateAccountSettingsController`, `UpdateAccountSettingsRequest` (replaced); keep `AccountSettingsTest` coverage by porting its cases into `ProfileTest`

**Navigation (all signed-in pages):** brand "Materialistic" (to `/my/stats`), then **Stats** (`/my/stats`), **Campaigns** (`/my/projects`), **By Category** (`/my/by-category`), **Monthly Spend** (`/my/by-month`), **Lateness** (`/my/by-lateness`), the deadline toggle ("Deadlines: Original|Reasonable"), **Profile** (`/profile`). Nothing else: no In flight, Add a campaign, Settings, Passkeys, Admin or Log out links in the bar (`/my/in-flight` still redirects; "Add a campaign" already has a link on the Campaigns page; Task 2's page keeps it). Page headings match the nav names (Stats, Campaigns, By Category, Monthly Spend, Lateness). Keep the footer. The brand link target `/dashboard` stays a valid route.

**Profile page `/profile`** (`GET`, name `profile`; auth+verified), sections in order:
1. **Details** (`PUT /profile`): name (required, max 255), **email** (required, valid, unique except self, max 255), pronoun (nullable enum), home currency (a `<select>` of currency codes taken from the newest stored `exchange_rates` row (its keys plus its base), sorted, plus a "Not set" option; if the user's current value is not in the list it is added so it is never lost). Changing the email requires the **current password** (field `current_password`, validated with the `current_password` rule only when the email actually changes); on an email change set `email_verified_at` to null and send the verification notification (`sendEmailVerificationNotification()`), then redirect with a status message saying a verification link was sent; the `verified` middleware then holds the user at the verify screen until they confirm. Name/pronoun/currency changes need no password.
2. **Password** (`PUT /profile/password`): current password, new password, confirmation (the app's existing password rules, see `PasswordValidationRules`); `UpdatePasswordAction` sets the new hash, clears `legacy_password`, rotates `remember_token`, and keeps the user signed in and their passkeys intact. A user with no usable password (passkey-only) is told to use "Forgot your password" to set one first.
3. **Passkeys:** the count and a link to `/account/passkeys` (password confirmation stays there).
4. **Add campaigns bookmarklet** (moved from the old settings page, unchanged).
5. **Admin** link to `/admin/users`, shown only `@can('admin.access')`.
6. **Log out** button (POST `/logout`).
`/account/settings` becomes a permanent redirect to `/profile` (keeps old links and bookmarks working). The Fortify `updateProfileInformation` and `updatePasswords` features stay **off**: the custom controllers above are used instead (do not re-enable Fortify's own routes).

- [ ] **Step 1: Failing tests** (`ProfileTest`, hand-computed, incl. everything `AccountSettingsTest` covered): the page shows the sections and the six pieces above; the nav contains exactly the seven items and none of the removed ones (and the Admin link appears only on the profile page for admins); name/pronoun/currency update without a password; changing the email without the current password, or with a wrong one, fails and changes nothing; with the right password it changes the email, clears `email_verified_at`, queues/sends the verification notification (`Notification::fake()`), and the user is then redirected to the verify screen on the next request; unchanged email does not require a password and does not unverify; duplicate email fails (case-insensitively); password change needs the correct current password, applies password rules, clears `legacy_password`, rotates the remember token, and keeps passkeys (assert the passkey row still exists); email/password/roles cannot be set through mass-assignment smuggling; the currency dropdown lists the codes from the newest rates row and keeps an unlisted existing value; guests and unverified users are redirected; `/account/settings` redirects to `/profile`; every existing test that clicked the old nav (e.g. `ReasonableToggleTest`, `DocPagesTest` footer/app-layout assertions, `AdminUsersTest` nav assertion) is updated to the new nav, saying so in the commit message.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set including `npm run build`. **Step 5: Commit** (`🖼️ Add the profile page with email and password change; slim the navigation`).

---

### Task 5: Docs, changelog, push

- [ ] **Step 1:** Update `.documentation/currency.md` (fallback rule, `rates:backfill`, quota cost, how to backfill a fresh install: `php artisan rates:backfill --limit=100`), `.documentation/pledges.md` (tabs, delivery form, value column), `.documentation/dashboards.md` (lateness chart changes, unconverted handling), and add `.documentation/profile.md` (sections, email-change flow, password rules, passkey-only users). Use the Edit tool.
- [ ] **Step 2:** README: mention `rates:backfill` in the setup notes and the profile page for admin/passkey management; update any `/account/settings` mention.
- [ ] **Step 3:** CHANGELOG entry under Unreleased: "Parity fixes from a side-by-side review with the original: nearest-rate fallback and `rates:backfill`, tabbed pledge list with home-currency values and an arrival-date form, readable lateness chart, a profile page with email and password change, and the original's slimmer navigation."
- [ ] **Step 4:** Full CI set + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 5:** Commit (`📖 Document the parity fixes`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
- [ ] **Step 6 (report):** list every existing test you changed and why, and state that nothing was verified in a real browser (the controller will do that).
