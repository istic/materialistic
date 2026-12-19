# Materialistic Laravel Rebuild: Plan 8 (Bring Back the Original Look) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Restore the original app's colours, logo and icons on the existing Tailwind v4 setup (decided with the owner: a theme port, not a switch to Bootstrap).

**Source of truth (read from the original's own files, 2026-12-19):** the original ran Bootstrap 3.0.2 with the Bootswatch **Simplex** theme plus `materialistic.css`. A copy of the theme is in the session scratchpad at `/tmp/claude-1000/s/042183657194/scratchpad/orig-css/bootstrap.css` (and `materialistic.css` next to it); if that is gone, re-download them from `https://material.istic.net/assets/css/bootstrap.css` and `.../materialistic.css` (public static files, no login). Facts already extracted:
- Red `#d9230f` (navbar `.navbar-inverse` background; border `#a91b0c`); page background `#f7f7f7`; body text `#333`, Helvetica Neue/Helvetica/Arial 13px; headings and the navbar use **Josefin Sans** (weights 300/400/700); in-content links are red.
- Buttons: success green (gradient `#5de100` / `#3d9400` at 6% / `#358000`), danger orange (about `#d9831f`), default dark grey (gradient `#6d7070` / `#474949` at 6% / `#3d3f3f`), info blue (`#029acf`), warning purple (`#9b479f`). Read the exact gradients and hover/border colours from the theme file.
- Footer (`materialistic.css`): black background, white text, links `#d9230f`, and the "Istic" link in **Comfortaa**, colour `#FFD300`. `body { padding-top: 70px }` under a fixed-top navbar.
- The page layout: a fixed red navbar with the gift-box logo (`gift-icon.png`, height 40) then, in order, **Stats, Campaigns, By Category, Monthly Spend, Lateness**; on the right the deadline toggle (label "Using original times" / "Using reasonable times") and **Profile**. No Logout in the bar (it lives on the Profile page; owner's decision). Pages use Bootstrap-style tabs and small button groups; the Campaigns list has Waiting (clock icon) / Complete (tick) / Failed (cross) tabs and per-row **Arrived** (gift icon, green), **Failed** (cross icon, orange) and **Edit** (edit icon, dark) buttons.
- Icons were Glyphicons Halflings: stats, list, book (By Category), calendar (Monthly Spend), time (Lateness and the toggle), user (Profile), log-out, ok, remove, gift, edit, plus plane/home/log-in unused or minor. The font files and images are in git history: `git show 3bd2b63^:htdocs/assets/fonts/glyphicons-halflings-regular.woff` (and `.ttf`), `git show 3bd2b63^:htdocs/assets/img/gift-icon.png`. Glyphicon codepoints: take them from the `.glyphicon-<name>:before { content: "\e..." }` rules in the theme file (do not guess them).

**Accessibility rule:** keep the original colours except where text would fall below WCAG AA contrast (4.5:1 for small text). Known cases: the original's inactive nav links (`#fac0ba` on red, about 3:1) become white; check the footer red `#d9230f` on black (about 4.2:1) and the yellow-on-black link, and use the nearest lighter tint if below 4.5:1. List every such deviation in your report. Icons are decorative: `aria-hidden="true"` next to a text label.

**Tech:** Tailwind v4 (CSS-first `@theme` in `resources/css/app.css`), Vite, Blade. Self-host the fonts through npm (`@fontsource/josefin-sans`, `@fontsource/comfortaa`), **no requests to Google Fonts** at runtime. No new JavaScript is needed.

**Conventions:** `.ai/guidelines/*.md` (read testing.md first), `.claude/skills/laravel-best-practices`. Tests: `test('it ...')`, `Pest\Laravel` functions, no helpers/beforeEach, factories only. No logic in Blade.

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` and `npm run build`. Commit messages end with BOTH trailer lines `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` and `Claude-Session: https://claude.ai/code/session_01VRZvsPWEKe2eCMSxL8ZZKc`. Never stage `.claude/settings.json`.

---

## File structure

- `resources/css/app.css` (theme tokens, fonts, glyphicon font-face and the few glyph rules, small component classes)
- `resources/fonts/glyphicons-halflings-regular.{woff,woff2?,ttf}` (restore from history; woff and ttf are enough)
- `public/images/gift-icon.png`
- `resources/views/components/layouts/{app,public,auth}.blade.php`, `resources/views/partials/footer.blade.php`, `resources/views/components/icon.blade.php` (a tiny `<x-icon name="stats" />` component rendering `<span class="glyphicon glyphicon-stats" aria-hidden="true"></span>`)
- Views touched for buttons/tabs/links: `pledges/{index,delivery,create,edit,_form}`, `campaigns/create`, `dashboard/*`, `profile`, `account/passkeys`, `auth/*`, `admin/users`, `home`, `docs/*`
- Tests touched only where an assertion is about nav labels or classes
- `.documentation/look-and-feel.md`; `CHANGELOG.md`

---

### Task 1: Theme foundation (tokens, fonts, icons, component classes)

**Files:** `resources/css/app.css`, `package.json`/lockfile, `resources/fonts/*`, `public/images/gift-icon.png`, `resources/views/components/icon.blade.php`, `tests/Feature/IconComponentTest.php`

- [ ] **Step 1: Failing test** `tests/Feature/IconComponentTest.php`: rendering `<x-icon name="stats" />` (use `Blade::render`) outputs a `span` with classes `glyphicon glyphicon-stats` and `aria-hidden="true"`; a name that is not a known icon throws (so typos fail in tests rather than rendering a blank square). The known names are exactly the ones this plan uses: `stats list book calendar time user log-out ok remove gift edit`.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement.**
  - `npm install @fontsource/josefin-sans @fontsource/comfortaa`; import the needed weights in `app.css` (`300 400 700` for Josefin Sans, `400 700` for Comfortaa; latin subset files are enough).
  - Restore the Glyphicons font files from git history into `resources/fonts/` and the gift icon into `public/images/gift-icon.png` (binary restores via `git show REV:path > file` are fine; verify the file headers).
  - In `app.css`: `@theme` tokens (`--color-brand: #d9230f; --color-brand-dark: #a91b0c; --color-page: #f7f7f7; --color-ink: #333; --color-success: ...; --color-danger-orange: ...; --color-info: #029acf;` using the exact theme values), `--font-sans` Helvetica stack, `--font-display` Josefin Sans, `--font-logo` Comfortaa; `body` 13px on `--color-page`; `@font-face` for Glyphicons Halflings pointing at the restored files (Vite resolves relative `url()`); a `.glyphicon` base rule (`font-family`, `font-style: normal`, `line-height: 1`, `display: inline-block`, `position: relative; top: 1px`) and one `.glyphicon-<name>::before { content: "\e..." }` rule per icon in the list above, codepoints taken from the theme file.
  - `@layer components`: `.btn` (inline-flex, 4px radius, normal weight, 1px border), size `.btn-xs`, and the colour variants `.btn-success`, `.btn-danger` (orange), `.btn-default` (dark grey), `.btn-info`, `.btn-primary` (brand red) with the theme's gradients/borders/hover states and white text; `.btn-group` (joined buttons: shared borders, rounded outer corners only); `.nav-tabs` / `.nav-tabs-item` with the original look (active tab: `#f7f7f7` background, `#ddd` border, bottom border transparent, text `#555`; inactive: brand-red text); `.table-clean` (no vertical rules, `2px solid #ddd` under the header, `1px solid #ddd` row separators); a base style so in-content links (`main a:not(.btn)`) are brand red with underline only on hover.
  - `resources/views/components/icon.blade.php`: `@props(['name'])`, validates against the known list (throw `InvalidArgumentException` otherwise), outputs the span.
- [ ] **Step 4: Run, expect PASS**; full CI set + `npm run build` (the build must emit the font files; check `public/build/assets` has the woff). **Step 5: Commit** (`🖼️ Add the original theme tokens, fonts, icons and button styles`).

---

### Task 2: Navigation, logo and footer (all three layouts)

**Files:** `components/layouts/{app,public,auth}.blade.php`, `partials/footer.blade.php`, tests that assert nav labels

Behaviour:
- **App layout:** a fixed-top red navbar (`bg-brand`, bottom border `brand-dark`, Josefin Sans), the logo image (`/images/gift-icon.png`, `height 40`, with `alt="Materialistic"`) linking to `/my/stats`; items in order with icons and the original labels: `<x-icon name="stats" /> Stats`, `list` Campaigns, `book` By Category, `calendar` Monthly Spend, `time` Lateness. Right-hand group: the deadline toggle as a POST button styled as a link with the `time` icon and the label **"Using original times"** / **"Using reasonable times"** (replace "Deadlines: Original|Reasonable"), then `user` Profile. Inactive items white; the current page's item has a darker pill (`bg-brand-dark/60` or similar) and is marked `aria-current="page"` (compute "current" in the layout from `request()->routeIs(...)` into a prepared array in a View Composer or a small `NavigationItems` support class, not in Blade conditionals). The page gets `pt-[70px]` to clear the fixed bar. On narrow screens the items wrap (no JS collapse).
- **Public and auth layouts:** the same red bar with the logo and app name (and the public layout's About/Terms/Cookies/Colophon links and Sign in/Register buttons as today), and the shared footer.
- **Footer partial:** a full-width black bar, centred: `Colophon — Terms & Privacy — Cookies — About — © Istic 2013-{year}` with the four page links in brand red (contrast-checked, see header), "© Istic" with the year range as a link to `https://istic.net/` in Comfortaa, `#FFD300` (contrast-checked). The links keep their current routes and the existing footer tests' expectations (the four links and the year range) must still pass.
- Page headings stay `<h1>` but use the display font.

- [ ] **Step 1: Failing tests (update existing ones first):** nav shows the five labels in order plus "Using original times" and "Profile", the toggle label flips to "Using reasonable times" after the toggle POST, the logo image with alt text is present, `aria-current="page"` is on the item for the current route (test with `/my/stats` and `/my/projects`), the footer has the four links in the original order and the year range, the public and auth layouts render the logo, and no page requests `fonts.googleapis.com` (assert on the rendered HTML of a few pages). Update `ReasonableToggleTest`, `DocPagesTest` and any test that asserted the old toggle text or footer order, saying so in the commit message.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set + `npm run build`. **Step 5: Commit** (`🖼️ Restore the red navbar, logo and footer`).

---

### Task 3: Apply the look to the pages

**Files:** the views listed in the file structure; tests only where a class or label assertion breaks

- **Campaigns list (`pledges/index`):** tabs become `.nav-tabs` with icons: `time` Waiting (n), `ok` Complete (n), `remove` Failed (n); the table gets `.table-clean`; per row a `.btn-group` of three `.btn-xs` buttons: **Arrived** (`.btn-success`, `gift` icon, link to the delivery form), **Failed** (`.btn-danger`, `remove` icon, the existing PATCH form), **Edit** (`.btn-default`, `edit` icon); Reset (Complete/Failed tabs) as a `.btn-default .btn-xs` with the `remove`... use the `time` icon. Keep every existing label and behaviour (tests assert them).
- **Delivery form, pledge forms, campaign create, profile, passkeys, admin users, auth pages:** primary submit buttons become `.btn .btn-primary` (brand red), secondary ones `.btn-default`, destructive ones `.btn-danger`; replace the remaining ad-hoc grey/black button classes; form cards keep their layout but use `border-[#ddd]` and the page background; the Profile page's **Log out** is a `.btn-default` with the `log-out` icon, Admin link with `user`... use `list`; Manage passkeys with no icon.
- **Dashboard pages:** headings in the display font; the lateness/by-month wrappers unchanged; tab links on the lateness page ("All | Delivered | In Flight") unchanged; stats tables use `.table-clean`.
- **In-content links:** remove explicit `underline` utility classes on in-content links (the base style handles colour and hover underline) but keep underlines inside long-form text on the docs pages (`docs/*` prose keeps underlined links for readability).
- **Chart colours:** leave the Chart.js colours alone (the original used the plain green/blue/red defaults).

- [ ] **Step 1: Failing tests:** the Campaigns page shows the three tabs with their icon classes and counts, each row has the three buttons with the right button and icon classes and Failed is hidden on the Failed tab (reuse the existing assertions, add class checks), the profile page's Log out button and primary Save buttons carry the `btn` classes, and a sweep test that renders the main pages (stats, campaigns, by category, monthly spend, lateness, profile, passkeys, add campaign, login) and asserts none of them contains the old utility palette for buttons (`bg-gray-900`) so nothing was missed. Keep existing behaviour tests green.
- [ ] **Step 2: Run, expect FAIL. Step 3: Implement. Step 4: Run, expect PASS**; full CI set + `npm run build`. **Step 5: Commit** (`🖼️ Apply the original look to the pages`).

---

### Task 4: Docs, changelog, push

- [ ] **Step 1:** `.documentation/look-and-feel.md`: where the palette and fonts come from (the original's Bootswatch Simplex theme, with the two files used), the token and component-class names, how to add an icon (add its codepoint rule to `app.css` and its name to the `x-icon` list), self-hosted fonts (no Google Fonts), and the list of **contrast deviations** from the original colours with the measured ratios.
- [ ] **Step 2:** CHANGELOG entry under Unreleased: "Restored the original look: red navbar with the gift-box logo, Glyphicons, Josefin Sans/Comfortaa (self-hosted), original button and tab styles."
- [ ] **Step 3:** Full CI set + `npm run build` + `composer audit` + `npm audit`. Expected: all green.
- [ ] **Step 4:** Commit (`📖 Document the look and feel`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host": do not change workflows or repo variables.
- [ ] **Step 5 (report):** list the contrast deviations with measured ratios, every existing test you changed and why, and state that nothing was checked in a real browser (the controller does that).
