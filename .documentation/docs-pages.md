# Public pages

## Routes

- `GET /` (`ShowHomeController`, route `home`): guests see the About text with
  Sign in / Register buttons; signed-in users are redirected to `/dashboard`.
- `GET /docs/{page}` (`ShowDocPageController`, route `docs.show`): `page` is
  constrained to `about|colophon|cookies|terms`, anything else is a 404 from the
  route constraint (so a path-traversal-looking value never reaches a view).
  Public, no auth.
- `GET /version` (`ShowVersionController`): the version JSON.

Pages render in `x-layouts.public` (header, nav, Matomo tracker when configured,
footer). The footer (`partials/footer.blade.php`, also used by the app and auth
layouts) links the four pages and shows "© Istic 2013-{current year}".

## Where the text came from

The old CodeIgniter views (`git show 3bd2b63^:application/views/docs/<page>.php`),
with the Bootstrap markup replaced by Tailwind classes. The text is ported
verbatim (typos included) except for the edits below. Terms & Privacy and
Cookies are legal-style text: do not rewrite them without the author's say-so.

## Edits made to the old text

- **About:** "PHP, MySQL, CodeIgniter, Bootstrap & Bootswatch" is now "PHP,
  Laravel, MySQL, Tailwind & Chart.js".
- **Cookies:** the `ci_sesssion` cookie is now `materialistic-session` (expiry
  "1 hour" is now "2 hours", matching `SESSION_LIFETIME=120`); added `XSRF-TOKEN`
  and the optional `remember_web_*` "remember me" cookie; the Google Analytics
  (`__utm`) paragraphs are replaced by a Matomo paragraph shown only when
  `services.matomo.url` is set (cookie prefix `_pk_` is the Matomo default); the
  UserVoice section was removed (there is no helpdesk now and it described
  Google Analytics cookies); the Recipe is unchanged.
- **Colophon:** "Codeigniter" is now "Laravel"; the library list (CodeIgniter,
  Postmark library, Bootstrap) is now Laravel and Tailwind CSS; the Glyphicons
  line was removed (no longer used). "Sublime Text 3" is unchanged and may be
  out of date.
- **Terms & Privacy:** verbatim. The page's own heading stays "Terms &
  Conditions"; "Terms & Privacy" is the nav/footer/`<title>` name.
- **Footer:** the copyright is "© Istic 2013-{current year}".
