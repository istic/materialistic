# Materialistic Laravel Rebuild: Plan 6 (Public Pages and Admin Users) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Port the old static pages (About, Colophon, Terms & Privacy, Cookies) and the guest front page, replace the kit's closure routes with controllers, and add a minimal admin area for managing who is an admin.

**What the old app actually had:** four static views (`docs/about|colophon|cookies|terms`, served at `/docs/{page}`; the guest front page was `docs/about`) and an `ADMIN_Controller` that **no controller ever extended**; `is_admin` only switched on the debug profiler. So the "admin area" is new: it replaces granting the `admin` role through tinker.

**Architecture:** one invokable `ShowDocPageController` (route constraint to the four known page names) and `ShowHomeController` (guests see About with sign-in/register links, signed-in users go to the dashboard) rendering Blade views in a new public layout; `/admin/users` (list, grant, revoke) behind `['auth','verified','can:admin.access']` using the existing spatie `admin` role and `App\Enums\Role`.

**Content rule:** port the old text verbatim except where it is now factually wrong (tech stack on About; cookie names and analytics on Cookies; the copyright year range). **Terms & Privacy and Cookies are legal-style text: do not rewrite or "improve" them.** List every change you make in your report so the author can review them.

**Tech Stack:** Laravel 13, Blade + Tailwind, spatie/laravel-permission, Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers/beforeEach, factories only).

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`. **Conventions:** `.ai/guidelines/*.md` (invokable single-action controllers, Form Requests with `authorize()`, `$request->validated()`, actions with `execute()`, no closure routes, no logic in Blade), `.claude/skills/laravel-best-practices` (eager load; `Model::preventLazyLoading` is on).

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views change). Commit messages end with the two trailer lines `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` and `Claude-Session: https://claude.ai/code/session_01VRZvsPWEKe2eCMSxL8ZZKc`. Never stage `.claude/settings.json`. The detect-secrets hook flags credential-looking strings: build such strings by concatenation and mark the line `// pragma: allowlist secret`.

---

## File structure

- `app/Http/Controllers/{ShowHomeController,ShowDocPageController,ShowVersionController}.php`
- `app/Http/Controllers/Admin/{ListUsersController,GrantAdminController,RevokeAdminController}.php`; `app/Http/Requests/Admin/{GrantAdminRequest,RevokeAdminRequest}.php`; `app/Actions/{GrantAdminAction,RevokeAdminAction}.php`
- `resources/views/components/layouts/public.blade.php`; `resources/views/partials/footer.blade.php`; `resources/views/docs/{about,colophon,cookies,terms}.blade.php`; `resources/views/home.blade.php`; `resources/views/admin/users.blade.php`; nav/footer edits in `resources/views/components/layouts/{app,auth}.blade.php`
- `routes/web.php`; `.documentation/{docs-pages,admin-users}.md`; `CHANGELOG.md`; `README.md`
- Tests under `tests/Feature/`

---

### Task 1: Public layout, doc pages and the home page

**Files:**
- Create: `ShowHomeController`, `ShowDocPageController`, `ShowVersionController`, `layouts/public.blade.php`, `partials/footer.blade.php`, the four `docs/*.blade.php`, `home.blade.php`, `tests/Feature/DocPagesTest.php`
- Modify: `routes/web.php`, `layouts/app.blade.php` (footer partial + nothing else yet)

Behaviour:
- `GET /docs/{page}` where `page` is constrained to `about|colophon|cookies|terms` (anything else is a 404 from the route constraint). Public: no auth. Renders `docs.{page}` in `x-layouts.public`; the page title comes from the page (About, Colophon, Terms & Privacy, Cookies).
- `GET /` (`ShowHomeController`): signed-in users are redirected to `route('dashboard')`; guests get `home.blade.php` = the About text plus Sign in / Register buttons. Remove the kit's `welcome` closure route and the kit's welcome view if nothing else uses it; the kit's `ExampleTest` (GET `/`) must stay green for guests.
- `GET /version` becomes `ShowVersionController` (same JSON as now: `response()->json(config('version'))`, route name `version` kept); the kit's `VersionEndpointTest` must stay green untouched.
- Public layout: header with the app name linking to `/`, links About / Terms & Privacy / Cookies / Colophon, and Sign in / Register (guests) or Dashboard (signed in); the footer partial has those four links and "© Istic 2013-{current year}" (compute the year in the partial via `now()->year`; the app layout and the guest `auth` layout also include it).
- Port the four pages from the old views: `git show 3bd2b63^:application/views/docs/<page>.php` (strip the PHP/Bootstrap markup, keep the headings, paragraphs and lists as Tailwind-styled HTML). Allowed factual edits ONLY: About's "What's it built on" now names PHP, Laravel, MySQL, Tailwind and Chart.js (drop CodeIgniter, Bootstrap, Bootswatch); Cookies: replace the `ci_sesssion` session-cookie description with Laravel's session cookie (`materialistic-session`, required, cannot be opted out of) and `XSRF-TOKEN` (CSRF protection), add the optional "remember me" cookie (`remember_web_*`) set only when the box is ticked at sign-in, and replace the Google Analytics `__utm` paragraph with a Matomo paragraph shown **only when analytics is enabled** (`filled(config('services.matomo.url'))`, passed from the controller as a boolean; read the kit's Matomo config for the exact key); Colophon: keep as is except any technology it names that is no longer true (report what you changed). Terms & Privacy: verbatim, no edits except the footer year.

- [ ] **Step 1: Failing tests** (`DocPagesTest`, hand-computed): each of the four pages returns 200 for a guest and shows its heading; an unknown page (`/docs/nope`) and a path-traversal-looking one (`/docs/..%2Fterms`) are 404; the pages work for a signed-in user too; `/` for a guest shows the About text and sign-in/register links; `/` for a signed-in verified user redirects to `/dashboard`; the About page no longer mentions CodeIgniter or Bootstrap; the Cookies page names `materialistic-session` and `XSRF-TOKEN` and does not mention `ci_sesssion` or Google Analytics; with `services.matomo.url` set the Cookies page mentions Matomo, and without it does not; the footer on a public page, the app layout (signed in) and the login page shows the four links and the current year range; `GET /version` still returns the JSON keys (the existing test covers this; add an assertion only if cheap).
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS** (kit tests `ExampleTest` and `VersionEndpointTest` untouched and green); full CI set including `npm run build`. **Step 5: Commit** (`🎇 Add public pages and the guest front page`).

---

### Task 2: Admin user management

**Files:**
- Create: `Admin/ListUsersController`, `Admin/GrantAdminController`, `Admin/RevokeAdminController`, `Admin/GrantAdminRequest`, `Admin/RevokeAdminRequest`, `GrantAdminAction`, `RevokeAdminAction`, `resources/views/admin/users.blade.php`, `tests/Feature/AdminUsersTest.php`
- Modify: `routes/web.php`, `layouts/app.blade.php` (an "Admin" nav link shown only with `@can('admin.access')`)

Behaviour:
- Routes, in one group with middleware `['auth', 'verified', 'can:admin.access']` and prefix `admin`: `GET /admin/users` (`admin.users.index`), `POST /admin/users/{user}/admin` (`admin.users.grant`), `DELETE /admin/users/{user}/admin` (`admin.users.revoke`).
- Index: paginated (25 per page, newest first), columns name, email, verified (yes/no), role (admin/user badge), pledge count, joined date. **Eager load** `roles` and use `withCount('pledges')` (lazy loading is prevented in this app; the test must catch an N+1).
- Grant: `GrantAdminAction::execute(User $user): void` assigns `Role::Admin` (idempotent: granting an existing admin changes nothing and is not an error). Revoke: `RevokeAdminAction::execute(User $actor, User $user): void` removes `Role::Admin` and ensures the target keeps the `user` role; **refuses to revoke the actor's own admin role** (throws a domain exception that the request/controller turns into a redirect back with an error message). Because the actor is always an admin, this also guarantees there is always at least one admin. Both requests' `authorize()` check `$this->user()->can('admin.access')` (defence in depth behind the route middleware). Redirect back to the list with a `status` flash on success. Log each change with `Log::info('admin role changed', ['actor' => id, 'target' => id, 'granted' => bool])` (ids only, no emails).
- Verified-but-unverified users still appear in the list; granting admin to an unverified user is allowed (they cannot use it until they verify, because the route group requires `verified`).

- [ ] **Step 1: Failing tests** (`AdminUsersTest`, hand-computed): an admin sees the list with every user's name, email and pledge count; a plain user gets 403 on all three routes and a guest is redirected to login and an unverified admin to `/email/verify`; granting makes the target pass `hasRole('admin')` and is idempotent (call twice); revoking removes admin and the target still `hasRole('user')`; an admin revoking their **own** admin role is refused with an error and keeps the role, including when they are the only admin; revoking another admin works; grant/revoke for a nonexistent user id 404s; non-admin users cannot grant themselves admin by crafting the POST (403 and unchanged roles); the list runs in a constant number of queries regardless of user count (assert with `DB::getQueryLog()` for 3 and for 30 users, same count) and the page renders under `Model::preventLazyLoading`; the nav shows the "Admin" link only for admins; log entries contain ids but no email addresses.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set including `npm run build`. **Step 5: Commit** (`🎇 Add admin user management`).

---

### Task 3: Docs, spec, changelog, push

- [ ] **Step 1:** `.documentation/docs-pages.md` and `.documentation/admin-users.md` (per `.ai/guidelines/documentation.md`): routes, who can do what, the "no self-revoke" rule and why at least one admin always exists, how the very first admin is created (`php artisan tinker` then `User::where('email', ...)->first()->assignRole('admin')`, since the legacy data contains none; mention it is a one-time bootstrap), and for the pages: where the text came from, and the list of edits you made to the old text.
- [ ] **Step 2:** README: replace the tinker-only admin instruction with "the first admin is granted in tinker; after that use `/admin/users`". Use the Edit tool.
- [ ] **Step 3:** In `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md` update the admin bullet ("`/admin` area gated by `can:admin.access`") to what was built (`/admin/users`: list, grant, revoke) and add "Static pages ported from the old app (About, Colophon, Terms, Cookies)".
- [ ] **Step 4:** CHANGELOG entry under Unreleased/Added: "Public pages (About, Colophon, Terms & Privacy, Cookies) and guest front page; the kit's closure routes are now controllers; `/admin/users` for granting and revoking the admin role."
- [ ] **Step 5:** Full CI set + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 6:** Commit (`📖 Document public pages and admin users`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
- [ ] **Step 7 (report, not code):** list every edit made to the ported page text (About, Cookies, Colophon, footer year) so the author can review them; state that Terms & Privacy was ported verbatim.
