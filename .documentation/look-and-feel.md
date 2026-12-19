# Look and feel

The app restores the original Materialistic look on Tailwind v4 (a theme port, not a switch back to Bootstrap).

## Where the palette and fonts come from

The original ran Bootstrap 3.0.2 with the Bootswatch **Simplex** theme plus a small `materialistic.css`. Both are public static files
(`https://material.istic.net/assets/css/bootstrap.css` and `.../materialistic.css`). Values were read from those files, not from memory:
glyph codepoints, the button colours and their hover states, the tab rules and the footer rules. The theme's buttons are flat colours
(no gradients).

- Page background `#f7f7f7`, text `#333`, Helvetica Neue/Helvetica/Arial at 13px.
- Headings and the navbar use Josefin Sans (300/400/700); the footer's Istic link uses Comfortaa.
- Brand red `#d9230f` (navbar), border `#a91b0c`, link hover `#91170a`.

## Fonts and icons are self-hosted

No request goes to Google Fonts, Bunny or any CDN.

- Josefin Sans and Comfortaa come from npm (`@fontsource/josefin-sans`, `@fontsource/comfortaa`, latin subset), imported in `resources/css/app.css`.
  Vite emits the files to `public/build/assets`.
- Glyphicons Halflings (`.woff`, `.ttf`) live in `resources/fonts/`, restored from git history (`3bd2b63^:htdocs/assets/fonts/`).
  The gift-box logo is `public/images/gift-icon.png` (same source).
- The `laravel-vite-plugin` Bunny Fonts entry for Instrument Sans was removed from `vite.config.js`.

## Tokens and component classes (`resources/css/app.css`)

Theme tokens (Tailwind utilities such as `bg-brand`, `text-istic`, `border-rule`): `brand`, `brand-dark`, `brand-hover`, `brand-on-black`,
`page`, `ink`, `rule`, `success`, `danger-orange`, `info`, `default-grey`, `istic`; fonts `font-sans`, `font-display`, `font-logo`.

Component classes: `.btn` with `.btn-xs`, `.btn-primary` (brand red), `.btn-success` (green), `.btn-danger` (orange), `.btn-default` (dark grey),
`.btn-info`; `.btn-group`; `.nav-tabs` with `.nav-tabs-item` (the current tab carries `aria-current`); `.table-clean`. In-content links
(`main a:not(.btn)`) are brand red and underline on hover only. Docs prose keeps explicit `underline` classes for readability.

## Adding an icon

1. Find the codepoint in the original theme file (`.glyphicon-<name>:before { content: "\e..." }`).
2. Add a `.glyphicon-<name>::before { content: '\e...'; }` rule to `app.css`.
3. Add the name to `Icon::NAMES` in `app/View/Components/Icon.php` (unknown names throw, so typos fail in tests).
4. Use `<x-icon name="<name>" />`. Icons are decorative (`aria-hidden="true"`) and must sit next to a text label.

## Static images: use Vite, not `public/`

**Do not put image files under `public/`.** The deploy copies only
`public/build/assets` out of the container onto the host directory the web server
(firth) serves (`docker compose cp app:/var/www/html/public/build/assets ...` in
`.github/workflows/ci.yml`). Anything else in `public/` exists only inside the
container, so it answers 404 on staging and production while working locally.
That is how the logo and the site icons went missing after the first staging
deploy.

So images live in `resources/images/` and are listed as inputs in `vite.config.js`
(as the favicons in `resources/icons/` already were). Vite emits them as
`public/build/assets/<name>-<hash>.png`, and views and controllers get the URL
from `Vite::asset('resources/images/<file>')`; never `asset('images/...')`.
To add one: put the file in `resources/images/`, add it to the `input` list in
`vite.config.js`, and reference it with `Vite::asset()`. The favicon, SVG icon and
apple-touch icon links are in `partials/head-icons.blade.php`, included by all
three layouts.

`tests/Feature/StaticAssetsTest.php` fails if anything other than `build/`,
`index.php`, `robots.txt` or `.htaccess` appears under `public/`. User uploads (none
yet) would be a different case and would need `storage:link` plus a shared volume
on the host, which is an infrastructure change.

## The app icon (favicon, apple-touch and manifest icons)

Generated at build time, not hand-drawn: `bin/icons/vite-plugin.js` runs
`@istic-co/annealer` over `resources/branding/icon-config.json`, which names the glyph
(`resources/branding/app.icon/Assets/glyph.svg`, a white gift) and the background
colour (the brand red `#d9230f`). The output lands in `resources/icons/` (gitignored,
rebuilt on every build) and Vite ships it from `public/build/assets` like any other
asset. To change the icon, change the glyph or the colour, never the generated files.
The plugin can also take a per-environment colour (`backgroundColors` keyed by
`APP_ENV`), e.g. to tell a staging tab from production.

**The glyph must be drawn on a 1200-unit canvas** (`width="1200" height="1200"
viewBox="0 0 1200 1200"`), as the starter kit's placeholder was. The generator renders
the SVG at its own size instead of scaling it to fit, so an SVG with a small intrinsic
size (for example `width="100pt"`) comes out as a tiny shape in the corner. The gift is
the original 100-unit path inside a `<g transform="translate(133.3 133.3) scale(9.333)">`.
After changing it, build and look at `resources/icons/web-app-manifest-512x512.png`.
`resources/branding/app.icon/icon.json` (the Apple Icon Composer document) still holds the
kit's purple fill; the build does not use it for these outputs.

The gift is the Noun Project "Gift" icon #8536586. Check its licence terms for
attribution before launch (the Colophon is the natural place to credit it).

## Navigation

`App\View\Composers\NavigationComposer` (registered for `components.layouts.app`) prepares the item list, which item is current
(`aria-current="page"`) and the deadline toggle label ("Using original times" / "Using reasonable times"). There is no Logout in the bar;
it lives on the Profile page.

## Contrast deviations from the original (WCAG AA, 4.5:1 for small text)

Ratios are WCAG relative-luminance contrast, computed with a throwaway script.

| Use | Original | Ratio | Now | Ratio |
| --- | --- | --- | --- | --- |
| Inactive navbar text on `#d9230f` | `#fac0ba` | 3.17 | `#ffffff` | 5.00 |
| Current navbar item (white on brand-dark at 60% over brand, `#bf1f0e`) | n/a | n/a | white | 6.14 |
| Footer links on black | `#d9230f` | 4.20 | `#e32510` | 4.54 |
| Istic link on black | `#ffd300` | 14.57 | unchanged | 14.57 |
| White on success button | `#3d9400` | 3.86 | `#388700` | 4.53 |
| White on danger (orange) button | `#d9831f` | 2.91 | `#aa6718` | 4.50 |
| White on info button | `#029acf` | 3.22 | `#027faa` | 4.55 |
| White on default (grey) button | `#474949` | 9.06 | unchanged | 9.06 |
| White on primary button | `#d9230f` | 5.00 | unchanged | 5.00 |
| Brand red links on page `#f7f7f7` | `#d9230f` | 4.67 | unchanged | 4.67 |
| Brand red links on white | `#d9230f` | 5.00 | unchanged | 5.00 |

Hover states were darkened to stay passing: success `#2c6b00` (6.54, original), danger `#8f5412` (6.10; the original `#b56d1a` was 4.06),
info `#026a8f` (6.07; the original `#027ca7` was 4.73 but is now barely darker than the base), primary `#b31d0c` (6.78, original).

Unchanged on purpose: the Chart.js colours.
