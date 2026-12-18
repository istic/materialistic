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
| `PATCH /pledges/{pledge}/delivery` | Quick delivery update: `delivered` plus optional `date_delivered` |
| `GET /my/projects` | The user's pledges, ordered by campaign name; `?status=waiting` or `?status=delivered` filters |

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
