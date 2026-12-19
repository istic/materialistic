# Admin users

Admins can see everyone and grant or revoke the `admin` role at `/admin/users`.
The old app had no admin area (its `is_admin` flag only switched on the debug
profiler), so this replaces granting the role through tinker.

## Routes

All behind `auth`, `verified` and `can:admin.access` (the permission the `admin`
role holds, seeded by `RoleSeeder`); an "Admin" link appears in the app nav only
for admins.

- `GET /admin/users` (`admin.users.index`): 25 per page, newest first; name,
  email, verified, role badge, pledge count, joined date. `roles` is eager loaded
  and pledges counted with `withCount` (lazy loading is prevented app-wide; a
  test compares query counts for few and many users).
- `POST /admin/users/{user}/admin` (`admin.users.grant`): `GrantAdminAction`,
  idempotent.
- `DELETE /admin/users/{user}/admin` (`admin.users.revoke`): `RevokeAdminAction`;
  the target keeps (or gets) the `user` role.

Both form requests also check `can('admin.access')` in `authorize()`, as defence
in depth behind the route middleware. Unverified users are listed and can be
granted admin, but cannot use it until they verify.

## No self-revoke

An admin cannot revoke their own admin role (`CannotRevokeOwnAdminException`,
shown as an error on the list). Only admins can reach the revoke route, so the
actor is always an admin and is never the target: at least one admin always
exists, with no need to count admins.

## Logging

Each change logs `admin role changed` with `actor`, `target` (user ids) and
`granted`; no emails. Refused self-revokes are not logged.

## Creating the first admin

The legacy data contains no admins. As a one-time bootstrap, run
`php artisan tinker` then
`User::where('email', '...')->first()->assignRole('admin')`. After that use the
page.
