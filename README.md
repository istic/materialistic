# Materialistic

The crowdfunding backer's tracker: keep track of the campaigns you've backed,
what you pledged, and whether (and how late) the rewards turned up.

Laravel 13, rebuilt from [istic/laravel-starter-kit](https://github.com/istic/laravel-starter-kit)
(the original was CodeIgniter 3; its last release is the `codeigniter-final` tag).
Sign-in is Laravel Fortify with passkeys; roles use `spatie/laravel-permission`
(`admin`, `user`).

## Quick start

```bash
composer setup            # install, .env, key, migrate, npm build
php artisan db:seed --class=RoleSeeder
php artisan serve         # passkeys need localhost or HTTPS, and APP_URL to match
```

`composer.json` requires `ext-opentelemetry` (backend tracing). Install it
(`pecl install opentelemetry`) or run Composer with
`--ignore-platform-req=ext-opentelemetry`. The production image installs it itself.

## Importing the legacy CodeIgniter database

1. Load the old dump into any MariaDB/MySQL database.
2. Set `LEGACY_DB_*` (connection) in `.env`, and `LEGACY_ENCRYPTION_KEY` to the
   old app's `encryption_key` so old `hash:sha1:` passwords keep working. If the old
   app had no key (an empty `encryption_key`, so plain `sha1(password)`), set it to an
   empty value (`LEGACY_ENCRYPTION_KEY=`); leave the variable out entirely to disable
   legacy password checks.
3. `php artisan migrate && php artisan db:seed --class=RoleSeeder`
4. `php artisan materialistic:import-legacy`

The import is safe to re-run (already imported users are never modified) and
refuses to run if a different account already holds a legacy user ID. Legacy
passwords are upgraded to Laravel hashes on each user's first successful login.
Nobody is an admin after import: the first admin is granted in
`php artisan tinker` (`User::find($id)->assignRole('admin')`); after that use
`/admin/users` to grant and revoke the role.

After importing, convert the oldest pledges with `php artisan rates:backfill
--limit=100` (by default only campaign end dates older than the first stored rate;
add `--all` for exact rates for every date; each date costs one Open Exchange
Rates request, so it needs `OPENEXCHANGERATES_APP_ID`). Until then
pledges from before the earliest stored rate use the nearest rate.

## Using the app

Users manage their details, email, password, passkeys and (for admins) the
`/admin/users` link on the `/profile` page. The add-campaign bookmarklet is on
the Add a campaign page. Feature notes are in `.documentation/`; plans and design
docs live in `docs/superpowers/`. Record notable changes under **Unreleased** in
[CHANGELOG.md](CHANGELOG.md), in the same PR that makes them.

## Local development

Install the [`pre-commit`](https://pre-commit.com) hooks once per clone (Pint,
PHPStan, Biome, Composer lock validation, actionlint, detect-secrets, graphify):

```bash
pre-commit install
```

For a containerised stack (app, MySQL, Redis, Mailpit) run `./vendor/bin/sail up -d`
after `composer install` (Sail's image build path lives in `vendor/`). Sessions are
Redis-backed by default (`SESSION_DRIVER=redis`, `REDIS_HOST=redis`); in production
the two are injected together by the deploy target, so treat them as a pair.

Static images belong in `resources/images` (Vite inputs), not `public/`: the deploy
only ships `public/build/assets`. See `.documentation/look-and-feel.md`.

## Testing

```bash
composer lint:check   # Pint, --test mode
composer stan         # PHPStan (Larastan), level 4
composer test         # Pest, parallel
npm run lint:check    # Biome lint
npm run format:check  # Biome format check
```

## Deployment

CI (`.github/workflows/ci.yml`) builds the production image, then deploys PRs to
staging and tagged releases to production on firth (`firth.istic.systems`), as the
`materialistic` user, using the `FIRTH_SSH_KEY` secret provisioned by
`aquarion/autopelago`. Migrations are not run by the deploy job; the image's
entrypoint runs them when `RUN_MIGRATIONS` is true.

Repo secrets and settings the workflows rely on:

- **`REBASE_TOKEN`**: a PAT with `contents:write`, `pull-requests:write` and
  `workflows:write` (the `workflow` scope for a classic PAT), used by
  `auto-rebase-dependabot.yml`, `dependabot-make-release.yml` and
  `auto-merge-dependabot.yml` because the default `GITHUB_TOKEN` can't merge PRs or
  trigger CI. Store it as both an Actions and a Dependabot secret.
- **Frontend OTEL CORS allow-list**: set `browser_otel: true` on the app's entry in
  `aquarion/autopelago`'s `host_vars/<host>/laravel_apps.yml`, or browser error
  reports fail silently.

## Version endpoint

`GET /version` returns `{"version", "pr_number", "branch"}` as JSON, sourced
from the `APP_VERSION`, `APP_PR_NUMBER`, and `APP_BRANCH` env vars via
`config('version')`.

## Matomo analytics

Set `MATOMO_URL` and `MATOMO_AUTH_TOKEN` to enable tracking. On first request,
`App\Services\MatomoService` finds the Matomo site whose main URL matches
`APP_URL` (creating it if missing), ensures every goal listed in
`config('services.matomo.goals')` exists, and caches the result for an hour.
If either env var is unset, or the Matomo API fails (logged as a warning), no
tracker is rendered.

`@include('partials.matomo')` in a layout's `<head>` loads the tracker.
`resources/js/matomo.js` exports `trackPageView`, `trackEvent` and
`trackGoal('<goal key>')` helpers; all are no-ops when Matomo is not configured.
