# Materialistic: Laravel rebuild

Rebuild the bitrotted CodeIgniter 3 app (crowdfunding backer's tracker) on
`istic/laravel-starter-kit` (Laravel 13), in this repo, on branch `laravel-rebuild`.

## Decisions

- **Location:** this repo. Starter kit files replace the CodeIgniter tree
  (`application/`, `htdocs/`, `etc/`, `Vagrantfile`, old composer/npm files).
  `data/schema.sql` moves to `docs/legacy/`. Old code stays in git history.
- **Auth:** Laravel Fortify (headless, Blade views) with passkeys enabled by default: login, registration, email verification,
  password reset. Single `web` session guard. No Sanctum/API (unlike thalium,
  which needs it only for its iOS app).
- **Authorization:** `spatie/laravel-permission`. Roles `admin` and `user` seeded;
  `is_admin` is replaced by the `admin` role. Access is enforced with
  Gates/Policies and `can:`/`role:` route middleware, not a second auth guard.
- **Frontend:** Blade + Tailwind (hand-written Fortify views), Chart.js for charts.
  Passkeys use Fortify's built-in support and the `@laravel/passkeys` JS client;
  2FA and profile/password-update UI are off for now.
- **Data:** existing MySQL data is imported; the new schema is idiomatic Laravel.
- **Adding campaigns:** manual form with URL prefill and a browser bookmarklet;
  server-side scraping dropped (sites block automated requests with Cloudflare
  challenges; see plan 5).
- **Features kept:** currency conversion, admin role, pronouns.
  **Dropped:** in-app notifications (table, model, UI).
- **Mail:** Laravel mail config replaces the Postmark library.

## Data model

- `users`: standard Laravel columns + `pronoun` (backed enum). `avatar_id` dropped.
- `campaigns`: name, url, site, target, pledged, currency, status (enum:
  live, successful, failed, suspended, deleted, canceled), creator, category,
  photo, country, backer_count, start/end/checked dates, timestamps.
  Legacy `vitality` dropped (derivable from `status`).
- `pledges`: user_id, campaign_id (FKs), backing_tier, description, value,
  delivered (enum: No, Partially, Yes), date_promised, date_reasonable,
  date_delivered, timestamps.
- `campaign_logs`, `pledge_logs`: child tables (entry, timestamps).
- `exchange_rates`: date (unique), base (3-char), rates (JSON).
- spatie tables: roles, permissions, model_has_roles, etc.

## Legacy importer

`php artisan materialistic:import-legacy {connection}`: idempotent, preserves
legacy IDs, maps `is_admin=1` to the `admin` role, converts legacy datetime
columns, drops `notification` rows. Password hashes: carry over if Laravel can
verify them; otherwise rehash on first successful login via a legacy check,
and if that is impossible, mark the user for forced password reset.

## Behaviour

- `CampaignController`, `PledgeController`: resource controllers behind `auth`;
  `PledgePolicy`/`CampaignPolicy` restrict users to their own pledges.
- `DashboardController`: `/my/stats`, `/my/in-flight`, `/my/by-category`,
  `/my/by-month`, `/my/by-lateness[/{x}]`, `/my/projects` (old URLs preserved).
- `/admin/users` (list, grant, revoke) gated by `can:admin.access` (admin role).
- `CampaignSource` interface with Kickstarter, Indiegogo, Fig drivers.
- `CurrencyConverter` service; scheduled daily command fetches
  Openexchangerates (key in `.env`) into `exchange_rates`.
- Static docs pages (`/docs/{page}`).
- Static pages ported from the old app (About, Colophon, Terms, Cookies).

## Testing and quality

Pest feature tests: auth, roles/policies, pledge CRUD and ownership, dashboards,
importer (fixture legacy DB), campaign URL analysis and bookmarklet, currency.
Pint, Larastan and Biome stay green. CHANGELOG updated under Unreleased.
Draft PR via `gh pr create --draft`.

## Findings from the real backup (data/materialistic.sql, gitignored)

- Password hashes are `hash:sha1:` + `sha1(encryption_key . password)`, a
  global-salt SHA1. The importer takes the legacy key from
  `LEGACY_ENCRYPTION_KEY` in `.env`. On first login the legacy hash is verified,
  the password is rehashed with Laravel's hasher, and the legacy hash is
  discarded. Users who never log in keep a legacy hash; those with no key
  available get a forced reset.
- `pledge.is_delivered` has a fourth value, `Failed`: the delivered enum is
  No, Partially, Yes, Failed.
- `user.home_currency` exists (not in `schema.sql`): kept on `users`.
- Campaign/pledge/log tables are `latin1`; the importer must convert text to
  UTF-8 (users table is already utf8).
- `notification` and `vitality` are dropped as decided.
- `currency_conversion` has about 400 daily rows: imported into `exchange_rates`.

### Dry run result (2026-12-18, counts only)

Real backup loaded into a scratch MariaDB 11.8 container and imported into a
throwaway SQLite DB: 18 users, 811 campaigns, 384 pledges, 396 exchange rates
(398 legacy rows; 2 share a date). `campaign_log` and `pledge_log` are empty.
Text encoding is clean (0 mojibake, 37 genuine non-ASCII names). All 18 users
have `hash:sha1:` hashes. The legacy data has **no admins**: grant the `admin`
role by hand after import. The importer refuses to run if a different account
already holds a legacy user ID, and never modifies already-imported users.

## Open items

- Adding campaigns: server-side scraping dropped (see plan 5); the bookmarklet
  needs trying in a real browser.
