# Campaigns and pledges

Signed-in, verified users can add a campaign by hand, record and edit their
pledges, mark delivery state, and see their pledges with a lateness status.

## Routes

All routes require the `auth` and `verified` middleware.

| Route | Purpose |
| --- | --- |
| `GET /campaigns/create` | Add a campaign by hand (`POST /campaigns` stores it) |
| `GET /pledges/create?campaign=` | Add a pledge to a campaign (`POST /pledges` stores it) |
| `GET /pledges/{pledge}/edit` | Edit a pledge (`PUT` updates, `DELETE` removes it) |
| `GET /pledges/{pledge}/delivery` | Arrival form: Yes / Partially / No radios and a date input, today suggested |
| `PATCH /pledges/{pledge}/delivery` | Delivery update: `delivered` plus `date_delivered` |
| `GET /my/projects` | The "Campaigns" page: the user's pledges in three tabs, ordered by campaign name; `?status=waiting` (default), `complete` or `failed` (`delivered` is an alias for `complete`) |

## The list

Tabs with counts (one grouped query): **Waiting** is `No` or `Partially`,
**Complete** is `Yes`, **Failed** is `Failed`. Columns: site (image for
Kickstarter, Indiegogo and Fig, a text badge otherwise), name, status,
**Concluded** (campaign end date, `-` when none), deadline (Original or
Reasonable per the toggle), **Value** in the user's home currency (`-` when it
cannot be converted) and actions: Arrived (opens the delivery form), Failed,
Edit, and Reset on the Complete and Failed tabs.

## Delivery form

"Arrived" opens a form instead of stamping today's date, which would silently
distort lateness for a past arrival. The date input is pre-filled with today as
an editable suggestion. `date_delivered` is required for Yes and Partially
("Say when it arrived.") and may not be in the future; No needs none and clears
any stored date.

## Ownership

`PledgePolicy` lets a user act only on their own pledges; anyone else gets a
403. Form requests call the policy in `authorize()`.

## Reasonable-dates toggle

Each pledge has the original promised date and an optional "reasonable" date.
A session flag (`reasonable_mode`, default off, so Original) chooses which one
is used as the deadline for lateness and status. The navigation bar toggles it.

## Invariant

Undelivered pledges (`delivered = No`) never have a delivery date: the model
clears `date_delivered` on save. This is why resetting a pledge from the list
discards its date.

## Decisions

- The list only links to campaign URLs starting with `http://` or `https://`,
  so a stored `javascript:` URL is shown as plain text.
- Legacy zero-dates (`0000-00-00`) are converted to null by the importer, so
  the status logic never sees an invalid date.
