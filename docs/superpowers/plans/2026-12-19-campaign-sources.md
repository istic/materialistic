# Materialistic Laravel Rebuild: Plan 5 (Campaign Sources / Scrapers) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Paste a Kickstarter, Indiegogo or Fig project URL and have the campaign created from the site's data, with a reward picker on the pledge form; anything unsupported or failing falls back to the manual form.

**Architecture:** A `CampaignSource` interface with one driver per site (`KickstarterSource`, `IndiegogoSource`, `FigSource`), a `CampaignSourceRegistry` that maps an exact hostname to a driver, `ResolveCampaignAction` (URL to `Campaign`, reusing an existing row for the same canonical URL), and `FetchCampaignRewardsAction` (cached, fail-soft). Drivers use Laravel's Http client with timeouts and **no redirects**, and are tested with `Http::fake()` and inline fixtures.

**Honest limits (decided earlier: "port behind an interface, verify later"):** the parsers are ported from the old app's code, which targeted these sites' formats from several years ago (Kickstarter `window.current_project`, Indiegogo `private_api/campaigns/{slug}`, Fig `FIG_CACHE`). **None of them has been checked against the live sites**, and the old Kickstarter search flow (`search.json`) and its SOCKS proxy (`PROXY_*` constants, never in the repo) are not ported. Every driver therefore fails soft: any fetch/parse failure becomes a `CampaignSourceException` and the user lands on the manual form with a message. Live verification is a separate follow-up (see Task 6).

**Security:** this feature makes the server fetch user-supplied URLs. Rules, each with a test: only `http`/`https`; the host must equal one of a driver's exact hostnames (no suffix matching, no IP literals, no ports other than default); the URL actually fetched is rebuilt from the parsed host and path (never the raw input); redirects are disabled; response size is bounded; query strings and fragments are dropped; the user only sees a generic message, never the upstream body.

**Tech Stack:** Laravel 13 Http client, Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers/beforeEach, factories for models, `Http::fake()` + `Http::preventStrayRequests()`), Blade.

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`. **Conventions:** `.ai/guidelines/*.md`, `.claude/skills/laravel-best-practices` (http-client: explicit `timeout` and `connectTimeout`, `retry` with backoff, `throw()`, `Http::fake`/`preventStrayRequests` in tests).

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views/JS change). Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Never stage `.claude/settings.json`. Mark fake-secret fixtures with `// pragma: allowlist secret` (the detect-secrets hook also flags `'password' => '...'`-style lines).

---

## File structure

- `app/Sources/{CampaignSource,CampaignData,Reward,CampaignSourceRegistry,CampaignSourceException,UnsupportedCampaignUrlException}.php`
- `app/Sources/{KickstarterSource,IndiegogoSource,FigSource}.php`
- `app/Actions/{ResolveCampaignAction,FetchCampaignRewardsAction}.php`
- `app/Http/Controllers/StoreCampaignFromUrlController.php`; `app/Http/Requests/StoreCampaignFromUrlRequest.php`; `routes/web.php`; `app/Providers/AppServiceProvider.php` (registry binding); `config/services.php`; `.env.example`
- `resources/views/campaigns/create.blade.php` (URL box); `resources/views/pledges/_form.blade.php` (reward picker); `resources/js/rewards.js`; `vite.config.js`
- `.documentation/campaign-sources.md`
- Tests under `tests/Feature/` and `tests/Unit/`

---

### Task 1: Source contract, registry and the resolve action

**Files:**
- Create: `app/Sources/*` (contract files only, no drivers), `app/Actions/ResolveCampaignAction.php`, `tests/Feature/ResolveCampaignActionTest.php`, `tests/Unit/CampaignSourceRegistryTest.php`
- Modify: `app/Providers/AppServiceProvider.php`

Contract (write exactly):

```php
// app/Sources/CampaignSource.php
interface CampaignSource
{
    /** Exact hostnames this driver serves, lowercase, e.g. ['www.kickstarter.com']. */
    public function hosts(): array;

    /** The canonical project URL for $url (scheme+host+path only), or null if it is not a project URL for this site. */
    public function canonicalUrl(string $url): ?string;

    /** @throws CampaignSourceException */
    public function fetch(string $canonicalUrl): CampaignData;

    /** @return list<Reward> @throws CampaignSourceException */
    public function rewards(string $canonicalUrl): array;
}
```
`CampaignData` (readonly): `site, name, url, target (float), pledged (float), currency, status (CampaignStatus), creator, category, photo (?string), country, backerCount (int), dateStart (?Carbon), dateEnd (?Carbon)` plus `toAttributes(): array` returning the `Campaign` fillable keys (`site`, `name`, `url`, `target`, `pledged`, `currency`, `status`, `creator`, `category`, `photo`, `country`, `backer_count`, `date_start`, `date_end`, `date_checked` = `now()`). `Reward` (readonly): `id (string), title, description, minimum (float), estimatedDelivery (?Carbon)`. `CampaignSourceException extends RuntimeException`; `UnsupportedCampaignUrlException extends RuntimeException` (its message is shown to the user).

`CampaignSourceRegistry`: constructed with `iterable<CampaignSource> $sources`; `for(string $url): ?CampaignSource` parses with `parse_url`; returns `null` unless scheme is `http`/`https`, `port` is null, no `user`/`pass`, and the lowercased host is **exactly** in some driver's `hosts()`. Bind it in `AppServiceProvider::register()` as a singleton built from the driver classes registered so far (this task: an empty list; Tasks 2-4 add each driver to the list).

`ResolveCampaignAction::execute(string $url): Campaign`:
1. `$source = registry->for($url)` or throw `UnsupportedCampaignUrlException("Sorry, I can't grab data from that address automatically (supported: Kickstarter, Indiegogo, Fig). Add it by hand.")`.
2. `$canonical = $source->canonicalUrl($url)` or throw `UnsupportedCampaignUrlException("That doesn't look like a project page.")`.
3. Return `Campaign::where('url', $canonical)->first()` if present (no network).
4. Otherwise `Campaign::create($source->fetch($canonical)->toAttributes())`.

- [ ] **Step 1: Failing tests.** `tests/Unit/CampaignSourceRegistryTest.php` builds the registry with an anonymous-class fake driver whose `hosts()` returns `['www.example-ks.test']` and asserts: exact host matches (also uppercase host and `http`), and these return `null`: `https://www.example-ks.test.evil.test/p`, `https://evil.test/www.example-ks.test`, `https://sub.www.example-ks.test/p`, `https://www.example-ks.test:8080/p`, a URL with a username and password embedded before the host (build it in the test as `'https://'.'someone'.':'.'secret'.'@www.example-ks.test/p'` and mark the line `// pragma: allowlist secret`), `ftp://www.example-ks.test/p`, `http://169.254.169.254/latest`, `http://127.0.0.1/`, `javascript:alert(1)`, `not a url`, and the empty string. `tests/Feature/ResolveCampaignActionTest.php` uses the same style of fake driver bound into a registry (instantiate `ResolveCampaignAction` with it): (a) unsupported host throws `UnsupportedCampaignUrlException` and **makes no HTTP call** (`Http::preventStrayRequests()`); (b) a non-project URL on a supported host throws the second message; (c) an existing campaign with the canonical URL is returned and `fetch` is never called (fake driver counts calls); (d) a new URL calls `fetch` once, creates the campaign with `date_checked` set and returns it; (e) a `CampaignSourceException` from `fetch` propagates and creates nothing. Write them in full in the project's style; no helper functions (declare the fake driver class inline in each test via `new class implements CampaignSource {...}`).
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement** as specified. **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add campaign source contract, registry and resolver`).

---

### Task 2: Indiegogo driver

Ported from `Indiegogo.php` (old code read `https://www.indiegogo.com/private_api/campaigns/{slug}` and used `response.title`, `goal`/`collected_funds` in cents, `contributions_count`, `funding_started_at`/`funding_ends_at`, `owner_name`, `currency.iso_code`, `category.text`, `video_overlay_url`, `country_code_alpha_2`, and `perks[]` with `id`, `label`, `description`, `amount`, `estimated_delivery_date`).

**Files:**
- Create: `app/Sources/IndiegogoSource.php`, `tests/Feature/IndiegogoSourceTest.php`
- Modify: `app/Providers/AppServiceProvider.php` (add the driver to the registry list)

Behaviour: `hosts()` = `['www.indiegogo.com', 'indiegogo.com']`; `canonicalUrl()` accepts paths `/projects/{slug}` and `/projects/{slug}/...`, returns `https://www.indiegogo.com/projects/{slug}` (slug restricted to `[A-Za-z0-9_-]+`, anything else returns null). `fetch()` GETs `https://www.indiegogo.com/private_api/campaigns/{slug}` through a shared pending request: `Http::timeout(10)->connectTimeout(5)->retry(2, 500, throw: false)->withOptions(['allow_redirects' => false])->acceptJson()->withUserAgent('Materialistic/1.0 (+https://github.com/istic/materialistic)')`, treats any non-2xx, non-JSON or missing `response` object as `CampaignSourceException('Indiegogo returned an unexpected response.')`, and maps: money = cents / 100; status = `successful` if now is after `funding_ends_at`, `live` if after `funding_started_at`, else `suspended` (the old rule; unparsable dates give `suspended`); dates parsed with `Carbon::parse` (null on failure); `backerCount` from `contributions_count`. `rewards()` fetches the same document and maps `perks` (`minimum` = `amount`, title = `label`, estimated delivery from `estimated_delivery_date`; skip malformed perks).

- [ ] **Step 1: Failing tests** (`Http::preventStrayRequests()` + `Http::fake([...])` with an inline fixture array shaped like the old API response; HAND-COMPUTE expected values, freeze time with `Carbon::setTestNow`): maps every field including cents to units and the three status cases; builds the request URL from the slug only (assert with `Http::assertSent` that the URL is exactly `https://www.indiegogo.com/private_api/campaigns/my-slug` and the `User-Agent` header is set, and that a query string such as `?utm=1&x=../../etc` in the input never reaches the request); `canonicalUrl` accepts `/projects/my-slug/` and `/projects/my-slug/x`, rejects `/pages/foo`, `/projects/` and `/projects/a b`; a 500, a 302, a non-JSON body and a JSON body without `response` each throw `CampaignSourceException` (and a 302 is **not followed**: fake a `Location` header pointing at `http://127.0.0.1/` and assert nothing but the first request was sent); rewards map `perks` and skip a perk without an `amount`.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add Indiegogo campaign source`).

---

### Task 3: Fig driver

Ported from `Fig.php`. The old driver fetched the project page and parsed inline script blocks of the form `FIG_CACHE["campaign"] = {...};` (regexes `#<script>(FIG_CACHE.*?)</script>#s` then `#FIG_CACHE\["(.*?)"\] \= (.*?);$#sm`), reading `campaign.title`, `goal_no_cents`, `total_pledged_cents`, `total_fans`, `ended`, `success`, `company.name`, `currency`, `featured_image_url`, `start_timestamp`, `end_timestamp`, and `reward_bundles[]` (`id`, `name`, `description`, `price_cents`, `delivery_year`, `delivery_month`). Fixed old values: category "Computer Games", country "US". (The old code also had a bug reading `$project->state`, which does not exist; do not port it.)

**Files:**
- Create: `app/Sources/FigSource.php`, `tests/Feature/FigSourceTest.php`
- Modify: `app/Providers/AppServiceProvider.php`

Behaviour: `hosts()` = `['www.fig.co', 'fig.co']`; `canonicalUrl()` accepts `/{slug}` and `/{slug}/...` style project paths (first path segment `[A-Za-z0-9_-]+`; reject empty and reserved first segments such as `login`, `search`, `about`), returns `https://www.fig.co/{slug}`; `fetch()` GETs the canonical URL with the same hardened pending request (no redirects, 10s timeout, bounded body: reject bodies over 2 MB with `CampaignSourceException`), extracts the `FIG_CACHE` assignments with the old regexes (both tolerant of surrounding whitespace), JSON-decodes each value, requires a `campaign` object, and maps: `target` = `goal_no_cents`, `pledged` = `total_pledged_cents / 100`, status = `successful` if `ended && success`, `failed` if `ended && !success`, else `live`, dates via `Carbon::parse`, creator = `company.name`. `rewards()` maps `reward_bundles` (minimum = `price_cents / 100`, estimated delivery = first day of `delivery_year`-`delivery_month`, skipping bundles missing either).

- [ ] **Step 1: Failing tests** with an inline HTML fixture containing the `<script>FIG_CACHE["campaign"] = {...};\nFIG_CACHE["reward_bundles"] = [...];</script>` assignments: field mapping and the three states; a page without `FIG_CACHE`, with malformed JSON, with no `campaign` key, a 404, a redirect (not followed) and an oversized body each throw `CampaignSourceException`; the request goes only to `https://www.fig.co/{slug}` (assert with `Http::assertSent`); `canonicalUrl` accepts `https://fig.co/my-game?ref=x#top` as `https://www.fig.co/my-game` and rejects `/login`, `/` and `/a/b/../../etc`; rewards map the bundles and skip an incomplete one.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add Fig campaign source`).

---

### Task 4: Kickstarter driver

Ported from `Kickstarter.php`: the old project-page flow read the page and extracted `window.current_project = "(.*)"` (a JSON blob that is HTML-entity-encoded and backslash-escaped: the old code did `html_entity_decode(stripslashes(...))`), and the old object mapping used `name`, `goal`, `pledged`, `backers_count`, `state`, `creator.name`/`creator.slug`, `currency`, `category.name`, `photo.med`, `country`, `created_at` and `deadline` (unix timestamps), and for rewards the same blob's `rewards[]` (`id`, `title`, `description`, `minimum`, `estimated_delivery_on` unix). Canonical URL: `https://www.kickstarter.com/projects/{creator}/{slug}`. The old `search.json` search and the SOCKS proxy are **not** ported. Proxy support is optional config: `services.scraper.proxy` (env `SCRAPER_PROXY`: a `socks5://` proxy URL, credentials included if the proxy needs them; default null), passed to the Http client as `withOptions(['proxy' => ...])` only when set, and shared by all three drivers through one place (a small `ScraperHttp` factory class in `app/Sources/` that returns the hardened pending request; refactor Indiegogo/Fig to use it in this task and keep their tests green).

**Files:**
- Create: `app/Sources/KickstarterSource.php`, `app/Sources/ScraperHttp.php`, `tests/Feature/KickstarterSourceTest.php`
- Modify: `app/Sources/{IndiegogoSource,FigSource}.php` (use `ScraperHttp`), `app/Providers/AppServiceProvider.php`, `config/services.php`, `.env.example`

Behaviour: `hosts()` = `['www.kickstarter.com', 'kickstarter.com']`; `canonicalUrl()` accepts `/projects/{creator}/{slug}` (+ trailing paths like `/description`), both segments `[A-Za-z0-9_-]+`, else null; `fetch()` loads the canonical URL and parses the blob (apply `html_entity_decode` then `stripslashes`, then `json_decode`; any failure, a missing blob or non-array decode throws `CampaignSourceException`); status maps Kickstarter `state` values `live`, `successful`, `failed`, `canceled`, `suspended` to `CampaignStatus` (unknown states throw); money is not divided; timestamps via `Carbon::createFromTimestamp`; creator slug fallback to `creator.id` is unnecessary (the canonical URL comes from the input). `rewards()` reuses the same page parse.

- [ ] **Step 1: Failing tests** with an inline HTML fixture built the way the old page encoded it (assemble the JSON, run it through `addslashes` and `htmlentities` in the test to create the `window.current_project = "..."` line; hand-write the expected mapped values): full field mapping and each state; unknown state, missing blob, garbage blob, 403 (blocked), redirect (not followed) and over-size body each throw `CampaignSourceException`; canonical URL rules (`/projects/a/b/description` ok, `/projects/a` and `/discover/x` null, query and fragment dropped); the proxy option reaches the request only when `services.scraper.proxy` is set (assert via `Http::assertSent` and the request's options, or by testing `ScraperHttp` directly); rewards map `rewards[]` with unix delivery dates and skip entries without a numeric `minimum`.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS** (Indiegogo and Fig tests too); full CI set. **Step 5: Commit** (`🎇 Add Kickstarter campaign source`).

---

### Task 5: Add from URL, and the reward picker

**Files:**
- Create: `app/Http/Requests/StoreCampaignFromUrlRequest.php`, `app/Http/Controllers/StoreCampaignFromUrlController.php`, `app/Actions/FetchCampaignRewardsAction.php`, `resources/js/rewards.js`, `tests/Feature/CampaignFromUrlTest.php`, `tests/Feature/CampaignRewardsTest.php`
- Modify: `routes/web.php`, `resources/views/campaigns/create.blade.php`, `resources/views/pledges/_form.blade.php`, `app/Http/Controllers/CreatePledgeController.php`, `app/Http/Controllers/EditPledgeController.php`, `vite.config.js`

Behaviour:
- `POST /campaigns/from-url` (auth+verified group, name `campaigns.from-url`): `StoreCampaignFromUrlRequest` validates `source_url` (`required`, `string`, `max:2048`; the Action does the host checks). Controller catches `UnsupportedCampaignUrlException` and `CampaignSourceException` and redirects to `campaigns.create` with input and an error on `source_url` (the supported-sites message, or "Couldn't read that page. Add it by hand below." for source failures; **never** the upstream body or exception detail; report the exception with `report($e)`). Success redirects to `pledges.create?campaign={id}`.
- The "Add a campaign" page gets a URL box above the manual form ("Grab it from a Kickstarter, Indiegogo or Fig URL") posting to that route.
- `FetchCampaignRewardsAction::execute(Campaign): array` (list of `Reward`): finds the driver via the registry for `$campaign->url`; returns `[]` for unsupported/manual campaigns or on any `CampaignSourceException` (after `report()`); caches successful results with `Cache::remember("campaign-rewards.{$campaign->id}", now()->addHour(), ...)` (failures are not cached beyond 5 minutes so a transient error does not hide rewards for an hour).
- `CreatePledgeController` and `EditPledgeController` pass `rewards` to the view. When non-empty, `_form.blade.php` shows a "Select your reward" `<select>` whose options carry `data-tier`, `data-value`, `data-description`, `data-promised` (estimated delivery date) and `data-reasonable` (estimated delivery + 28 days, the old app's "reasonable" cushion); `resources/js/rewards.js` (Biome-formatted, loaded via `@vite` and listed in `vite.config.js`) copies the selected option's data into the form fields `backing_tier`, `value`, `description`, `date_promised`, `date_reasonable` (only overwriting on an explicit selection). All values reach the DOM through `{{ }}`-escaped `data-*` attributes.

- [ ] **Step 1: Failing tests.** `CampaignFromUrlTest` (bind a fake driver into the registry in the test, e.g. `app()->instance(CampaignSourceRegistry::class, new CampaignSourceRegistry([$fake]))`; `Http::preventStrayRequests()`): success creates the campaign and redirects to `/pledges/create?campaign=<id>`; a second submission of the same URL (different query string/fragment) reuses it without calling `fetch` again; an unsupported host redirects back with the supported-sites error and no HTTP call; a driver that throws leaves no campaign and shows the generic message and **not** the exception text; a missing/over-long `source_url` fails validation; a `javascript:` and a `http://169.254.169.254/` URL are rejected as unsupported; guests and unverified users are redirected. `CampaignRewardsTest`: the action returns the driver's rewards, caches them (second call does not hit the fake driver), returns `[]` for a manual campaign and when the driver throws (and reports it); the pledge create page renders the `<select>` with escaped data attributes (put `"><script>` in a reward title and assert it is escaped) and renders no `<select>` when there are no rewards.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set including `npm run build` and `npx biome ci resources/`. **Step 5: Commit** (`🎇 Add campaigns from URL and a reward picker`).

---

### Task 6: Docs, changelog, push, and the live-verification follow-up

- [ ] **Step 1:** `.documentation/campaign-sources.md` (per `.ai/guidelines/documentation.md`): the flow, the security rules (exact hosts, no redirects, bounded body, fail-soft), how to add a driver, `SCRAPER_PROXY`, and an explicit **"Not verified against the live sites"** section listing, per driver, the page/API shape it expects and a manual verification checklist (paste a real URL for each site on a dev instance, compare each mapped field with the site, check the reward picker).
- [ ] **Step 2:** CHANGELOG entry under Unreleased/Added: "Campaign sources: create campaigns from Kickstarter, Indiegogo and Fig URLs, and pick rewards when adding a pledge (parsers ported from the old app, not yet verified against the live sites)."
- [ ] **Step 3:** Full CI set + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 4:** Commit (`📖 Document campaign sources`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
- [ ] **Step 5 (report, not code):** state plainly in your report which parts are unverified against live sites.
