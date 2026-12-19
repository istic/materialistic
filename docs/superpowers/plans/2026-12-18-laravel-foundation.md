# Materialistic Laravel Rebuild: Plan 1 (Foundation) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the CodeIgniter tree with the Laravel starter kit, with Fortify auth (passwords plus passkeys), spatie roles, the new schema and a working legacy-data importer.

**Architecture:** Starter kit files are copied over the repo on branch `laravel-rebuild`. Schema is idiomatic Laravel (enums as PHP backed enums, standard timestamps). A one-off `materialistic:import-legacy` command reads a `legacy` DB connection and maps rows across; legacy `hash:sha1:` passwords are kept in `users.legacy_password` and upgraded on first login.

**Tech Stack:** Laravel 13, PHP 8.3+, Pest 4, Laravel Fortify (headless, Blade views written here) with `laravel/passkeys` and `@laravel/passkeys`, spatie/laravel-permission, SQLite for tests, MariaDB for the real import.

**Later plans (not in this plan):** 2 Campaigns/Pledges CRUD + policies; 3 Dashboards + Chart.js; 4 Currency conversion; 5 Scrapers; 6 Admin area + docs pages.

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`

Working directory for every command: `/home/aquarion/code/istic/materialistic`. Always confirm `git branch --show-current` prints `laravel-rebuild` before committing. Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>` and use the emoji prefixes from the user's CLAUDE.md.

---

## File structure

- `app/Enums/Pronoun.php`, `CampaignStatus.php`, `Delivered.php`: backed enums.
- `app/Models/{User,Campaign,Pledge,CampaignLog,PledgeLog,ExchangeRate}.php`: Eloquent models.
- `database/migrations/2026_12_18_0000NN_*.php`: new tables.
- `database/factories/{Campaign,Pledge}Factory.php`, `UserFactory.php` (modified).
- `database/seeders/RoleSeeder.php`: `admin` and `user` roles, `admin.access` permission.
- `app/Services/LegacyPassword.php`: verifies legacy hashes.
- `app/Console/Commands/ImportLegacy.php`: the importer.
- `tests/Feature/...`: one test file per task below.

---

### Task 1: Scaffold the starter kit into this repo

**Files:** replace repo contents; keep `docs/`, `data/`, `.git`, `graphify-out/`.

- [ ] **Step 1: Confirm branch and move the old schema**

```bash
git branch --show-current            # expect: laravel-rebuild
mkdir -p docs/legacy
git mv data/schema.sql docs/legacy/schema.sql
git mv "data/data dictionary" docs/legacy/data-dictionary.txt
```

- [ ] **Step 2: Remove the old CodeIgniter app**

```bash
git rm -r -q application htdocs etc libraries Vagrantfile composer.json composer.lock package.json README.md
ls
```
Expected: only `data docs graphify-out` (plus dotfiles) remain.

- [ ] **Step 3: Copy the starter kit in**

```bash
rsync -a --exclude .git --exclude node_modules --exclude vendor --exclude graphify-out \
  --exclude .claude/settings.local.json --exclude .remember --exclude .env \
  ../laravel-starter-kit/ ./
printf '\ngraphify-out/\ndata/materialistic.sql\n' >> .gitignore
sort -u .gitignore -o .gitignore
```

- [ ] **Step 4: Rename the app and install**

Edit `composer.json` `"name"` to `istic/materialistic` and `"description"` to `Crowdfunding backer's tracker`. In `.env.example` set `APP_NAME=Materialistic`. Then:

```bash
composer install --ignore-platform-req=ext-opentelemetry
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --force
npm install --ignore-scripts && npm run build
```

- [ ] **Step 5: Run the kit's own tests**

Run: `./vendor/bin/pest`
Expected: PASS (kit examples, version endpoint, Matomo tests).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "🔄️ Replace CodeIgniter app with laravel-starter-kit scaffold

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>"
```

---

### Task 2: Fortify auth with passkeys

Fortify (>= 1.37) is headless and ships passkey support (`Features::passkeys()`, backed by `laravel/passkeys`); the Blade views are ours. Passkeys need HTTPS or `localhost` and an origin matching `APP_URL`. Features enabled now: registration, password reset, email verification, passkeys. Two-factor auth and profile/password-update UI are deliberately off (passkeys cover the strong-auth case; profile pages arrive in a later plan).

**Files:**
- Create: `resources/views/components/layouts/auth.blade.php`, `resources/views/auth/{login,register,forgot-password,reset-password,verify-email,confirm-password}.blade.php`, `resources/views/account/passkeys.blade.php`, `resources/views/dashboard.blade.php`, `resources/js/passkeys.js`, `tests/Feature/AuthTest.php`
- Modify: `app/Models/User.php`, `app/Providers/FortifyServiceProvider.php` (published), `config/fortify.php` (published), `routes/web.php`, `vite.config.js`

- [ ] **Step 1: Failing test** `tests/Feature/AuthTest.php`

```php
<?php

use App\Models\User;

it('shows the login page with a passkey button', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in with a passkey');
});

it('registers a user and sends them to verify email', function () {
    $this->post('/register', [
        'name' => 'Ada', 'email' => 'ada@example.test',
        'password' => 'correct horse battery', 'password_confirmation' => 'correct horse battery',
    ])->assertRedirect(config('fortify.home'));

    $this->assertAuthenticated();
    expect(User::where('email', 'ada@example.test')->exists())->toBeTrue();
});

it('logs in with a password and out again', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(config('fortify.home'));
    $this->assertAuthenticatedAs($user);

    $this->post('/logout');
    $this->assertGuest();
});

it('keeps guests out of the dashboard and the passkey page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/account/passkeys')->assertRedirect('/login');
});

it('lists passkey controls for a signed-in user after password confirmation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get('/account/passkeys')
        ->assertOk()
        ->assertSee('Add a passkey');
});

it('exposes the passkey login options endpoint to guests', function () {
    $this->getJson('/passkeys/login/options')->assertOk();
});
```

- [ ] **Step 2: Run, expect FAIL** (`./vendor/bin/pest tests/Feature/AuthTest.php`).

- [ ] **Step 3: Install packages and publish**

```bash
composer require laravel/fortify --ignore-platform-req=ext-opentelemetry
php artisan fortify:install
npm install @laravel/passkeys --ignore-scripts
ls database/migrations | grep -i -E "passkey|two_factor"
```
`fortify:install` publishes `app/Providers/FortifyServiceProvider.php`, `app/Actions/Fortify/*`, `config/fortify.php` and registers the provider in `bootstrap/providers.php`. If no passkeys migration is listed, run `php artisan vendor:publish --tag=fortify-migrations`. Then `php artisan migrate --force`. A two-factor columns migration may also be published; it is harmless, so leave it and enabling 2FA later needs only a config change.

- [ ] **Step 4: Configure Fortify** in `config/fortify.php`:

```php
'home' => '/dashboard',
// ...
'features' => [
    Features::registration(),
    Features::resetPasswords(),
    Features::emailVerification(),
    Features::passkeys(),
],
```
Leave the `passkeys` options block at its defaults (relying party = host of `APP_URL`, origin = `APP_URL`); set `APP_URL` correctly in `.env`.

- [ ] **Step 5: User model.** In `app/Models/User.php`:

```php
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    use PasskeyAuthenticatable;
    // existing traits (HasFactory, Notifiable, HasRoles from Task 3) stay
}
```
(Task 3 adds `HasRoles`; if Task 3 has not run yet, only these lines apply.)

- [ ] **Step 6: Register the views.** In `app/Providers/FortifyServiceProvider.php` `boot()`:

```php
Fortify::loginView(fn () => view('auth.login'));
Fortify::registerView(fn () => view('auth.register'));
Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
Fortify::resetPasswordView(fn () => view('auth.reset-password', ['request' => request()]));
Fortify::verifyEmailView(fn () => view('auth.verify-email'));
Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
```

- [ ] **Step 7: Routes** in `routes/web.php`:

```php
Route::view('/dashboard', 'dashboard')->middleware(['auth', 'verified'])->name('dashboard');
Route::view('/account/passkeys', 'account.passkeys')->middleware(['auth', 'password.confirm'])->name('account.passkeys');
```
(The kit's default `/` route may stay; make guests land on login by leaving `/` as the kit has it.)

- [ ] **Step 8: Views.**

`resources/views/components/layouts/auth.blade.php`:
```blade
@props(['title'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-100 flex items-center justify-center">
    <main class="w-full max-w-md bg-white shadow rounded p-6 space-y-4">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        @if (session('status'))
            <p class="text-green-700 text-sm">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="text-red-600 text-sm list-disc pl-5">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
```

`resources/views/auth/login.blade.php` (the passkey button is a plain button; `resources/js/passkeys.js` wires it):
```blade
<x-layouts.auth title="Sign in">
    <button type="button" id="passkey-login" class="w-full rounded bg-gray-900 text-white py-2">Sign in with a passkey</button>
    <p id="passkey-error" class="text-red-600 text-sm"></p>
    <hr>
    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="username webauthn" class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="Password" required autocomplete="current-password" class="w-full border rounded p-2">
        <label class="text-sm"><input type="checkbox" name="remember"> Remember me</label>
        <button class="w-full rounded border py-2">Sign in with password</button>
    </form>
    <p class="text-sm"><a href="{{ route('password.request') }}" class="underline">Forgot your password?</a> · <a href="{{ route('register') }}" class="underline">Register</a></p>
    @vite('resources/js/passkeys.js')
</x-layouts.auth>
```

`resources/views/auth/register.blade.php`:
```blade
<x-layouts.auth title="Register">
    <form method="POST" action="{{ route('register') }}" class="space-y-3">
        @csrf
        <input name="name" value="{{ old('name') }}" placeholder="Name" required autocomplete="name" class="w-full border rounded p-2">
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autocomplete="username" class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="Password" required autocomplete="new-password" class="w-full border rounded p-2">
        <input type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password" class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Register</button>
    </form>
    <p class="text-sm"><a href="{{ route('login') }}" class="underline">Already registered?</a></p>
</x-layouts.auth>
```

`resources/views/auth/forgot-password.blade.php`:
```blade
<x-layouts.auth title="Forgot your password?">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
        @csrf
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Email reset link</button>
    </form>
</x-layouts.auth>
```

`resources/views/auth/reset-password.blade.php`:
```blade
<x-layouts.auth title="Reset password">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-3">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <input type="email" name="email" value="{{ old('email', $request->email) }}" required class="w-full border rounded p-2">
        <input type="password" name="password" placeholder="New password" required autocomplete="new-password" class="w-full border rounded p-2">
        <input type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password" class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Reset password</button>
    </form>
</x-layouts.auth>
```

`resources/views/auth/verify-email.blade.php`:
```blade
<x-layouts.auth title="Verify your email">
    <p class="text-sm">Click the link we emailed you. Didn't get it?</p>
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="rounded border px-3 py-2">Resend verification email</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="text-sm underline">Log out</button>
    </form>
</x-layouts.auth>
```

`resources/views/auth/confirm-password.blade.php`:
```blade
<x-layouts.auth title="Confirm your password">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-3">
        @csrf
        <input type="password" name="password" placeholder="Password" required autocomplete="current-password" class="w-full border rounded p-2">
        <button class="w-full rounded bg-gray-900 text-white py-2">Confirm</button>
    </form>
</x-layouts.auth>
```

`resources/views/dashboard.blade.php` (placeholder until Plan 3):
```blade
<x-layouts.auth title="Dashboard">
    <p>Signed in as {{ auth()->user()->name }}.</p>
    <p><a href="{{ route('account.passkeys') }}" class="underline">Manage passkeys</a></p>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="text-sm underline">Log out</button>
    </form>
</x-layouts.auth>
```

`resources/views/account/passkeys.blade.php`:
```blade
<x-layouts.auth title="Passkeys">
    <p id="passkey-error" class="text-red-600 text-sm"></p>
    <ul class="space-y-2">
        @forelse (auth()->user()->passkeys as $passkey)
            <li class="flex justify-between items-center">
                <span>{{ $passkey->name }}</span>
                <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                    @csrf
                    @method('DELETE')
                    <button class="text-sm underline text-red-600">Delete</button>
                </form>
            </li>
        @empty
            <li class="text-sm text-gray-600">No passkeys yet.</li>
        @endforelse
    </ul>
    <form id="passkey-register" class="flex gap-2">
        <input name="name" placeholder="Passkey name (e.g. Laptop)" required class="flex-1 border rounded p-2">
        <button class="rounded bg-gray-900 text-white px-3">Add a passkey</button>
    </form>
    <p><a href="{{ route('dashboard') }}" class="underline text-sm">Back</a></p>
    @vite('resources/js/passkeys.js')
</x-layouts.auth>
```

`resources/js/passkeys.js`:
```js
import { Passkeys } from '@laravel/passkeys';

const errorBox = () => document.getElementById('passkey-error');
const show = (e) => { errorBox().textContent = e?.message ?? 'Passkey request failed.'; };

document.getElementById('passkey-login')?.addEventListener('click', async () => {
    try {
        const response = await Passkeys.verify({ remember: true });
        window.location.href = response?.redirect ?? '/dashboard';
    } catch (e) {
        show(e);
    }
});

document.getElementById('passkey-register')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
        await Passkeys.register({ name: event.target.elements.name.value });
        window.location.reload();
    } catch (e) {
        show(e);
    }
});
```
Add `'resources/js/passkeys.js'` to the `input` array of the `laravel()` plugin in `vite.config.js`.

- [ ] **Step 9: Run, expect PASS**

```bash
npm run build
./vendor/bin/pest tests/Feature/AuthTest.php
./vendor/bin/pest
```
Expected: PASS. If the passkey page test hits password confirmation, check the session key your Laravel version uses (`auth.password_confirmed_at`) and adjust the test.

- [ ] **Step 10: Manual browser check** (the WebAuthn ceremony cannot be unit-tested): run `php artisan serve`, open `http://localhost:8000`, register, verify email via the log mailer, add a passkey on `/account/passkeys`, log out, and sign in with the passkey button. Record the result in the PR description.

- [ ] **Step 11: Commit**

```bash
git add -A
git commit -m "🎇 Add Fortify authentication with passkeys

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>"
```

---

### Task 3: Roles with spatie/laravel-permission

**Files:**
- Create: `database/seeders/RoleSeeder.php`, `tests/Feature/RolesTest.php`
- Modify: `app/Models/User.php`, `database/seeders/DatabaseSeeder.php`

- [ ] **Step 1: Install and publish**

```bash
composer require spatie/laravel-permission --ignore-platform-req=ext-opentelemetry
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
```

- [ ] **Step 2: Write the failing test** `tests/Feature/RolesTest.php`

```php
<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Gate;

beforeEach(fn () => $this->seed(RoleSeeder::class));

it('seeds admin and user roles', function () {
    expect(\Spatie\Permission\Models\Role::pluck('name')->sort()->values()->all())
        ->toBe(['admin', 'user']);
});

it('lets admins pass the admin.access gate and users fail it', function () {
    $admin = User::factory()->create()->assignRole('admin');
    $user = User::factory()->create()->assignRole('user');

    expect(Gate::forUser($admin)->allows('admin.access'))->toBeTrue()
        ->and(Gate::forUser($user)->allows('admin.access'))->toBeFalse();
});
```

- [ ] **Step 3: Run to verify failure**

Run: `./vendor/bin/pest tests/Feature/RolesTest.php`
Expected: FAIL (`RoleSeeder` not found).

- [ ] **Step 4: Implement**

`app/Enums/Role.php` (so role names are never magic strings):

```php
<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case User = 'user';
}
```

`database/seeders/RoleSeeder.php`:

```php
<?php

namespace Database\Seeders;

use App\Enums\Role as RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $access = Permission::findOrCreate('admin.access');
        Role::findOrCreate(RoleName::Admin->value)->givePermissionTo($access);
        Role::findOrCreate(RoleName::User->value);
    }
}
```

In `app/Models/User.php` add `use Spatie\Permission\Traits\HasRoles;` and `use HasRoles;` inside the class. In `database/seeders/DatabaseSeeder.php` `run()` add `$this->call(RoleSeeder::class);`. The `admin.access` check works as a Gate through spatie's automatic permission registration, so no `Gate::define` is needed.

- [ ] **Step 5: Run to verify pass**

Run: `./vendor/bin/pest tests/Feature/RolesTest.php`
Expected: PASS (2 tests).

- [ ] **Step 6: Commit**

```bash
git add -A
git commit -m "🎇 Add spatie roles with admin and user seeded

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>"
```

---

### Task 4: Enums

**Files:**
- Create: `app/Enums/Pronoun.php`, `app/Enums/CampaignStatus.php`, `app/Enums/Delivered.php`, `tests/Unit/PronounTest.php`

- [ ] **Step 1: Failing test** `tests/Unit/PronounTest.php`

```php
<?php

use App\Enums\Pronoun;

it('returns grammatical forms', function () {
    expect(Pronoun::Spivak->nominative())->toBe('ey')
        ->and(Pronoun::Female->objective())->toBe('her')
        ->and(Pronoun::None->label())->toBe('They')
        ->and(Pronoun::from('MALE'))->toBe(Pronoun::Male);
});
```

- [ ] **Step 2: Run, expect FAIL** (`./vendor/bin/pest tests/Unit/PronounTest.php`).

- [ ] **Step 3: Implement**

`app/Enums/Pronoun.php` (case values match the legacy stored values):

```php
<?php

namespace App\Enums;

enum Pronoun: string
{
    case Male = 'MALE';
    case Female = 'FEMALE';
    case Spivak = 'SPIVAK';
    case None = 'NONE';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'He',
            self::Female => 'She',
            self::Spivak => 'Ey (Spivak)',
            self::None => 'They',
        };
    }

    public function nominative(): string
    {
        return match ($this) {
            self::Male => 'he', self::Female => 'she', self::Spivak => 'ey', self::None => 'they',
        };
    }

    public function objective(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'her', self::Spivak => 'em', self::None => 'them',
        };
    }

    public function possessiveDeterminer(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'her', self::Spivak => 'eir', self::None => 'their',
        };
    }

    public function possessivePronoun(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'hers', self::Spivak => 'eirs', self::None => 'theirs',
        };
    }

    public function reflexive(): string
    {
        return match ($this) {
            self::Male => 'himself', self::Female => 'herself', self::Spivak => 'emself', self::None => 'themself',
        };
    }
}
```

`app/Enums/CampaignStatus.php`:

```php
<?php

namespace App\Enums;

enum CampaignStatus: string
{
    case Live = 'live';
    case Successful = 'successful';
    case Failed = 'failed';
    case Suspended = 'suspended';
    case Deleted = 'deleted';
    case Canceled = 'canceled';
}
```

`app/Enums/Delivered.php`:

```php
<?php

namespace App\Enums;

enum Delivered: string
{
    case No = 'No';
    case Partially = 'Partially';
    case Yes = 'Yes';
    case Failed = 'Failed';
}
```

- [ ] **Step 4: Run, expect PASS.**

- [ ] **Step 5: Commit** (`🎇 Add Pronoun, CampaignStatus and Delivered enums`).

---

### Task 5: Schema, models and factories

**Files:**
- Create: 6 migrations, 6 models (User exists), `database/factories/CampaignFactory.php`, `PledgeFactory.php`, `tests/Feature/SchemaTest.php`
- Modify: `app/Models/User.php`, `database/factories/UserFactory.php` (no change needed unless it breaks)

- [ ] **Step 1: Failing test** `tests/Feature/SchemaTest.php`

```php
<?php

use App\Enums\CampaignStatus;
use App\Enums\Delivered;
use App\Enums\Pronoun;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

it('relates users, pledges and campaigns with enum casts', function () {
    $user = User::factory()->create(['pronoun' => Pronoun::Spivak, 'home_currency' => 'GBP']);
    $campaign = Campaign::factory()->create(['status' => CampaignStatus::Live]);
    $pledge = Pledge::factory()->for($user)->for($campaign)->create(['delivered' => Delivered::Partially]);

    expect($user->fresh()->pronoun)->toBe(Pronoun::Spivak)
        ->and($user->pledges->first()->is($pledge))->toBeTrue()
        ->and($campaign->pledges->first()->delivered)->toBe(Delivered::Partially)
        ->and($pledge->campaign->status)->toBe(CampaignStatus::Live);
});

it('logs entries against campaigns and pledges', function () {
    $pledge = Pledge::factory()->create();
    $pledge->logs()->create(['entry' => 'Shipped']);
    $pledge->campaign->logs()->create(['entry' => 'Funded']);

    expect($pledge->logs)->toHaveCount(1)->and($pledge->campaign->logs)->toHaveCount(1);
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Migrations**

Generate names with `php artisan make:migration`, then fill in `up()`:

`add_materialistic_columns_to_users_table`:
```php
Schema::table('users', function (Blueprint $table) {
    $table->string('pronoun', 15)->nullable()->after('email');
    $table->string('home_currency', 3)->nullable()->after('pronoun');
    $table->string('legacy_password')->nullable()->after('password');
});
```
(`down()` drops the three columns.)

`create_campaigns_table`:
```php
Schema::create('campaigns', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('url');
    $table->string('site', 63)->nullable();
    $table->double('target')->nullable();
    $table->double('pledged')->nullable();
    $table->string('currency', 3)->nullable();
    $table->string('status', 15)->nullable()->index();
    $table->string('creator')->nullable();
    $table->string('category', 63)->nullable();
    $table->string('photo')->nullable();
    $table->string('country', 2)->nullable();
    $table->unsignedInteger('backer_count')->nullable();
    $table->dateTime('date_start')->nullable();
    $table->dateTime('date_end')->nullable();
    $table->dateTime('date_checked')->nullable();
    $table->timestamps();
});
```

`create_pledges_table`:
```php
Schema::create('pledges', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
    $table->string('backing_tier')->nullable();
    $table->string('description', 1023)->nullable();
    $table->float('value')->nullable();
    $table->string('delivered', 15)->default('No')->index();
    $table->date('date_promised')->nullable()->index();
    $table->date('date_reasonable')->nullable();
    $table->date('date_delivered')->nullable();
    $table->timestamps();
});
```

`create_campaign_logs_table` / `create_pledge_logs_table` (same shape, swap the FK):
```php
Schema::create('campaign_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
    $table->string('entry');
    $table->timestamps();
});
```
```php
Schema::create('pledge_logs', function (Blueprint $table) {
    $table->id();
    $table->foreignId('pledge_id')->constrained()->cascadeOnDelete();
    $table->string('entry');
    $table->timestamps();
});
```

`create_exchange_rates_table`:
```php
Schema::create('exchange_rates', function (Blueprint $table) {
    $table->id();
    $table->date('date')->unique();
    $table->string('base', 3)->default('USD');
    $table->json('rates');
    $table->timestamps();
});
```

(Each `down()` drops its table. Delivered/status are strings validated by enum casts, which keeps SQLite and MariaDB identical.)

- [ ] **Step 4: Models**

`app/Models/Campaign.php`:
```php
<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'url', 'site', 'target', 'pledged', 'currency', 'status', 'creator', 'category',
        'photo', 'country', 'backer_count', 'date_start', 'date_end', 'date_checked',
    ];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'date_start' => 'datetime',
            'date_end' => 'datetime',
            'date_checked' => 'datetime',
        ];
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CampaignLog::class);
    }
}
```

`app/Models/Pledge.php`:
```php
<?php

namespace App\Models;

use App\Enums\Delivered;
use Database\Factories\PledgeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pledge extends Model
{
    /** @use HasFactory<PledgeFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'campaign_id', 'backing_tier', 'description', 'value', 'delivered',
        'date_promised', 'date_reasonable', 'date_delivered',
    ];

    /** Mirrors the column default in the migration. */
    protected $attributes = [
        'delivered' => 'No',
    ];

    protected function casts(): array
    {
        return [
            'delivered' => Delivered::class,
            'date_promised' => 'date',
            'date_reasonable' => 'date',
            'date_delivered' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PledgeLog::class);
    }
}
```

`app/Models/CampaignLog.php` and `PledgeLog.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignLog extends Model
{
    protected $fillable = ['entry'];
}
```
(`PledgeLog` identical with the class name changed. The `campaign_id`/`pledge_id` foreign keys are set by the `logs()->create()` relation, so they are not fillable.)

`app/Models/ExchangeRate.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = ['date', 'base', 'rates'];

    protected function casts(): array
    {
        return ['date' => 'date', 'rates' => 'array'];
    }
}
```

`app/Models/User.php`: add to `$fillable` `'pronoun'`, `'home_currency'`; add to `$hidden` `'legacy_password'`; add to `casts()` `'pronoun' => \App\Enums\Pronoun::class`; add:
```php
public function pledges(): \Illuminate\Database\Eloquent\Relations\HasMany
{
    return $this->hasMany(Pledge::class);
}
```

- [ ] **Step 5: Factories**

`database/factories/CampaignFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Campaign> */
class CampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'url' => fake()->url(),
            'site' => 'kickstarter',
            'target' => 10000,
            'pledged' => 12000,
            'currency' => 'USD',
            'status' => CampaignStatus::Live,
        ];
    }
}
```

`database/factories/PledgeFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pledge> */
class PledgeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'backing_tier' => 'Basic',
            'value' => 25,
            'delivered' => Delivered::No,
        ];
    }
}
```

- [ ] **Step 6: Run, expect PASS**

Run: `./vendor/bin/pest tests/Feature/SchemaTest.php`
Expected: PASS (2 tests).

- [ ] **Step 7: Commit** (`🎇 Add campaign, pledge, log and exchange rate schema`).

---

### Task 6: Legacy password upgrade on login

**Files:**
- Create: `app/Services/LegacyPassword.php`, `tests/Feature/LegacyPasswordTest.php`
- Modify: `app/Providers/FortifyServiceProvider.php`, `config/services.php`, `.env.example`

- [ ] **Step 1: Failing test** `tests/Feature/LegacyPasswordTest.php`

```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => config(['services.legacy.encryption_key' => 'salt']));

it('upgrades a legacy sha1 hash on successful login', function () {
    $user = User::factory()->create([
        'email' => 'a@example.test',
        'password' => Hash::make('unrelated-random'),
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'hunter2'),
    ]);

    $this->post('/login', ['email' => 'a@example.test', 'password' => 'hunter2'])
        ->assertRedirect(config('fortify.home'));

    $user->refresh();
    expect($user->legacy_password)->toBeNull()
        ->and(Hash::check('hunter2', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('rejects a wrong password and keeps the legacy hash', function () {
    $user = User::factory()->create([
        'email' => 'b@example.test',
        'legacy_password' => 'hash:sha1:'.sha1('salt'.'right'),
    ]);

    $this->post('/login', ['email' => 'b@example.test', 'password' => 'wrong']);

    $this->assertGuest();
    expect($user->fresh()->legacy_password)->not->toBeNull();
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement**

`config/services.php`: add to the returned array
```php
'legacy' => ['encryption_key' => env('LEGACY_ENCRYPTION_KEY')],
```
`.env.example`: add `LEGACY_ENCRYPTION_KEY=` under the mail section.

`app/Services/LegacyPassword.php`:
```php
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LegacyPassword
{
    public const PREFIX = 'hash:sha1:';

    /** Verify a legacy hash and, on success, replace it with a modern one. */
    public function upgrade(string $email, string $password): void
    {
        $key = config('services.legacy.encryption_key');
        $user = User::where('email', $email)->whereNotNull('legacy_password')->first();

        if ($user === null || $key === null || $key === '') {
            return;
        }

        $expected = self::PREFIX.sha1($key.$password);

        if (hash_equals($user->legacy_password, $expected)) {
            $user->forceFill(['password' => Hash::make($password), 'legacy_password' => null])->save();
        }
    }
}
```

In `app/Providers/FortifyServiceProvider.php` `boot()` add (imports: `App\Models\User`, `App\Services\LegacyPassword`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Hash`):
```php
Fortify::authenticateUsing(function (Request $request) {
    app(LegacyPassword::class)->upgrade($request->string('email')->toString(), $request->string('password')->toString());

    $user = User::where('email', $request->string('email')->toString())->first();

    return $user && Hash::check($request->string('password')->toString(), $user->password) ? $user : null;
});
```
Fortify's login pipeline still applies its rate limiter and two-factor/remember handling around this callback, so the legacy check is throttled like any login.

- [ ] **Step 4: Run, expect PASS** (both tests; then full `./vendor/bin/pest` stays green).

- [ ] **Step 5: Commit** (`🎇 Upgrade legacy sha1 passwords on first login`).

---

### Task 7: Legacy importer

**Files:**
- Create: `app/Console/Commands/ImportLegacy.php`, `tests/Feature/ImportLegacyTest.php`
- Modify: `config/database.php` (add a `legacy` connection)

- [ ] **Step 1: Add the `legacy` connection**

In `config/database.php` `connections` add:
```php
'legacy' => [
    'driver' => 'mariadb',
    'host' => env('LEGACY_DB_HOST', '127.0.0.1'),
    'port' => env('LEGACY_DB_PORT', '3306'),
    'database' => env('LEGACY_DB_DATABASE', 'materialistic_legacy'),
    'username' => env('LEGACY_DB_USERNAME', 'root'),
    'password' => env('LEGACY_DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
],
```
and the matching `LEGACY_DB_*` placeholders in `.env.example`.

- [ ] **Step 2: Failing test** `tests/Feature/ImportLegacyTest.php`

The test points `legacy` at an in-memory SQLite DB and builds the old tables there.

```php
<?php

use App\Enums\Delivered;
use App\Enums\Pronoun;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);
});

it('imports users with roles and legacy hashes', function () {
    $this->artisan('materialistic:import-legacy')->assertSuccessful();

    $ada = User::find(1);
    expect($ada->email)->toBe('ada@example.test')
        ->and($ada->pronoun)->toBe(Pronoun::Female)
        ->and($ada->home_currency)->toBe('GBP')
        ->and($ada->legacy_password)->toBe('hash:sha1:abc')
        ->and($ada->email_verified_at)->not->toBeNull()
        ->and($ada->hasRole('admin'))->toBeTrue()
        ->and(User::find(2)->hasRole('user'))->toBeTrue()
        ->and(User::find(2)->email_verified_at)->toBeNull();
});

it('imports campaigns, pledges, logs and rates', function () {
    $this->artisan('materialistic:import-legacy')->assertSuccessful();

    expect(Campaign::find(10)->url)->toBe('https://example.test/c')
        ->and(Campaign::find(10)->logs)->toHaveCount(1)
        ->and(Pledge::find(20)->delivered)->toBe(Delivered::Failed)
        ->and(Pledge::find(20)->logs)->toHaveCount(1)
        ->and(\App\Models\ExchangeRate::count())->toBe(1)
        ->and(\App\Models\ExchangeRate::first()->rates)->toBe(['GBP' => 0.6]);
});

it('is idempotent', function () {
    $this->artisan('materialistic:import-legacy')->assertSuccessful();
    $this->artisan('materialistic:import-legacy')->assertSuccessful();

    expect(User::count())->toBe(2)->and(Pledge::count())->toBe(1)->and(Campaign::count())->toBe(1);
});
```

- [ ] **Step 3: Run, expect FAIL** (command does not exist).

- [ ] **Step 4: Implement** `app/Console/Commands/ImportLegacy.php`

```php
<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\PledgeLog;
use App\Models\User;
use App\Enums\Role;
use App\Services\LegacyPassword;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportLegacy extends Command
{
    protected $signature = 'materialistic:import-legacy {connection=legacy : Database connection holding the old tables}';

    protected $description = 'Import users, campaigns, pledges, logs and exchange rates from the CodeIgniter database';

    public function handle(): int
    {
        $old = DB::connection($this->argument('connection'));

        // Trusted one-off import: legacy IDs and timestamps are written directly, bypassing $fillable.
        Model::unguarded(fn () => DB::transaction(function () use ($old) {
            $this->users($old);
            $this->campaigns($old);
            $this->pledges($old);
            $this->logs($old);
            $this->rates($old);
        }));

        $this->info(sprintf(
            'Imported %d users, %d campaigns, %d pledges, %d rates.',
            User::count(), Campaign::count(), Pledge::count(), ExchangeRate::count(),
        ));

        return self::SUCCESS;
    }

    private function users($old): void
    {
        foreach ($old->table('user')->orderBy('id')->get() as $r) {
            $user = User::firstOrNew(['id' => $r->id]);
            $isNew = ! $user->exists;
            $user->forceFill([
                'name' => $r->name ?? '',
                'email' => $r->email,
                'pronoun' => $r->pronoun ?: null,
                'home_currency' => $r->home_currency,
                'email_verified_at' => $r->validated_stamp,
                'created_at' => $r->created_stamp,
                'updated_at' => $r->updated_stamp,
            ]);
            if ($isNew) {
                // A random modern password: the user signs in via legacy_password or resets.
                $user->password = Hash::make(Str::random(40));
                $user->legacy_password = str_starts_with((string) $r->password, LegacyPassword::PREFIX) ? $r->password : null;
            }
            $user->save();
            $user->syncRoles($r->is_admin ? Role::Admin->value : Role::User->value);
        }
    }

    private function campaigns($old): void
    {
        foreach ($old->table('campaign')->orderBy('id')->get() as $r) {
            Campaign::updateOrCreate(['id' => $r->id], [
                'name' => $r->name,
                'url' => $r->URL,
                'site' => $r->site,
                'target' => $r->target,
                'pledged' => $r->pledged,
                'currency' => $r->currency,
                'status' => $r->status ?: null,
                'creator' => $r->creator,
                'category' => $r->category,
                'photo' => $r->photo,
                'country' => $r->country,
                'backer_count' => $r->backer_count,
                'date_start' => $r->date_start,
                'date_end' => $r->date_end,
                'date_checked' => $r->date_checked,
                'created_at' => $r->date_created,
                'updated_at' => $r->date_modified,
            ]);
        }
    }

    private function pledges($old): void
    {
        $userIds = User::pluck('id')->flip();
        $campaignIds = Campaign::pluck('id')->flip();

        foreach ($old->table('pledge')->orderBy('id')->get() as $r) {
            if (! $userIds->has($r->user_id) || ! $campaignIds->has($r->campaign_id)) {
                $this->warn("Skipping pledge {$r->id}: missing user or campaign.");

                continue;
            }
            Pledge::updateOrCreate(['id' => $r->id], [
                'user_id' => $r->user_id,
                'campaign_id' => $r->campaign_id,
                'backing_tier' => $r->backing_tier,
                'description' => $r->description,
                'value' => $r->value,
                'delivered' => $r->is_delivered ?: 'No',
                'date_promised' => $r->date_promised,
                'date_reasonable' => $r->date_reasonable,
                'date_delivered' => $r->date_delivered,
                'created_at' => $r->date_created,
                'updated_at' => $r->date_modified,
            ]);
        }
    }

    private function logs($old): void
    {
        $campaignIds = Campaign::pluck('id')->flip();
        $pledgeIds = Pledge::pluck('id')->flip();

        foreach ($old->table('campaign_log')->orderBy('id')->get() as $r) {
            if (! $campaignIds->has($r->crowdfund_id)) {
                continue;
            }
            CampaignLog::updateOrCreate(['id' => $r->id], [
                'campaign_id' => $r->crowdfund_id,
                'entry' => $r->entry ?? '',
                'created_at' => $r->date_created,
                'updated_at' => $r->date_created,
            ]);
        }
        foreach ($old->table('pledge_log')->orderBy('id')->get() as $r) {
            if (! $pledgeIds->has($r->pledge_id)) {
                continue;
            }
            PledgeLog::updateOrCreate(['id' => $r->id], [
                'pledge_id' => $r->pledge_id,
                'entry' => $r->entry ?? '',
                'created_at' => $r->date_created,
                'updated_at' => $r->date_created,
            ]);
        }
    }

    private function rates($old): void
    {
        foreach ($old->table('currency_conversion')->orderBy('id')->get() as $r) {
            $data = json_decode((string) $r->conversions, true);
            if (! is_array($data) || ! isset($data['rates']) || ! $r->date) {
                $this->warn("Skipping exchange rate row {$r->id}: unreadable.");

                continue;
            }
            ExchangeRate::updateOrCreate(['date' => $r->date], [
                'base' => $data['base'] ?? 'USD',
                'rates' => $data['rates'],
            ]);
        }
    }
}
```

- [ ] **Step 5: Run, expect PASS** (`./vendor/bin/pest tests/Feature/ImportLegacyTest.php`, 3 tests).

- [ ] **Step 6: Commit** (`🎇 Add legacy database importer`).

---

### Task 8: Dry-run against the real backup

Manual verification; nothing here is committed. The dump `data/materialistic.sql` contains real user data: never print rows, never commit it.

- [ ] **Step 1: Load the dump into a scratch MariaDB database**

```bash
mariadb -e 'CREATE DATABASE materialistic_legacy'
mariadb materialistic_legacy < data/materialistic.sql
```
(If `mariadb` needs credentials, set `LEGACY_DB_USERNAME`/`LEGACY_DB_PASSWORD` in `.env` and pass `-u/-p`.)

- [ ] **Step 2: Import into a throwaway SQLite database**

```bash
cp .env /tmp/env.bak
DB_DATABASE=/tmp/materialistic-import.sqlite php artisan migrate --force
DB_DATABASE=/tmp/materialistic-import.sqlite php artisan db:seed --class=RoleSeeder
DB_DATABASE=/tmp/materialistic-import.sqlite php artisan materialistic:import-legacy
```
Expected: `Imported N users, N campaigns, N pledges, N rates.` with counts matching `SELECT COUNT(*)` on the legacy tables (minus warned skips). Review every `Skipping...` warning.

- [ ] **Step 3: Check encoding by counts, not content**

```bash
DB_DATABASE=/tmp/materialistic-import.sqlite php artisan tinker --execute='echo \App\Models\Campaign::where("name","like","%Ã%")->count();'
```
Expected: `0`. A non-zero count means the latin1 tables hold UTF-8 bytes read as latin1; in that case set the `legacy` connection `charset` to `latin1` so the bytes pass through unconverted, rerun on a fresh DB, and recheck. Record the outcome in the spec's "Findings" section.

- [ ] **Step 4: Check the password path**

With `LEGACY_ENCRYPTION_KEY` set in `.env`, ask the user to sign in with their own account on a local `php artisan serve` using the throwaway DB. Expected: login succeeds and that user's `legacy_password` becomes NULL.

- [ ] **Step 5: Clean up**: `rm /tmp/materialistic-import.sqlite`; leave the scratch MariaDB database for later plans or drop it.

---

### Task 9: AI tooling borrowed from the laravel-ai-starter plugin

Adopt only the parts compatible with this stack (the plugin's Herd/MySQL/Livewire/VitePress steps are not used). Source dir: `T=/home/aquarion/.claude/plugins/cache/anthropic-plugin-directory/laravel-ai-starter/1.0.0-5f0b4caf9613/skills/new-laravel-project/templates`.

- [ ] **Step 1: Copy guidelines** (not `filament.md`; there is no Filament)

```bash
mkdir -p .ai/guidelines
for f in actions code-style controllers documentation naming routing testing; do cp "$T/guidelines/$f.md" .ai/guidelines/; done
```
The templates are in German. Read them, and where one conflicts with the starter kit's existing conventions (Pint config, Pest `--parallel`), keep the kit's and edit the guideline.

- [ ] **Step 2: Conform the tests to `testing.md`.** It requires `test('it ...', fn)` instead of `it('...')` and no helper functions or shared `beforeEach` closures: every test sets up inline. Rewrite the tests written in Tasks 3-7 accordingly (edit by hand with the Edit tool; no sed), then run `php artisan test --parallel`. Expected: PASS.

- [ ] **Step 3: AGENTS.md** at the repo root:

```markdown
# Agent Instructions

- Follow all guidelines in `.ai/guidelines/`
- Run `vendor/bin/pint` before committing PHP changes
- Run `php artisan test --parallel` before committing
- Use Pest for testing, never PHPUnit directly
- Use factories for test data
- Follow Laravel conventions over custom solutions
```

- [ ] **Step 4: Dev packages**

```bash
composer require --dev barryvdh/laravel-ide-helper barryvdh/laravel-debugbar --ignore-platform-req=ext-opentelemetry
php artisan ide-helper:generate && php artisan ide-helper:models --nowrite && php artisan ide-helper:meta
```
Add the generated `_ide_helper*.php` and `.phpstorm.meta.php` to `.gitignore`. Optional: `composer require --dev laravel/boost` and `php artisan boost:install` if the user wants Boost (its MCP server failed to connect in the planning session, so verify first).

- [ ] **Step 4b: Boost best-practice test conventions.** In `tests/Pest.php` swap `RefreshDatabase` for `LazilyRefreshDatabase` (Boost `rules/testing.md`). In `SchemaTest`, assert persistence with `$this->assertModelExists($pledge)` where a raw DB assertion would otherwise be used. Add factory states as later plans need them (e.g. `Pledge::factory()->delivered()`), not speculatively.

- [ ] **Step 5: Add `Model::preventLazyLoading(! app()->isProduction());`** to `AppServiceProvider::boot()`, run the full suite, fix any N+1 it surfaces.

- [ ] **Step 6: Commit** (`⚙️ Add AI guidelines, AGENTS.md, IDE helper and debugbar`).

---

### Task 10: Quality gates, changelog, draft PR

- [ ] **Step 0: Update dependencies and audit.** The starter kit's lockfile carries 54 advisories (Laravel, Symfony, Guzzle, ...). Run `composer update --ignore-platform-req=ext-opentelemetry` then `composer audit`; expected: no advisories (or list any that remain with their reason). Run the full suite after updating.

- [x] **Step 0b: Passkey API verification gap.** Done in the security-review fix commit: `EnsureVerifiedForPasskeys` (web group) blocks unverified users on the passkey management routes, and `ResetUserPassword` revokes passkeys, clears `legacy_password`, rotates `remember_token` and deletes database sessions in one transaction. Limitation for the PR note: with the kit's default `redis` session driver, live sessions cannot be enumerated per user, so only `database`-driver sessions are deleted.

- [ ] **Step 1: Run the gates**

```bash
composer lint
composer stan
./vendor/bin/pest
```
Expected: all clean/PASS. Fix findings (Larastan may want return-type generics on the model relations: add `/** @return HasMany<Pledge, $this> */` style docblocks as it asks).

- [ ] **Step 2: Changelog.** Under **Unreleased** in `CHANGELOG.md` add: "Rebuilt on Laravel 13 from laravel-starter-kit: Fortify auth with passkeys, spatie roles, new schema, legacy importer."

- [ ] **Step 3: Replace README.md** with a short description plus `composer setup`, `php artisan materialistic:import-legacy` and the `LEGACY_*` env vars.

- [ ] **Step 4: Commit, push and open a draft PR**

```bash
git branch --show-current            # expect: laravel-rebuild
git add -A
git commit -m "📖 Update changelog and README for Laravel rebuild

Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>"
git push -u origin laravel-rebuild
gh pr create --draft --title "Rebuild Materialistic on Laravel (foundation)" --body "Plan 1 of the Laravel rebuild: scaffold, Fortify + passkeys, roles, schema, legacy importer. See docs/superpowers/plans/2026-12-18-laravel-foundation.md.

🤖 Generated with [Claude Code](https://claude.com/claude-code)"
```
