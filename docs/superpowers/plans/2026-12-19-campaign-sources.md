# Materialistic Laravel Rebuild: Plan 5 (Adding Campaigns Without Scrapers) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make adding a campaign quick and low-maintenance without the server ever fetching a third-party page: pasting a project URL prefills the form (site guessed from the host, name from the URL slug), and a browser bookmarklet prefills it from the page the user is already looking at.

**Why not scrapers (evidence, checked 2026-12-19):** the original plan was a driver per site (Kickstarter, Indiegogo, Fig). Probing the sites with a plain, honestly-identified request: Kickstarter, Indiegogo (page and `private_api`) and Backerkit all return **HTTP 403 with a Cloudflare bot challenge**; Fig answers **525** (its origin TLS is broken, the site looks dead). The production branch that was actually running (`feature/backerkit` on GitHub, 2023-2026) reached the same conclusion: its commit "Defeat in the war against Kickstarter & Fig" and the controller message "We have lost the war on Kickstarter. Alas." disable Kickstarter, its Kickstarter fetcher only reads a hand-saved cache file, and its unfinished Backerkit driver still contains a `die($name)` debugging line. Defeating a bot challenge (headless browsers, proxies, solvers) means evading the sites' protections; we are not building that. The browser-side approach below works because the user's own browser, which has already passed the challenge, supplies the details.

**Architecture:** `AnalyseCampaignUrlAction` (pure: URL in, canonical URL + site + suggested name out, no HTTP); `CreateCampaignController` prefill from validated query parameters (all output escaped); `CreateCampaignAction` derives `site` and the canonical URL itself (never from user input); `BookmarkletScript` builds a static `javascript:` snippet that reads `og:*` / canonical metadata and opens the prefilled form; the account settings page shows the draggable bookmarklet. No registry, no drivers, no reward picker (rewards needed scraping and are dropped; the old picker is documented as removed).

**Security:** nothing user-supplied is ever fetched server-side. Campaign URLs and photo URLs must be `http`/`https` only (`url:http,https`; a stored `javascript:` URL is a stored-XSS vector once rendered as a link). Prefill values are only form defaults, rendered through `{{ }}`. The bookmarklet carries only this app's own create-page URL.

**Tech Stack:** Laravel 13, Blade, Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers/beforeEach, factories for models), Biome for any JS.

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md` (its "scrapers behind an interface" decision is superseded by this plan; Task 5 updates it). **Conventions:** `.ai/guidelines/*.md`, `.claude/skills/laravel-best-practices`.

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views/JS change). Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Never stage `.claude/settings.json`. The detect-secrets hook flags credential-looking strings (including `'password' => '...'` and `user:pass@` URLs): build such strings by concatenation and mark the line `// pragma: allowlist secret`.

---

## File structure

- `app/Actions/AnalyseCampaignUrlAction.php`; `app/Actions/CreateCampaignAction.php` (modified)
- `app/Http/Requests/StoreCampaignRequest.php` (modified); `app/Http/Controllers/CreateCampaignController.php` (modified)
- `resources/views/campaigns/create.blade.php` (modified); `resources/views/account/settings.blade.php` (modified)
- `app/Support/BookmarkletScript.php` (or `app/Actions/BuildBookmarkletAction.php`, see Task 4); `app/Http/Controllers/ShowAccountSettingsController.php` (modified)
- `.documentation/adding-campaigns.md`; `CHANGELOG.md`; spec update
- Tests under `tests/Feature/` and `tests/Unit/`

---

### Task 1: Remove the abandoned scraper code

Commit `7190b42` ("Add campaign source contract, registry and resolver", unpushed) and an untracked half-written `app/Sources/IndiegogoSource.php` came from the superseded design.

- [ ] **Step 1:** `git branch --show-current` (must be `laravel-rebuild`); confirm `git log origin/laravel-rebuild..HEAD` lists `7190b42` (so it is unpushed) and nothing else unexpected.
- [ ] **Step 2:** `git revert --no-edit 7190b42` (a revert commit, not a history rewrite). Then delete the untracked leftover: `rm app/Sources/IndiegogoSource.php` and `rmdir app/Sources` if empty. `git status` must show a clean tree except `.claude/settings.json`.
- [ ] **Step 3:** Confirm `app/Providers/AppServiceProvider.php` no longer references `CampaignSourceRegistry`, and run the full CI set. Expected: green, 143 tests.
- [ ] **Step 4:** Amend nothing; the revert commit message stays as generated plus the Co-Authored-By line (use `git commit --amend` only if the trailer is missing, and only on this unpushed revert).

---

### Task 2: Analyse a campaign URL (pure)

**Files:**
- Create: `app/Actions/AnalyseCampaignUrlAction.php`, `tests/Unit/AnalyseCampaignUrlActionTest.php`

`execute(string $url): ?array{url: string, site: string, name: string}`. Rules:
- Trim; `parse_url`; return `null` unless scheme is `http` or `https` and a host is present; reject userinfo (`user`/`pass`) and over-long input (>2048).
- `url`: `scheme://host` (host lowercased) + path with a trailing slash removed; query and fragment dropped. Keep the scheme as given.
- `site` from the host with an optional leading `www.` removed: `kickstarter.com` => `kickstarter`, `indiegogo.com` => `indiegogo`, `fig.co` => `fig`, `backerkit.com` => `backerkit`, anything else => `manual`. Exact match only: `kickstarter.com.evil.test` and `notkickstarter.com` are `manual`.
- `name`: the suggested name from the path: for Kickstarter `/projects/{creator}/{slug}` the `{slug}`; for Indiegogo/Backerkit `/projects/{slug}`; Fig `/{slug}`; unknown hosts the last non-empty path segment; then dashes/underscores become spaces and the result is title-cased (`Str::of(...)->replace(['-', '_'], ' ')->title()`), `''` when there is no usable segment.

- [ ] **Step 1: Failing unit tests** (hand-computed expectations): each site's canonical URL, site and name (`https://www.kickstarter.com/projects/some-creator/cool-game-2/description?ref=x#top` => url `https://www.kickstarter.com/projects/some-creator/cool-game-2/description`, site `kickstarter`, name `Description`; decide whether to trim known trailing sub-pages like `/description` and `/posts` from the path for known sites, implement the decision and test it: it should, because the canonical project URL is `/projects/{creator}/{slug}`); host case (`HTTPS://WWW.KICKSTARTER.COM/...`); apex vs `www.`; trailing slash; unknown host => `manual`; look-alike hosts => `manual`; `null` for `javascript:alert(1)`, `ftp://x.test/a`, `not a url`, `''`, a URL with embedded username and password (built by concatenation with the pragma), and a 3000-character URL.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Analyse campaign URLs for site and name`).

---

### Task 3: Prefill and canonical storage

**Files:**
- Modify: `app/Http/Controllers/CreateCampaignController.php`, `app/Http/Requests/StoreCampaignRequest.php`, `app/Actions/CreateCampaignAction.php`, `resources/views/campaigns/create.blade.php`
- Create: `tests/Feature/CampaignPrefillTest.php` (and extend `tests/Feature/CampaignCreateTest.php` only where an existing assertion must change)

Behaviour:
- `GET /campaigns/create` accepts optional query parameters `url`, `name`, `photo` (also `creator`, `category`). The controller builds defaults with `Validator::make($request->query(), rules)->valid()` (rules: `url` => `url:http,https|max:2048`, `photo` => `url:http,https|max:2048`, `name`/`creator`/`category` => `string|max:255`); invalid parameters are silently dropped, never an error page. When `url` is given, `AnalyseCampaignUrlAction` supplies the canonical `url` and, only if `name` was not given, the suggested `name`. The user's `home_currency` is the default `currency` (when set). Defaults reach the view as an array; the form uses `old('field', $defaults['field'] ?? '')`.
- The create page gets a small GET form at the top: "Paste a project URL" (`name="url"`) that reloads the page prefilled (`method="GET"`, action `campaigns.create`), plus a hint pointing at the bookmarklet on the Settings page (Task 4 adds that link; use plain text until then).
- The manual form gains a hidden `photo` field carrying the prefilled `photo` value (validated).
- `StoreCampaignRequest`: `url` => `required|url:http,https|max:255`, new `photo` => `nullable|url:http,https|max:1024` (`campaigns.photo` is `varchar(255)`: keep it ≤ 255, adjust to `max:255`).
- `CreateCampaignAction`: runs `AnalyseCampaignUrlAction` on the submitted URL; uses the canonical URL for the `firstOrCreate` lookup **and** for storage; sets `site` from the analysis (never from a request field); a URL the analysis rejects falls back to the validated input with `site` `manual` (cannot happen for `url:http,https`, but keep it total).

- [ ] **Step 1: Failing tests** (`CampaignPrefillTest`, all HAND-COMPUTED): prefill from `?url=...&name=...` renders those values in the inputs, escaped (put `"><script>alert(1)</script>` in `name` and assert it is not rendered raw); prefill from only a Kickstarter URL suggests the slug-based name and canonical URL; an invalid `photo` (`javascript:alert(1)`) and an over-long `name` are dropped without an error; `home_currency` becomes the default currency; guests/unverified are redirected. Store tests: a submitted Kickstarter URL with `?ref=x#y` is stored canonical with `site` `kickstarter`; submitting the same URL again with a different query string **reuses** the campaign and redirects to its pledge form (no duplicate); an unknown host is stored with `site` `manual`; a `javascript:alert(1)` URL and a `data:` URL fail validation and create nothing; a `photo` of `javascript:...` fails validation; a smuggled `site` field in the request is ignored (the stored `site` still comes from the URL).
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS** (existing `CampaignCreateTest` must stay green; adjust a test only where the new canonical-URL behaviour legitimately changes its expectation, and say so in the commit message); full CI set including `npm run build`. **Step 5: Commit** (`🎇 Prefill and canonicalise the add-campaign form`).

---

### Task 4: The bookmarklet

**Files:**
- Create: `app/Support/BookmarkletScript.php`, `tests/Unit/BookmarkletScriptTest.php`, `tests/Feature/BookmarkletSettingsTest.php`
- Modify: `app/Http/Controllers/ShowAccountSettingsController.php`, `resources/views/account/settings.blade.php`, `resources/views/campaigns/create.blade.php` (link the hint to Settings)

`BookmarkletScript::for(string $createUrl): string` returns a single-line `javascript:` URL that, when run on a project page, collects (each optional, truncated to 255/2048 chars): canonical URL (`link[rel=canonical]` href, else `location.href`), title (`meta[property="og:title"]` content, else `document.title`), image (`meta[property="og:image"]` content), then does `location.href = <createUrl> + '?' + new URLSearchParams({url, name, photo})`. The create URL is injected with `json_encode` (so it can never break out of the string literal). It uses no external script, no `eval`, no network calls, and reads nothing but those metadata tags.

- [ ] **Step 1: Failing tests.** Unit: the output starts with `javascript:`, contains the create URL exactly once, survives a hostile `$createUrl` like `https://x.test/'";alert(1);//` (the string literal stays closed: assert that after decoding, removing the one JSON-encoded occurrence leaves no unescaped quote from the input), contains none of `eval(`, `fetch(`, `XMLHttpRequest`, `<script`, and contains a newline-free body. Feature: the settings page shows a link whose `href` is that bookmarklet (assert the `href` attribute contains `javascript:` and `og:title`) with the instructions "drag this to your bookmarks bar", rendered only for signed-in verified users, and the page still passes the existing `AccountSettingsTest`.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement.** `ShowAccountSettingsController` passes `bookmarklet => BookmarkletScript::for(route('campaigns.create'))`; the view renders `<a href="{{ $bookmarklet }}" class="...">Add to Materialistic</a>` (Blade's `{{ }}` entity-encoding is correct inside an `href` attribute: browsers decode entities in attribute values; add a feature test that the unescaped `javascript:` link text does not appear in the raw HTML as an unescaped `"` break). **Step 4: Run, expect PASS**; full CI set including `npm run build` and `npx biome ci resources/`. **Step 5: Commit** (`🎇 Add an add-campaign bookmarklet`).

---

### Task 5: Docs, spec, changelog, push

- [ ] **Step 1:** `.documentation/adding-campaigns.md` (per `.ai/guidelines/documentation.md`): the two ways to add a campaign (paste a URL, or use the bookmarklet), what is guessed and what is left to the user (target, currency, status, category, country, creator), the security rules above, and the **evidence section** from this plan's "Why not scrapers" (so nobody re-attempts scraping without checking), including that the old reward picker is gone because it needed scraping, and that "Backerkit" campaigns get `site = backerkit` from the URL.
- [ ] **Step 2:** In `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`, replace the scrapers bullets (Decisions, Behaviour and Open items) with: "Adding campaigns: manual form with URL prefill and a browser bookmarklet; server-side scraping dropped (sites block automated requests with Cloudflare challenges; see plan 5)". Use the Edit tool.
- [ ] **Step 3:** CHANGELOG entry under Unreleased/Added: "Add-campaign helpers: URL prefill, canonical campaign URLs, `site` derived from the URL, and a browser bookmarklet (server-side scrapers are not included: the sites block them)."
- [ ] **Step 4:** Full CI set + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 5:** Commit (`📖 Document adding campaigns`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
- [ ] **Step 6 (report, not code):** state plainly that the bookmarklet's metadata reading has been tested only in unit tests (script text) and not in a real browser on a real project page.
