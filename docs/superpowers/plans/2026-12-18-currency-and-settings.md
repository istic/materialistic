# Materialistic Laravel Rebuild: Plan 3 (Currency Conversion and Account Settings) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Convert pledge values between currencies from stored daily exchange rates (fetched on a schedule, never during a page request), and let users set their home currency, pronoun and name.

**Architecture:** `CurrencyConversionService` reads the `exchange_rates` table (rates relative to a base, normally USD) and converts via the base; a `rates:fetch` Artisan command pulls Open Exchange Rates once a day with the Http client (timeouts, retry, `throw()`); an account settings page edits `name`, `pronoun`, `home_currency`. The dashboards (Plan 4) consume the service and the home currency.

**Why this order:** the old dashboards convert every pledge to the user's `home_currency`; they cannot be built before conversion exists. The old code fetched rates synchronously inside page rendering and rounded results to whole units; this plan does neither.

**Tech Stack:** Laravel 13 Http client + scheduler, Pest 4 (`test('it ...')`, `Pest\Laravel` functions, no helpers, factories for models), Blade.

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`. **Conventions:** `.ai/guidelines/*.md`, `.claude/skills/laravel-best-practices` (http-client, scheduling, config rules).

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit: `git branch --show-current` must print `laravel-rebuild`; run the full CI set `composer lint:check && composer stan && npx biome ci resources/ && composer test` (plus `npm run build` when views change). Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Never stage `.claude/settings.json`.

---

## File structure

- `app/Services/CurrencyConversionService.php`; `app/Models/ExchangeRate.php` (+ factory); `database/factories/ExchangeRateFactory.php`; `app/Providers/AppServiceProvider.php` (singleton)
- `app/Console/Commands/FetchExchangeRates.php`; `routes/console.php` (schedule); `config/services.php`; `.env.example`
- `app/Http/Requests/UpdateAccountSettingsRequest.php`; `app/Http/Controllers/{ShowAccountSettingsController,UpdateAccountSettingsController}.php`; `resources/views/account/settings.blade.php`; nav link in `resources/views/components/layouts/app.blade.php`; `routes/web.php`
- Tests: `tests/Feature/{CurrencyConversionServiceTest,FetchExchangeRatesTest,AccountSettingsTest}.php`

---

### Task 1: Currency conversion service

**Files:**
- Create: `app/Services/CurrencyConversionService.php`, `database/factories/ExchangeRateFactory.php`, `tests/Feature/CurrencyConversionServiceTest.php`
- Modify: `app/Models/ExchangeRate.php` (add `HasFactory`), `app/Providers/AppServiceProvider.php`

Rules: rates are stored as `{currency: units per 1 base}` with an implicit `base => 1`. For a date, use the newest stored row on or before it; `null` or a future date means the newest row overall. Missing rows or currencies return `null` (callers decide what to show); results are not rounded.

- [ ] **Step 1: Failing test** `tests/Feature/CurrencyConversionServiceTest.php`

```php
<?php

use App\Models\ExchangeRate;
use App\Services\CurrencyConversionService;
use Illuminate\Support\Carbon;

test('it returns the value unchanged when currencies match, even with no rates', function () {
    expect(app(CurrencyConversionService::class)->convert(12.5, 'GBP', 'GBP'))->toBe(12.5);
});

test('it converts through the base currency without rounding', function () {
    ExchangeRate::factory()->create([
        'date' => '2024-01-10',
        'base' => 'USD',
        'rates' => ['GBP' => 0.8, 'EUR' => 0.9],
    ]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP'))->toBe(80.0)
        ->and($service->convert(80.0, 'GBP', 'USD'))->toBe(100.0)
        ->and($service->convert(80.0, 'GBP', 'EUR'))->toBe(90.0)
        ->and($service->convert(10.0, 'USD', 'EUR'))->toBe(9.0)
        ->and($service->convert(1.0, 'USD', 'GBP'))->toBe(0.8);
});

test('it uses the newest rates on or before the date, and the newest overall when no date is given', function () {
    ExchangeRate::factory()->create(['date' => '2024-01-01', 'rates' => ['GBP' => 0.5]]);
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2024-01-15')))->toBe(50.0)
        ->and($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2024-02-01')))->toBe(80.0)
        ->and($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2030-01-01')))->toBe(80.0)
        ->and($service->convert(100.0, 'USD', 'GBP'))->toBe(80.0);
});

test('it returns null when there are no rates for the date or the currency is unknown', function () {
    ExchangeRate::factory()->create(['date' => '2024-02-01', 'rates' => ['GBP' => 0.8]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'USD', 'GBP', Carbon::parse('2023-01-01')))->toBeNull()
        ->and($service->convert(100.0, 'USD', 'XYZ'))->toBeNull()
        ->and($service->convert(100.0, 'XYZ', 'GBP'))->toBeNull();
});

test('it returns null when there are no rates at all', function () {
    expect(app(CurrencyConversionService::class)->convert(100.0, 'USD', 'GBP'))->toBeNull();
});

test('it handles a non-USD base', function () {
    ExchangeRate::factory()->create(['date' => '2024-01-10', 'base' => 'EUR', 'rates' => ['USD' => 1.1, 'GBP' => 0.85]]);
    $service = app(CurrencyConversionService::class);

    expect($service->convert(100.0, 'EUR', 'GBP'))->toBe(85.0)
        ->and(round($service->convert(110.0, 'USD', 'EUR'), 6))->toBe(100.0);
});
```

- [ ] **Step 2: Run, expect FAIL** (`./vendor/bin/pest tests/Feature/CurrencyConversionServiceTest.php`).

- [ ] **Step 3: Implement.** In `app/Models/ExchangeRate.php` add `use Illuminate\Database\Eloquent\Factories\HasFactory;`, `/** @use HasFactory<ExchangeRateFactory> */ use HasFactory;` (import `Database\Factories\ExchangeRateFactory`).

`database/factories/ExchangeRateFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\ExchangeRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExchangeRate> */
class ExchangeRateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->date(),
            'base' => 'USD',
            'rates' => ['GBP' => 0.8, 'EUR' => 0.9],
        ];
    }
}
```

`app/Services/CurrencyConversionService.php`:
```php
<?php

namespace App\Services;

use App\Models\ExchangeRate;
use Illuminate\Support\Carbon;

class CurrencyConversionService
{
    /** @var array<string, ExchangeRate|null> */
    private array $cache = [];

    /** Convert $value between currencies using stored rates; null when a rate is unavailable. */
    public function convert(float $value, string $from, string $to, ?Carbon $date = null): ?float
    {
        if ($from === $to) {
            return $value;
        }

        $row = $this->ratesFor($date);

        if ($row === null) {
            return null;
        }

        $fromRate = $this->rate($row, $from);
        $toRate = $this->rate($row, $to);

        if ($fromRate === null || $toRate === null || $fromRate === 0.0) {
            return null;
        }

        return $value / $fromRate * $toRate;
    }

    private function ratesFor(?Carbon $date): ?ExchangeRate
    {
        $key = $date?->toDateString() ?? 'latest';

        if (! array_key_exists($key, $this->cache)) {
            $this->cache[$key] = ExchangeRate::query()
                ->when($date !== null, fn ($query) => $query->whereDate('date', '<=', $date->toDateString()))
                ->orderByDesc('date')
                ->first();
        }

        return $this->cache[$key];
    }

    private function rate(ExchangeRate $row, string $currency): ?float
    {
        if ($currency === $row->base) {
            return 1.0;
        }

        $rate = $row->rates[$currency] ?? null;

        return is_numeric($rate) ? (float) $rate : null;
    }
}
```
In `AppServiceProvider::register()` add `$this->app->singleton(CurrencyConversionService::class);` (per-request memo of rate lookups; add the import). Add `@property array<string, float> $rates` and `@property Carbon $date` docblock on `ExchangeRate` if Larastan asks.

- [ ] **Step 4: Run, expect PASS**; run the full CI set.

- [ ] **Step 5: Commit** (`🎇 Add currency conversion service`).

---

### Task 2: Fetch exchange rates daily

**Files:**
- Create: `app/Console/Commands/FetchExchangeRates.php`, `tests/Feature/FetchExchangeRatesTest.php`
- Modify: `config/services.php`, `.env.example`, `routes/console.php`

- [ ] **Step 1: Failing test** `tests/Feature/FetchExchangeRatesTest.php`

```php
<?php

use App\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

test('it stores the latest rates under today', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/latest.json*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.8, 'EUR' => 0.9]]),
    ]);

    artisan('rates:fetch')->assertSuccessful();

    $row = ExchangeRate::firstOrFail();

    expect($row->date->toDateString())->toBe(now()->toDateString())
        ->and($row->base)->toBe('USD')
        ->and($row->rates)->toBe(['GBP' => 0.8, 'EUR' => 0.9]);

    Http::assertSent(fn ($request) => $request['app_id'] === 'key123');
});

test('it fetches historical rates for a given date', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake([
        'openexchangerates.org/api/historical/2024-01-10.json*' => Http::response(['base' => 'USD', 'rates' => ['GBP' => 0.79]]),
    ]);

    artisan('rates:fetch', ['--date' => '2024-01-10'])->assertSuccessful();

    expect(ExchangeRate::firstOrFail()->date->toDateString())->toBe('2024-01-10');
});

test('it skips a date that is already stored without calling the api', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    ExchangeRate::factory()->create(['date' => '2024-01-10']);

    artisan('rates:fetch', ['--date' => '2024-01-10'])->assertSuccessful();

    expect(ExchangeRate::count())->toBe(1);
    Http::assertNothingSent();
});

test('it fails without an app id', function () {
    config(['services.openexchangerates.app_id' => null]);
    Http::preventStrayRequests();

    artisan('rates:fetch')->assertFailed();

    expect(ExchangeRate::count())->toBe(0);
});

test('it fails and stores nothing when the api errors or returns junk', function () {
    config(['services.openexchangerates.app_id' => 'key123']);
    Http::preventStrayRequests();
    Http::fake(['openexchangerates.org/*' => Http::response('nope', 500)]);

    artisan('rates:fetch')->assertFailed();
    expect(ExchangeRate::count())->toBe(0);

    Http::fake(['openexchangerates.org/*' => Http::response(['unexpected' => true])]);

    artisan('rates:fetch')->assertFailed();
    expect(ExchangeRate::count())->toBe(0);
});

test('it rejects a malformed date option', function () {
    config(['services.openexchangerates.app_id' => 'key123']);

    artisan('rates:fetch', ['--date' => 'yesterday-ish'])->assertFailed();
});

test('it is scheduled daily', function () {
    artisan('schedule:list')->expectsOutputToContain('rates:fetch')->assertSuccessful();
});
```
(If `Http::fake` called twice in one test does not replace the first fake in this Laravel version, split the last test into two tests; keep the assertions.)

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `config/services.php`: add `'openexchangerates' => ['app_id' => env('OPENEXCHANGERATES_APP_ID')],`; `.env.example`: add `OPENEXCHANGERATES_APP_ID=`.

`app/Console/Commands/FetchExchangeRates.php`:
```php
<?php

namespace App\Console\Commands;

use App\Models\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

class FetchExchangeRates extends Command
{
    protected $signature = 'rates:fetch {--date= : Fetch the historical rates for YYYY-MM-DD instead of the latest}';

    protected $description = 'Fetch exchange rates from Open Exchange Rates and store them for the date';

    public function handle(): int
    {
        $appId = config('services.openexchangerates.app_id');

        if (! is_string($appId) || $appId === '') {
            $this->error('OPENEXCHANGERATES_APP_ID is not set.');

            return self::FAILURE;
        }

        $option = $this->option('date');

        if ($option !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $option)) {
            $this->error('--date must look like 2024-01-31.');

            return self::FAILURE;
        }

        $date = $option !== null ? Carbon::parse((string) $option) : now();

        if (ExchangeRate::whereDate('date', $date->toDateString())->exists()) {
            $this->info("Rates for {$date->toDateString()} are already stored.");

            return self::SUCCESS;
        }

        $path = $option !== null ? "historical/{$date->toDateString()}.json" : 'latest.json';

        try {
            $json = Http::timeout(10)->connectTimeout(5)->retry(3, 500)
                ->get("https://openexchangerates.org/api/{$path}", ['app_id' => $appId])
                ->throw()
                ->json();
        } catch (RequestException $e) {
            $this->error('Open Exchange Rates request failed: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! is_array($json) || ! isset($json['rates']) || ! is_array($json['rates'])) {
            $this->error('Open Exchange Rates returned an unexpected response.');

            return self::FAILURE;
        }

        ExchangeRate::create([
            'date' => $date->toDateString(),
            'base' => is_string($json['base'] ?? null) ? $json['base'] : 'USD',
            'rates' => $json['rates'],
        ]);

        $this->info("Stored rates for {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
```
(Connection failures raise `ConnectionException`; catch it too if Larastan or the test run shows it escaping: `catch (RequestException|ConnectionException $e)`.)

`routes/console.php`: add `use Illuminate\Support\Facades\Schedule;` and
```php
Schedule::command('rates:fetch')->dailyAt('02:15')->onOneServer()->withoutOverlapping();
```

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Fetch exchange rates daily`).

---

### Task 3: Account settings (name, pronoun, home currency)

**Files:**
- Create: `app/Http/Requests/UpdateAccountSettingsRequest.php`, `app/Http/Controllers/ShowAccountSettingsController.php`, `app/Http/Controllers/UpdateAccountSettingsController.php`, `resources/views/account/settings.blade.php`, `tests/Feature/AccountSettingsTest.php`
- Modify: `routes/web.php`, `resources/views/components/layouts/app.blade.php`

- [ ] **Step 1: Failing test** `tests/Feature/AccountSettingsTest.php`

```php
<?php

use App\Enums\Pronoun;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\put;

test('it shows the settings form with current values', function () {
    actingAs(User::factory()->create(['name' => 'Ada', 'pronoun' => Pronoun::Spivak, 'home_currency' => 'GBP']));

    get('/account/settings')->assertOk()->assertSee('Ada')->assertSee('GBP')->assertSee('Ey (Spivak)');
});

test('it updates name pronoun and home currency', function () {
    $user = User::factory()->create();
    actingAs($user);

    put('/account/settings', ['name' => 'Grace', 'pronoun' => 'FEMALE', 'home_currency' => 'eur'])
        ->assertRedirect('/account/settings');

    $user->refresh();

    expect($user->name)->toBe('Grace')
        ->and($user->pronoun)->toBe(Pronoun::Female)
        ->and($user->home_currency)->toBe('EUR');
});

test('it allows clearing pronoun and home currency', function () {
    $user = User::factory()->create(['pronoun' => Pronoun::Male, 'home_currency' => 'GBP']);
    actingAs($user);

    put('/account/settings', ['name' => 'Same', 'pronoun' => '', 'home_currency' => ''])->assertRedirect('/account/settings');

    expect($user->fresh()->pronoun)->toBeNull()
        ->and($user->fresh()->home_currency)->toBeNull();
});

test('it validates the settings', function () {
    actingAs(User::factory()->create());

    put('/account/settings', ['name' => '', 'pronoun' => 'ROBOT', 'home_currency' => 'POUNDS'])
        ->assertSessionHasErrors(['name', 'pronoun', 'home_currency']);
});

test('it cannot change email, password or roles through the settings form', function () {
    $user = User::factory()->create(['email' => 'keep@example.test']);
    $originalPassword = $user->password;
    actingAs($user);

    put('/account/settings', [
        'name' => 'Ok', 'email' => 'evil@example.test', 'is_admin' => true,
        'password' => 'hacked-pass-1', // pragma: allowlist secret
    ]);

    expect($user->fresh()->email)->toBe('keep@example.test')
        ->and($user->fresh()->password)->toBe($originalPassword)
        ->and($user->fresh()->hasRole('admin'))->toBeFalse();
});

test('it keeps guests and unverified users out', function () {
    get('/account/settings')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/account/settings')->assertRedirect('/email/verify');
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `UpdateAccountSettingsRequest` (`authorize()` returns true: the route is the signed-in user's own and middleware guards it; `prepareForValidation` uppercases `home_currency` when a string; rules: `'name' => ['required','string','max:255']`, `'pronoun' => ['nullable', Rule::enum(Pronoun::class)]`, `'home_currency' => ['nullable','string','size:3','alpha']`).

`ShowAccountSettingsController`: returns `view('account.settings', ['user' => $request->user(), 'pronouns' => Pronoun::cases()])`.

`UpdateAccountSettingsController`:
```php
public function __invoke(UpdateAccountSettingsRequest $request): RedirectResponse
{
    $request->user()->update($request->validated());

    return redirect()->route('account.settings')->with('status', 'Settings saved.');
}
```
(`User::$fillable` must include `name`, `pronoun`, `home_currency`; it already lists these. Only validated keys are written, so email/password/roles cannot change.)

Routes in the auth+verified group: `Route::get('/account/settings', ShowAccountSettingsController::class)->name('account.settings'); Route::put('/account/settings', UpdateAccountSettingsController::class)->name('account.settings.update');`

`resources/views/account/settings.blade.php`:
```blade
<x-layouts.app title="Settings">
    <form method="POST" action="{{ route('account.settings.update') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        @method('PUT')
        <label class="block text-sm">Name <input name="name" value="{{ old('name', $user->name) }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Pronouns
            <select name="pronoun" class="w-full border rounded p-2">
                <option value="">Prefer not to say</option>
                @foreach ($pronouns as $pronoun)
                    <option value="{{ $pronoun->value }}" @selected(old('pronoun', $user->pronoun?->value) === $pronoun->value)>{{ $pronoun->label() }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Home currency (3 letters, e.g. GBP)
            <input name="home_currency" value="{{ old('home_currency', $user->home_currency) }}" maxlength="3" class="w-full border rounded p-2">
        </label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save</button>
    </form>
</x-layouts.app>
```
Add `<a href="{{ route('account.settings') }}" class="underline">Settings</a>` to the nav in `layouts/app.blade.php`.

- [ ] **Step 4: Run, expect PASS**; full CI set including `npm run build`. **Step 5: Commit** (`🎇 Add account settings`).

---

### Task 4: Docs, changelog, push

- [ ] **Step 1:** `.documentation/currency.md` (per `.ai/guidelines/documentation.md`): how rates are stored and looked up, `php artisan rates:fetch [--date=]`, the daily schedule (needs the scheduler running: `* * * * * php artisan schedule:run`), `OPENEXCHANGERATES_APP_ID`, how to backfill (`rates:fetch --date=...` per day; the imported legacy rates already cover 2013 onward), null results when a rate is missing, and the settings page.
- [ ] **Step 2:** CHANGELOG entry under Unreleased: "Currency conversion service with a daily `rates:fetch` job (Open Exchange Rates) and an account settings page (name, pronoun, home currency)."
- [ ] **Step 3:** Full CI set + `composer audit`. Expected: all green.
- [ ] **Step 4:** Commit (`📖 Document currency conversion`), `git push origin laravel-rebuild`, then poll `gh pr checks 9` until `test` and `build-and-push` finish and report their conclusions. `deploy-staging` is known to fail with "missing server host" (no staging configured): do not change workflows or repo variables.
