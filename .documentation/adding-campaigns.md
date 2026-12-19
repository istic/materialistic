# Adding campaigns

Two ways to add a campaign. In both the server never fetches a third-party page.

## Paste a URL

`/campaigns/create` has a "Paste a project URL" box. It reloads the form with
defaults taken from the URL alone (`AnalyseCampaignUrlAction`, pure, no HTTP):

- the canonical URL (query and fragment dropped, and for known sites the project
  sub-page such as `/description` or `/posts` removed),
- `site` from the exact host (`kickstarter`, `indiegogo`, `fig`, `backerkit`,
  anything else `manual`; look-alike hosts are `manual`),
- a suggested name from the URL slug.

"Backerkit" campaigns therefore get `site = backerkit` from their URL.

The create page also accepts `url`, `name`, `photo`, `creator` and `category`
query parameters. Invalid ones are silently dropped. The user's home currency is
the default currency.

## Bookmarklet

The **Add a campaign** page (as on the original's Campaigns page) has an "Add to
Materialistic" link to drag to the bookmarks bar (`partials/bookmarklet.blade.php`).
Run on a project page it reads, in the user's own browser, the canonical link,
`og:title` and `og:image`, then opens the create page prefilled
(`BookmarkletScript`). It makes no requests of its own.

Browsers do not let a page create a bookmark from script (`window.external.AddFavorite`
only ever worked in old Internet Explorer; Firefox removed `sidebar.addPanel`).
So `resources/js/bookmarklet.js` catches a **click** on the link (running it on
the add-campaign page would only reload that page), tries the legacy API where
one exists, and otherwise copies the bookmarklet to the clipboard and shows the
two-step install (bookmark the page with Ctrl+D or ⌘D, then paste the copied text
as the address). If the clipboard is blocked, a read-only text box with the same
code appears, selected. Dragging the link still works, since only the click is
intercepted. The script loads on the add-campaign page only.

## Left to the user

Funding target, currency (unless a home currency is set), status, category,
country and creator are entered by hand. The old reward picker is gone: it
needed scraping.

The **end date is required** (the start date is optional). The scrapers used to
fill both in, and without an end date a campaign is always valued at today's rate
and is skipped by Monthly Spend and Lateness. **Only admins** can correct the dates
afterwards, from "Edit campaign dates" on the pledge edit page
(`/campaigns/{id}/edit`, `CampaignPolicy`). Campaigns are shared and anyone can
pledge to any campaign, so "has a pledge" is not a trust signal: allowing backers
to edit would let any user move the dates for everyone. Backers who spot a wrong
date ask an admin.

A URL on an unknown site keeps its query string (`campaign.php?id=1` and `?id=2`
are different campaigns); on a known site tracking parameters are dropped.

## Security rules

- Nothing user-supplied is fetched server-side.
- Campaign and photo URLs must be `http`/`https`; a stored `javascript:` URL
  would be stored XSS once rendered as a link.
- Prefill values are only form defaults, rendered through `{{ }}`.
- The stored URL is canonical and `site` is derived from it, never read from a
  request field.
- The bookmarklet contains static code plus the app's own create-page URL as a
  JSON literal (quotes, tags and `%` escaped, because browsers percent-decode
  `javascript:` URLs). No `eval`, no external script, no network calls.

## Why there are no scrapers (evidence, checked 2026-12-19)

The original plan was a driver per site. Probing with a plain, honestly
identified request: Kickstarter, Indiegogo (page and `private_api`) and Backerkit
return HTTP 403 with a Cloudflare bot challenge; Fig answers 525 (its origin TLS
is broken; the site looks dead). The production branch that was running
(`feature/backerkit`, 2023-2026) reached the same conclusion: its commit "Defeat
in the war against Kickstarter & Fig" and the message "We have lost the war on
Kickstarter. Alas.", a Kickstarter fetcher that only reads a hand-saved cache
file, and an unfinished Backerkit driver still containing a `die($name)`
debugging line. Defeating a bot challenge (headless browsers, proxies, solvers)
means evading the sites' protections, which we are not building. The bookmarklet
works because the user's own browser, which has already passed the challenge,
supplies the details. Check the sites again before re-attempting scraping.
