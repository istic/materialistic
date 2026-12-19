# Profile

`/profile` (auth and verified) replaces the old `/account/settings`, which now
redirects there permanently so old links keep working. The navigation bar is
deliberately short (Stats, Campaigns, By Category, Monthly Spend, Lateness, the
deadline toggle, Profile); everything else lives here.

## Sections

1. **Details** (`PUT /profile`): name, email, pronoun, home currency and, only
   when changing the email, the current password.
2. **Password** (`PUT /profile/password`).
3. **Passkeys**: the count and a link to `/account/passkeys` (which keeps its
   own password confirmation).
4. **Admin** link to `/admin/users`, only for users who can `admin.access`.
5. **Log out**.

(The add-campaign bookmarklet used to be here; it now lives on the Add a campaign
page, where it was in the original. See `adding-campaigns.md`.)

## Details and the email-change flow

- Home currency is a dropdown of the codes in the newest stored `exchange_rates`
  row (its base plus its keys), sorted, with "Not set". A saved value that is
  not in the list is added so it is never lost. Validation still accepts only a
  3-letter code (stored upper-case) or empty.
- Name, pronoun and currency need no password.
- Changing the email requires the **current password** (the `current_password`
  field is validated only when the email actually changes, and is never saved).
  The new address must be unique, compared case-insensitively. On success
  `email_verified_at` is cleared and Laravel's verification notification is
  sent to the new address; the user lands on `/email/verify`, and the `verified`
  middleware keeps them there until they confirm.
- Only name, email, pronoun and currency are written, so roles and passwords
  cannot be smuggled in through this form. Fortify's own
  `updateProfileInformation` / `updatePasswords` features stay off.

## Password

Current password, new password and confirmation, using the shared
`PasswordValidationRules`. `UpdatePasswordAction` stores the new hash, clears
`legacy_password` (a chosen password must never be overridable by the old
CodeIgniter hash), rotates the remember token, keeps the user signed in and
**leaves passkeys intact** (unlike a password *reset*, which revokes them).

### Other sessions are signed out

`bootstrap/app.php` enables Laravel's `authenticateSessions()`. After each request
the middleware stores the user's current password hash in the session; a session
whose stored hash no longer matches the account's hash is logged out. So changing
the password, or resetting it, signs out **every other session** while the one
that made the change stays signed in (it stores the new hash when the request
finishes). This works with any session driver, including Redis, and is covered
by `tests/Feature/SessionInvalidationTest.php`. Passkey sign-ins are unaffected:
their session simply stores the hash on the first request. Passkeys themselves
are untouched by a password change.

Passkey-only users: an account always has a password column value, but someone
who signed up with a passkey will not know it. The page points them to
"Forgot your password" to set one first; the form cannot tell them apart.
