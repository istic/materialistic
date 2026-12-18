# Materialistic Laravel Rebuild: Plan 2 (Campaigns and Pledges) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Signed-in, verified users can add a campaign by hand, record and edit their pledges, mark delivery state, and see their pledges with lateness status on `/my/projects`.

**Architecture:** Single-action invokable controllers, `FormRequest` classes for validation and authorization, small `Action` classes with `execute()` for writes, a `PledgePolicy` for ownership, and deadline/lateness logic on the `Pledge` model driven by a session "reasonable dates" toggle. Blade views share a new `x-layouts.app` layout.

**Tech Stack:** Laravel 13, Pest 4 (tests in the project's `test('it ...')` + `Pest\Laravel` function style, no helpers, everything inline, factories only), Blade + Tailwind.

**Out of scope (later plans):** scrapers (Plan 5), chart dashboards (`/my/stats`, `/my/by-*`, Plan 3), currency totals (Plan 4), admin area (Plan 6).

**Spec:** `docs/superpowers/specs/2026-12-18-laravel-rebuild-design.md`. **Conventions:** `.ai/guidelines/*.md` (actions use `execute()`, class suffixes by function, `$request->validated()`, no closure routes, `test('it ...')`), `.claude/skills/laravel-best-practices`.

Working directory: `/home/aquarion/code/istic/materialistic`. Before every commit run `git branch --show-current` (must print `laravel-rebuild`). Commit messages end with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`. Never stage `.claude/settings.json`. **Before every commit run the full CI set locally**: `composer lint:check && composer stan && npx biome ci resources/ && composer test` (CI also runs Biome; skipping it broke PR #9 once).

---

## File structure

- `app/Actions/Legacy/NormaliseLegacyDateAction.php` (importer helper)
- `app/Enums/PledgeStatus.php`; `app/Models/Pledge.php` (modified: scopes, deadline/lateness/status, saving invariant)
- `app/Policies/PledgePolicy.php`
- `app/Http/Requests/{StoreCampaignRequest,StorePledgeRequest,UpdatePledgeRequest,UpdatePledgeDeliveryRequest,ListPledgesRequest}.php`
- `app/Actions/{CreateCampaignAction,StorePledgeAction}.php`
- `app/Http/Controllers/...`: `ToggleReasonableController`, `CreateCampaignController`, `StoreCampaignController`, `CreatePledgeController`, `StorePledgeController`, `EditPledgeController`, `UpdatePledgeController`, `DestroyPledgeController`, `UpdatePledgeDeliveryController`, `ListPledgesController`
- `resources/views/components/layouts/app.blade.php`; `resources/views/campaigns/create.blade.php`; `resources/views/pledges/{create,edit,_form,index}.blade.php`
- `routes/web.php`; `.documentation/pledges.md`; tests under `tests/Feature/` and `tests/Unit/`

---

### Task 1: Importer converts zero-dates to null

MariaDB zero-dates (`0000-00-00`, `0000-00-00 00:00:00`) in the legacy data would be written verbatim and break Eloquent's date casts (the old app used `0000-00-00` as "no date").

**Files:**
- Create: `app/Actions/Legacy/NormaliseLegacyDateAction.php`, `tests/Unit/NormaliseLegacyDateActionTest.php`
- Modify: `app/Console/Commands/ImportLegacy.php`, `tests/Feature/ImportLegacyTest.php`

- [ ] **Step 1: Failing unit test** `tests/Unit/NormaliseLegacyDateActionTest.php`

```php
<?php

use App\Actions\Legacy\NormaliseLegacyDateAction;

test('it turns legacy zero dates and empty values into null', function () {
    $action = new NormaliseLegacyDateAction;

    expect($action->execute('0000-00-00'))->toBeNull()
        ->and($action->execute('0000-00-00 00:00:00'))->toBeNull()
        ->and($action->execute(''))->toBeNull()
        ->and($action->execute(null))->toBeNull();
});

test('it keeps real dates unchanged', function () {
    $action = new NormaliseLegacyDateAction;

    expect($action->execute('2014-01-02'))->toBe('2014-01-02')
        ->and($action->execute('2014-01-02 03:04:05'))->toBe('2014-01-02 03:04:05');
});
```

- [ ] **Step 2: Run, expect FAIL** (`./vendor/bin/pest tests/Unit/NormaliseLegacyDateActionTest.php`: class not found).

- [ ] **Step 3: Implement** `app/Actions/Legacy/NormaliseLegacyDateAction.php`

```php
<?php

namespace App\Actions\Legacy;

class NormaliseLegacyDateAction
{
    public function execute(?string $value): ?string
    {
        if ($value === null || $value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return $value;
    }
}
```

- [ ] **Step 4: Use it in the importer.** In `app/Console/Commands/ImportLegacy.php`: add a `private NormaliseLegacyDateAction $dates;` property assigned in a constructor (`public function __construct() { parent::__construct(); $this->dates = new NormaliseLegacyDateAction; }`), and wrap **every** legacy date/datetime value written (`validated_stamp`, `created_stamp`, `updated_stamp`, `date_start`, `date_end`, `date_checked`, `date_created`, `date_modified`, `date_promised`, `date_reasonable`, `date_delivered`, and the log `date_created` values) in `$this->dates->execute($r->field)`. `created_at`/`updated_at` fallbacks: where a legacy created stamp normalises to null, leave the column null (Eloquent will not fill it because the importer runs unguarded; acceptable for old rows).
 Also update `isSameAccount()` to compare against `$this->dates->execute($legacy->created_stamp)` and `...validated_stamp`.

- [ ] **Step 5: Extend an existing importer test.** In `tests/Feature/ImportLegacyTest.php`, in the test that asserts pledge 20 fields, add to the legacy pledge fixture `'date_promised' => '0000-00-00', 'date_delivered' => '0000-00-00'` and assert `Pledge::find(20)->date_promised` and `->date_delivered` are `null` after import.

- [ ] **Step 6: Run the full CI set** (see header). Expected: all green.

- [ ] **Step 7: Commit** (`🪳 Importer: turn legacy zero-dates into null`).

---

### Task 2: Pledge deadline, lateness and status

Port `deadline()`, `is_late()`, `lateness()` and `status()` from the old `Pledge_Object`. "Reasonable mode" (a per-session toggle in the old app) chooses `date_reasonable` over `date_promised` when set.

**Files:**
- Create: `app/Enums/PledgeStatus.php`, `tests/Feature/PledgeStatusTest.php`
- Modify: `app/Models/Pledge.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgeStatusTest.php`

```php
<?php

use App\Enums\Delivered;
use App\Enums\PledgeStatus;
use App\Models\Pledge;
use Illuminate\Support\Carbon;

test('it uses the promised date as the deadline unless reasonable mode has a reasonable date', function () {
    $pledge = Pledge::factory()->create([
        'date_promised' => '2024-01-01',
        'date_reasonable' => '2024-03-01',
    ]);

    expect($pledge->deadline(reasonable: false)->toDateString())->toBe('2024-01-01')
        ->and($pledge->deadline(reasonable: true)->toDateString())->toBe('2024-03-01');

    $without = Pledge::factory()->create(['date_promised' => '2024-01-01', 'date_reasonable' => null]);

    expect($without->deadline(reasonable: true)->toDateString())->toBe('2024-01-01');
});

test('it has no deadline and is never late without dates', function () {
    $pledge = Pledge::factory()->create(['date_promised' => null, 'date_reasonable' => null]);

    expect($pledge->deadline())->toBeNull()
        ->and($pledge->isLate())->toBeFalse()
        ->and($pledge->latenessInWeeks())->toBeNull();
});

test('it is in progress before the deadline and in progress but late after it', function () {
    Carbon::setTestNow('2024-02-01');

    $early = Pledge::factory()->create(['delivered' => Delivered::No, 'date_promised' => '2024-03-01']);
    $late = Pledge::factory()->create(['delivered' => Delivered::Partially, 'date_promised' => '2024-01-01']);

    expect($early->status())->toBe(PledgeStatus::InProgress)
        ->and($late->status())->toBe(PledgeStatus::InProgressLate);
});

test('it compares the delivery date with the deadline once delivered', function () {
    Carbon::setTestNow('2025-01-01');

    $onTime = Pledge::factory()->create([
        'delivered' => Delivered::Yes, 'date_promised' => '2024-01-10', 'date_delivered' => '2024-01-05',
    ]);
    $late = Pledge::factory()->create([
        'delivered' => Delivered::Yes, 'date_promised' => '2024-01-01', 'date_delivered' => '2024-01-15',
    ]);

    expect($onTime->status())->toBe(PledgeStatus::Arrived)
        ->and($late->status())->toBe(PledgeStatus::ArrivedLate)
        ->and($late->latenessInWeeks())->toBe(2.0);
});

test('it reports failed pledges as failed', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::Failed]);

    expect($pledge->status())->toBe(PledgeStatus::Failed)
        ->and($pledge->status()->label())->toBe('Failed');
});

test('it clears the delivery date whenever a pledge is saved as not delivered', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::Yes, 'date_delivered' => '2024-01-05']);

    $pledge->update(['delivered' => Delivered::No]);

    expect($pledge->fresh()->date_delivered)->toBeNull();
});

test('it scopes pledges to waiting and delivered', function () {
    Pledge::factory()->create(['delivered' => Delivered::No]);
    Pledge::factory()->create(['delivered' => Delivered::Partially]);
    Pledge::factory()->create(['delivered' => Delivered::Failed]);
    Pledge::factory()->create(['delivered' => Delivered::Yes]);

    expect(Pledge::waiting()->count())->toBe(3)
        ->and(Pledge::delivered()->count())->toBe(1);
});
```

- [ ] **Step 2: Run, expect FAIL** (missing enum/methods).

- [ ] **Step 3: Implement.** `app/Enums/PledgeStatus.php`:

```php
<?php

namespace App\Enums;

enum PledgeStatus: string
{
    case Arrived = 'arrived';
    case ArrivedLate = 'arrived_late';
    case Failed = 'failed';
    case InProgress = 'in_progress';
    case InProgressLate = 'in_progress_late';

    public function label(): string
    {
        return match ($this) {
            self::Arrived => 'Arrived',
            self::ArrivedLate => 'Arrived Late',
            self::Failed => 'Failed',
            self::InProgress => 'In Progress',
            self::InProgressLate => 'In Progress, but Late',
        };
    }
}
```

In `app/Models/Pledge.php` add (imports: `App\Enums\PledgeStatus`, `Illuminate\Database\Eloquent\Builder`, `Illuminate\Support\Carbon`):

```php
    protected static function booted(): void
    {
        // An undelivered pledge never has a delivery date.
        static::saving(function (Pledge $pledge): void {
            if ($pledge->delivered === Delivered::No) {
                $pledge->date_delivered = null;
            }
        });
    }

    /** @param Builder<Pledge> $query */
    public function scopeWaiting(Builder $query): void
    {
        $query->whereIn('delivered', [Delivered::No->value, Delivered::Partially->value, Delivered::Failed->value]);
    }

    /** @param Builder<Pledge> $query */
    public function scopeDelivered(Builder $query): void
    {
        $query->where('delivered', Delivered::Yes->value);
    }

    public function deadline(bool $reasonable = false): ?Carbon
    {
        return ($reasonable ? $this->date_reasonable : null) ?? $this->date_promised;
    }

    public function isLate(bool $reasonable = false): bool
    {
        $deadline = $this->deadline($reasonable);

        return $deadline !== null && ($this->date_delivered ?? now())->greaterThan($deadline);
    }

    /** Weeks between the deadline and delivery (or today if undelivered); negative when early. */
    public function latenessInWeeks(bool $reasonable = false): ?float
    {
        $deadline = $this->deadline($reasonable);

        return $deadline === null ? null : $deadline->diffInWeeks($this->date_delivered ?? now(), false);
    }

    public function status(bool $reasonable = false): PledgeStatus
    {
        return match (true) {
            $this->delivered === Delivered::Failed => PledgeStatus::Failed,
            $this->delivered === Delivered::Yes => $this->isLate($reasonable) ? PledgeStatus::ArrivedLate : PledgeStatus::Arrived,
            default => $this->isLate($reasonable) ? PledgeStatus::InProgressLate : PledgeStatus::InProgress,
        };
    }
```
(If `date_delivered`/`date_promised` carry a time component, compare on `startOfDay()` so a same-day delivery is not late; the `date` casts already give midnight.)

- [ ] **Step 4: Run, expect PASS**, then the full CI set.

- [ ] **Step 5: Commit** (`🎇 Add pledge deadline, lateness and status logic`).

---

### Task 3: App layout, navigation and the reasonable-dates toggle

**Files:**
- Create: `resources/views/components/layouts/app.blade.php`, `app/Http/Controllers/ToggleReasonableController.php`, `tests/Feature/ReasonableToggleTest.php`
- Modify: `resources/views/dashboard.blade.php`, `routes/web.php`

- [ ] **Step 1: Failing test** `tests/Feature/ReasonableToggleTest.php`

```php
<?php

use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\from;
use function Pest\Laravel\post;

test('it toggles reasonable mode in the session and returns to the previous page', function () {
    $user = User::factory()->create();
    actingAs($user);

    from('/dashboard')->post('/preferences/reasonable')->assertRedirect('/dashboard');
    expect(session('reasonable_mode'))->toBeTrue();

    from('/dashboard')->post('/preferences/reasonable')->assertRedirect('/dashboard');
    expect(session('reasonable_mode'))->toBeFalse();
});

test('it keeps guests out of the toggle', function () {
    post('/preferences/reasonable')->assertRedirect('/login');
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `app/Http/Controllers/ToggleReasonableController.php`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ToggleReasonableController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->session()->put('reasonable_mode', ! $request->session()->get('reasonable_mode', false));

        return back();
    }
}
```

Replace the `routes/web.php` body (keep `/`, `/version`, `/account/passkeys` as they are) so the authenticated routes live in one group. Add:

```php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/preferences/reasonable', ToggleReasonableController::class)->name('preferences.reasonable');
});
```
(Later tasks add routes to this group. Import controllers at the top of the file. Move `/dashboard` into the group and drop its inline `middleware([...])`.)

`resources/views/components/layouts/app.blade.php`:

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
<body class="min-h-screen bg-gray-100">
    <nav class="bg-gray-900 text-white">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-wrap gap-4 items-center text-sm">
            <a href="{{ route('dashboard') }}" class="font-semibold">{{ config('app.name') }}</a>
            <a href="/my/projects" class="underline">My pledges</a>
            <a href="{{ route('campaigns.create') }}" class="underline">Add a campaign</a>
            <a href="{{ route('account.passkeys') }}" class="underline">Passkeys</a>
            <form method="POST" action="{{ route('preferences.reasonable') }}" class="ml-auto">
                @csrf
                <button class="underline" title="Click to toggle">
                    Deadlines: {{ session('reasonable_mode', false) ? 'Reasonable' : 'Original' }}
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="underline">Log out</button>
            </form>
        </div>
    </nav>
    <main class="max-w-5xl mx-auto p-4 space-y-4">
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
(`campaigns.create` is added in Task 5; until then keep that nav link out, or add it in Task 5. The implementer should add the link in Task 5 to avoid a missing-route error.)

Change `resources/views/dashboard.blade.php` to use `<x-layouts.app title="Dashboard">` with the same body minus its own logout form.

- [ ] **Step 4: Run, expect PASS**; full CI set (existing Auth tests must stay green).

- [ ] **Step 5: Commit** (`🖼️ Add app layout, navigation and reasonable-dates toggle`).

---

### Task 4: Pledge policy

Pledges belong to one user. Campaigns are shared and need no policy yet (YAGNI: any verified user may add one; admin-only edit arrives with Plan 6).

**Files:**
- Create: `app/Policies/PledgePolicy.php`, `tests/Feature/PledgePolicyTest.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgePolicyTest.php`

```php
<?php

use App\Models\Pledge;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('it lets owners view update and delete their own pledges', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create();

    expect(Gate::forUser($user)->allows('view', $pledge))->toBeTrue()
        ->and(Gate::forUser($user)->allows('update', $pledge))->toBeTrue()
        ->and(Gate::forUser($user)->allows('delete', $pledge))->toBeTrue();
});

test('it stops other users touching a pledge', function () {
    $stranger = User::factory()->create();
    $pledge = Pledge::factory()->create();

    expect(Gate::forUser($stranger)->allows('view', $pledge))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('update', $pledge))->toBeFalse()
        ->and(Gate::forUser($stranger)->allows('delete', $pledge))->toBeFalse();
});

test('it lets any user create a pledge', function () {
    expect(Gate::forUser(User::factory()->create())->allows('create', Pledge::class))->toBeTrue();
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement** `app/Policies/PledgePolicy.php` (auto-discovered for `App\Models\Pledge`):

```php
<?php

namespace App\Policies;

use App\Models\Pledge;
use App\Models\User;

class PledgePolicy
{
    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }

    public function update(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }

    public function delete(User $user, Pledge $pledge): bool
    {
        return $pledge->user_id === $user->id;
    }
}
```

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add pledge policy`).

---

### Task 5: Add a campaign by hand

Port of the old `Campaigns::create`. A campaign whose URL already exists is not duplicated: the user is sent to add a pledge to the existing one (old behaviour).

**Files:**
- Create: `app/Http/Requests/StoreCampaignRequest.php`, `app/Actions/CreateCampaignAction.php`, `app/Http/Controllers/CreateCampaignController.php`, `app/Http/Controllers/StoreCampaignController.php`, `resources/views/campaigns/create.blade.php`, `tests/Feature/CampaignCreateTest.php`
- Modify: `routes/web.php`, `resources/views/components/layouts/app.blade.php` (add the nav link if it was left out in Task 3)

- [ ] **Step 1: Failing test** `tests/Feature/CampaignCreateTest.php`

```php
<?php

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

test('it shows the add campaign form to a verified user', function () {
    actingAs(User::factory()->create());

    get('/campaigns/create')->assertOk()->assertSee('Add a campaign');
});

test('it keeps unverified users and guests out', function () {
    get('/campaigns/create')->assertRedirect('/login');

    actingAs(User::factory()->unverified()->create());
    get('/campaigns/create')->assertRedirect('/email/verify');
});

test('it creates a manual campaign and sends the user to add a pledge', function () {
    actingAs(User::factory()->create());

    post('/campaigns', [
        'name' => 'Cool Game',
        'url' => 'https://example.test/cool-game',
        'target' => 5000,
        'status' => 'live',
        'creator' => 'Ada',
        'currency' => 'gbp',
        'category' => 'Games',
        'country' => 'gb',
    ])->assertRedirect();

    $campaign = Campaign::where('url', 'https://example.test/cool-game')->firstOrFail();

    expect($campaign->site)->toBe('manual')
        ->and($campaign->status)->toBe(CampaignStatus::Live)
        ->and($campaign->currency)->toBe('GBP')
        ->and($campaign->country)->toBe('GB');
});

test('it reuses an existing campaign with the same url instead of duplicating it', function () {
    actingAs(User::factory()->create());
    $existing = Campaign::factory()->create(['url' => 'https://example.test/dupe']);

    post('/campaigns', [
        'name' => 'Whatever',
        'url' => 'https://example.test/dupe',
        'target' => 100,
        'status' => 'live',
        'creator' => 'Bob',
        'currency' => 'USD',
        'category' => 'Games',
        'country' => 'US',
    ])->assertRedirect('/pledges/create?campaign='.$existing->id);

    expect(Campaign::where('url', 'https://example.test/dupe')->count())->toBe(1);
});

test('it validates the campaign fields', function () {
    actingAs(User::factory()->create());

    post('/campaigns', ['name' => '', 'url' => 'not a url', 'status' => 'bogus', 'currency' => 'EURO', 'country' => 'GBR'])
        ->assertSessionHasErrors(['name', 'url', 'target', 'status', 'creator', 'currency', 'category', 'country']);
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `app/Http/Requests/StoreCampaignRequest.php`:

```php
<?php

namespace App\Http\Requests;

use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth + verified middleware guard the route; campaigns are shared
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency' => is_string($this->currency) ? strtoupper($this->currency) : $this->currency,
            'country' => is_string($this->country) ? strtoupper($this->country) : $this->country,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255'],
            'target' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
            'creator' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'category' => ['required', 'string', 'max:63'],
            'country' => ['required', 'string', 'size:2'],
        ];
    }
}
```

`app/Actions/CreateCampaignAction.php`:

```php
<?php

namespace App\Actions;

use App\Models\Campaign;

class CreateCampaignAction
{
    /** @param array<string, mixed> $data validated campaign fields */
    public function execute(array $data): Campaign
    {
        return Campaign::firstOrCreate(['url' => $data['url']], [...$data, 'site' => 'manual']);
    }
}
```
(`Campaign::$fillable` already lists every key used, including `site`.)

`app/Http/Controllers/CreateCampaignController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Enums\CampaignStatus;
use Illuminate\Contracts\View\View;

class CreateCampaignController
{
    public function __invoke(): View
    {
        return view('campaigns.create', ['statuses' => CampaignStatus::cases()]);
    }
}
```

`app/Http/Controllers/StoreCampaignController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Actions\CreateCampaignAction;
use App\Http\Requests\StoreCampaignRequest;
use Illuminate\Http\RedirectResponse;

class StoreCampaignController
{
    public function __invoke(StoreCampaignRequest $request, CreateCampaignAction $action): RedirectResponse
    {
        $campaign = $action->execute($request->validated());

        return redirect()->route('pledges.create', ['campaign' => $campaign->id]);
    }
}
```

Routes (inside the auth+verified group):
```php
Route::get('/campaigns/create', CreateCampaignController::class)->name('campaigns.create');
Route::post('/campaigns', StoreCampaignController::class)->name('campaigns.store');
```
The pledge routes arrive in Task 6; to keep this task's redirect test green, add the temporary-free approach: register the `pledges.create` route in Task 5 pointing at `CreatePledgeController` is not possible yet, so **implement Tasks 5 and 6 route registration together**: in Task 5 the test only asserts the redirect URL string, but `redirect()->route('pledges.create')` needs the route to exist. Therefore in this task add the single route `Route::get('/pledges/create', CreatePledgeController::class)->name('pledges.create');` and create a minimal `CreatePledgeController` stub that returns `abort(501)`; Task 6 replaces the stub.

`resources/views/campaigns/create.blade.php`:

```blade
<x-layouts.app title="Add a campaign">
    <form method="POST" action="{{ route('campaigns.store') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        <label class="block text-sm">Name <input name="name" value="{{ old('name') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Campaign URL <input type="url" name="url" value="{{ old('url') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Funding target <input type="number" min="0" name="target" value="{{ old('target') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Status
            <select name="status" required class="w-full border rounded p-2">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ ucfirst($status->value) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm">Creator <input name="creator" value="{{ old('creator') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Currency (3 letters) <input name="currency" value="{{ old('currency') }}" maxlength="3" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Category <input name="category" value="{{ old('category') }}" required class="w-full border rounded p-2"></label>
        <label class="block text-sm">Country (2 letters) <input name="country" value="{{ old('country') }}" maxlength="2" required class="w-full border rounded p-2"></label>
        <button class="rounded bg-gray-900 text-white px-4 py-2">Add campaign</button>
    </form>
</x-layouts.app>
```

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add manual campaign creation`).

---

### Task 6: Create, edit and delete pledges

**Files:**
- Create: `app/Http/Requests/{StorePledgeRequest,UpdatePledgeRequest}.php`, `app/Actions/StorePledgeAction.php`, controllers `CreatePledgeController` (replace the Task 5 stub), `StorePledgeController`, `EditPledgeController`, `UpdatePledgeController`, `DestroyPledgeController`; views `resources/views/pledges/{create,edit,_form}.blade.php`; `tests/Feature/PledgeCrudTest.php`
- Modify: `routes/web.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgeCrudTest.php`

```php
<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\put;

test('it shows the pledge form for a campaign and warns about an existing pledge', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create(['name' => 'Cool Game']);
    Pledge::factory()->for($user)->for($campaign)->create();
    actingAs($user);

    get('/pledges/create?campaign='.$campaign->id)
        ->assertOk()
        ->assertSee('Cool Game')
        ->assertSee('You already have a pledge registered for this campaign');
});

test('it 404s the pledge form for an unknown campaign', function () {
    actingAs(User::factory()->create());

    get('/pledges/create?campaign=999999')->assertNotFound();
    get('/pledges/create')->assertNotFound();
});

test('it stores a pledge for the signed in user', function () {
    $user = User::factory()->create();
    $campaign = Campaign::factory()->create();
    actingAs($user);

    post('/pledges', [
        'campaign_id' => $campaign->id,
        'backing_tier' => 'Gold',
        'description' => 'A box',
        'value' => '49.50',
        'delivered' => 'No',
        'date_promised' => '2025-06-01',
    ])->assertRedirect('/my/projects');

    $pledge = Pledge::firstOrFail();

    expect($pledge->user_id)->toBe($user->id)
        ->and($pledge->campaign_id)->toBe($campaign->id)
        ->and($pledge->delivered)->toBe(Delivered::No)
        ->and($pledge->date_promised->toDateString())->toBe('2025-06-01');
});

test('it ignores a user_id smuggled into the request', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $campaign = Campaign::factory()->create();
    actingAs($user);

    post('/pledges', [
        'user_id' => $other->id,
        'campaign_id' => $campaign->id,
        'backing_tier' => 'Gold',
        'delivered' => 'No',
        'date_promised' => '2025-06-01',
    ]);

    expect(Pledge::firstOrFail()->user_id)->toBe($user->id);
});

test('it validates pledge fields', function () {
    actingAs(User::factory()->create());

    post('/pledges', ['campaign_id' => 999999, 'delivered' => 'Maybe', 'value' => 'lots', 'date_promised' => 'soon'])
        ->assertSessionHasErrors(['campaign_id', 'backing_tier', 'delivered', 'value', 'date_promised']);
});

test('it lets an owner edit and update their pledge', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['backing_tier' => 'Basic']);
    actingAs($user);

    get('/pledges/'.$pledge->id.'/edit')->assertOk()->assertSee('Basic');

    put('/pledges/'.$pledge->id, [
        'backing_tier' => 'Platinum',
        'delivered' => 'Yes',
        'date_promised' => '2025-01-01',
        'date_delivered' => '2025-02-01',
    ])->assertRedirect('/my/projects');

    expect($pledge->fresh()->backing_tier)->toBe('Platinum')
        ->and($pledge->fresh()->delivered)->toBe(Delivered::Yes);
});

test('it forbids touching another users pledge', function () {
    $stranger = User::factory()->create();
    $pledge = Pledge::factory()->create();
    actingAs($stranger);

    get('/pledges/'.$pledge->id.'/edit')->assertForbidden();
    put('/pledges/'.$pledge->id, ['backing_tier' => 'Hacked', 'delivered' => 'No', 'date_promised' => '2025-01-01'])->assertForbidden();
    delete('/pledges/'.$pledge->id)->assertForbidden();

    expect($pledge->fresh()->backing_tier)->not->toBe('Hacked');
});

test('it lets an owner delete their pledge', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create();
    actingAs($user);

    delete('/pledges/'.$pledge->id)->assertRedirect('/my/projects');

    expect(Pledge::count())->toBe(0);
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** Requests (both authorize via the policy):

`app/Http/Requests/StorePledgeRequest.php`:
```php
<?php

namespace App\Http\Requests;

use App\Enums\Delivered;
use App\Models\Pledge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pledge::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'backing_tier' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1023'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'delivered' => ['required', Rule::enum(Delivered::class)],
            'date_promised' => ['required', 'date'],
            'date_reasonable' => ['nullable', 'date'],
            'date_delivered' => ['nullable', 'date'],
        ];
    }
}
```

`app/Http/Requests/UpdatePledgeRequest.php`: same, but `authorize()` returns `$this->user()?->can('update', $this->route('pledge')) ?? false`, and `rules()` omits `campaign_id`.

`app/Actions/StorePledgeAction.php`:
```php
<?php

namespace App\Actions;

use App\Models\Pledge;
use App\Models\User;

class StorePledgeAction
{
    /** @param array<string, mixed> $data validated pledge fields including campaign_id */
    public function execute(User $user, array $data): Pledge
    {
        return $user->pledges()->create($data);
    }
}
```
(`user_id` is set by the relationship, so a smuggled `user_id` is ignored: it is not in `validated()`.)

Controllers (all invokable, `$request->validated()` only):

`CreatePledgeController`:
```php
public function __invoke(Request $request): View
{
    $campaign = Campaign::findOrFail($request->query('campaign'));

    return view('pledges.create', [
        'campaign' => $campaign,
        'pledge' => new Pledge,
        'hasExisting' => $request->user()->pledges()->whereBelongsTo($campaign)->exists(),
        'deliveredOptions' => Delivered::cases(),
    ]);
}
```
(`findOrFail(null)` throws a 404 as the test expects.)

`StorePledgeController`:
```php
public function __invoke(StorePledgeRequest $request, StorePledgeAction $action): RedirectResponse
{
    $action->execute($request->user(), $request->validated());

    return redirect('/my/projects')->with('status', 'Pledge saved.');
}
```

`EditPledgeController` (route-model-bound `Pledge $pledge`; authorize with `Gate::authorize('update', $pledge)`; view `pledges.edit` with `campaign => $pledge->campaign`, `pledge`, `hasExisting => false`, `deliveredOptions`).

`UpdatePledgeController`:
```php
public function __invoke(UpdatePledgeRequest $request, Pledge $pledge): RedirectResponse
{
    $pledge->update($request->validated());

    return redirect('/my/projects')->with('status', 'Pledge updated.');
}
```

`DestroyPledgeController`: `Gate::authorize('delete', $pledge); $pledge->delete(); return redirect('/my/projects')->with('status', 'Pledge deleted.');`

Routes (in the auth+verified group; replace the Task 5 stub route):
```php
Route::get('/pledges/create', CreatePledgeController::class)->name('pledges.create');
Route::post('/pledges', StorePledgeController::class)->name('pledges.store');
Route::get('/pledges/{pledge}/edit', EditPledgeController::class)->name('pledges.edit');
Route::put('/pledges/{pledge}', UpdatePledgeController::class)->name('pledges.update');
Route::delete('/pledges/{pledge}', DestroyPledgeController::class)->name('pledges.destroy');
```

Views. `resources/views/pledges/create.blade.php`:
```blade
<x-layouts.app title="Create new pledge">
    @if ($hasExisting)
        <p class="rounded bg-blue-100 p-3 text-sm">Note: You already have a pledge registered for this campaign.</p>
    @endif
    <p class="text-sm"><strong>{{ $campaign->name }}</strong> by {{ $campaign->creator }} ({{ $campaign->currency }})</p>
    <form method="POST" action="{{ route('pledges.store') }}" class="space-y-3 max-w-lg bg-white p-4 rounded shadow">
        @csrf
        <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
        @include('pledges._form')
        <button class="rounded bg-gray-900 text-white px-4 py-2">Save pledge</button>
    </form>
</x-layouts.app>
```
`resources/views/pledges/edit.blade.php`: same with title "Edit pledge", `action="{{ route('pledges.update', $pledge) }}"`, `@method('PUT')`, no hidden campaign field, plus a separate delete form (`@method('DELETE')`, `onsubmit="return confirm('Delete this pledge?')"`).

`resources/views/pledges/_form.blade.php` (fields, values from `old()` falling back to `$pledge`):
```blade
<label class="block text-sm">Backing tier <input name="backing_tier" value="{{ old('backing_tier', $pledge->backing_tier) }}" required class="w-full border rounded p-2"></label>
<label class="block text-sm">Description (what you expect to receive)
    <textarea name="description" class="w-full border rounded p-2">{{ old('description', $pledge->description) }}</textarea>
</label>
<label class="block text-sm">Pledge ({{ $campaign->currency }}) <input name="value" value="{{ old('value', $pledge->value) }}" class="w-full border rounded p-2"></label>
<fieldset class="text-sm">
    <legend>Has it been delivered?</legend>
    @foreach ($deliveredOptions as $option)
        <label class="mr-3">
            <input type="radio" name="delivered" value="{{ $option->value }}" @checked(old('delivered', $pledge->delivered->value) === $option->value)> {{ $option->value }}
        </label>
    @endforeach
</fieldset>
<label class="block text-sm">Promised date <input type="date" name="date_promised" value="{{ old('date_promised', $pledge->date_promised?->toDateString()) }}" required class="w-full border rounded p-2"></label>
<label class="block text-sm">Reasonable date (optional) <input type="date" name="date_reasonable" value="{{ old('date_reasonable', $pledge->date_reasonable?->toDateString()) }}" class="w-full border rounded p-2"></label>
<label class="block text-sm">Delivered date (optional) <input type="date" name="date_delivered" value="{{ old('date_delivered', $pledge->date_delivered?->toDateString()) }}" class="w-full border rounded p-2"></label>
```
(`new Pledge` carries the model's `delivered` default `No` via `$attributes`, so `$pledge->delivered->value` works on the create form.)

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add pledge create, edit and delete`).

---

### Task 7: Quick delivery updates

Port of `delivered`, `undeliver`, `fail`, `unfail`: one endpoint takes a delivery state and optional date. (The old `unfail` set an invalid "Waiting" value; it is now simply "No".)

**Files:**
- Create: `app/Http/Requests/UpdatePledgeDeliveryRequest.php`, `app/Http/Controllers/UpdatePledgeDeliveryController.php`, `tests/Feature/PledgeDeliveryTest.php`
- Modify: `routes/web.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgeDeliveryTest.php`

```php
<?php

use App\Enums\Delivered;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

test('it marks a pledge delivered with a date', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::No]);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'date_delivered' => '2025-03-04'])
        ->assertRedirect('/my/projects');

    expect($pledge->fresh()->delivered)->toBe(Delivered::Yes)
        ->and($pledge->fresh()->date_delivered->toDateString())->toBe('2025-03-04');
});

test('it marks a pledge failed and clears the date when reset to not delivered', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['delivered' => Delivered::Yes, 'date_delivered' => '2025-03-04']);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Failed']);
    expect($pledge->fresh()->delivered)->toBe(Delivered::Failed);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'No', 'date_delivered' => '2025-03-04']);
    expect($pledge->fresh()->delivered)->toBe(Delivered::No)
        ->and($pledge->fresh()->date_delivered)->toBeNull();
});

test('it only changes delivery fields and rejects invalid states', function () {
    $user = User::factory()->create();
    $pledge = Pledge::factory()->for($user)->create(['backing_tier' => 'Basic']);
    actingAs($user);

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Maybe'])->assertSessionHasErrors('delivered');
    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes', 'backing_tier' => 'Hacked']);

    expect($pledge->fresh()->backing_tier)->toBe('Basic');
});

test('it forbids changing another users delivery state', function () {
    $pledge = Pledge::factory()->create(['delivered' => Delivered::No]);
    actingAs(User::factory()->create());

    patch('/pledges/'.$pledge->id.'/delivery', ['delivered' => 'Yes'])->assertForbidden();

    expect($pledge->fresh()->delivered)->toBe(Delivered::No);
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `UpdatePledgeDeliveryRequest` (authorize `update` on `$this->route('pledge')`; rules `delivered` required `Rule::enum(Delivered::class)`, `date_delivered` nullable `date`). `UpdatePledgeDeliveryController`:

```php
public function __invoke(UpdatePledgeDeliveryRequest $request, Pledge $pledge): RedirectResponse
{
    $pledge->update($request->validated());

    return redirect('/my/projects')->with('status', 'Delivery updated.');
}
```
Route: `Route::patch('/pledges/{pledge}/delivery', UpdatePledgeDeliveryController::class)->name('pledges.delivery');`

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add quick pledge delivery updates`).

---

### Task 8: My pledges list (`/my/projects`)

Port of the old `dashboard/projects` list: the user's pledges ordered by campaign name, filterable to waiting or delivered, showing deadline and status.

**Files:**
- Create: `app/Http/Requests/ListPledgesRequest.php`, `app/Http/Controllers/ListPledgesController.php`, `resources/views/pledges/index.blade.php`, `tests/Feature/PledgeListTest.php`
- Modify: `routes/web.php`

- [ ] **Step 1: Failing test** `tests/Feature/PledgeListTest.php`

```php
<?php

use App\Enums\Delivered;
use App\Models\Campaign;
use App\Models\Pledge;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

test('it lists only the signed in users pledges ordered by campaign name', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Zebra Game']))->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Alpha Game']))->create();
    Pledge::factory()->for(Campaign::factory()->create(['name' => 'Someone Elses']))->create();
    actingAs($user);

    get('/my/projects')->assertOk()
        ->assertSeeInOrder(['Alpha Game', 'Zebra Game'])
        ->assertDontSee('Someone Elses');
});

test('it filters to waiting and delivered pledges', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Waiting Game']))->create(['delivered' => Delivered::No]);
    Pledge::factory()->for($user)->for(Campaign::factory()->create(['name' => 'Arrived Game']))->create(['delivered' => Delivered::Yes]);
    actingAs($user);

    get('/my/projects?status=waiting')->assertSee('Waiting Game')->assertDontSee('Arrived Game');
    get('/my/projects?status=delivered')->assertSee('Arrived Game')->assertDontSee('Waiting Game');
});

test('it rejects an unknown status filter', function () {
    actingAs(User::factory()->create());

    get('/my/projects?status=bogus')->assertSessionHasErrors('status');
});

test('it shows the status label and the active deadline mode', function () {
    $user = User::factory()->create();
    Pledge::factory()->for($user)->create(['delivered' => Delivered::No, 'date_promised' => '2000-01-01']);
    actingAs($user);

    get('/my/projects')->assertSee('In Progress, but Late')->assertSee('Original');
});

test('it needs a signed in verified user', function () {
    get('/my/projects')->assertRedirect('/login');
});
```

- [ ] **Step 2: Run, expect FAIL.**

- [ ] **Step 3: Implement.** `ListPledgesRequest`: `authorize()` true; `rules()`: `'status' => ['nullable', Rule::in(['waiting', 'delivered'])]`. `ListPledgesController`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListPledgesRequest;
use Illuminate\Contracts\View\View;

class ListPledgesController
{
    public function __invoke(ListPledgesRequest $request): View
    {
        $status = $request->validated('status');

        $pledges = $request->user()->pledges()
            ->with('campaign')
            ->when($status === 'waiting', fn ($query) => $query->waiting())
            ->when($status === 'delivered', fn ($query) => $query->delivered())
            ->get()
            ->sortBy(fn ($pledge) => $pledge->campaign->name, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('pledges.index', [
            'pledges' => $pledges,
            'status' => $status,
            'reasonable' => (bool) $request->session()->get('reasonable_mode', false),
        ]);
    }
}
```
Route: `Route::get('/my/projects', ListPledgesController::class)->name('pledges.index');`

`resources/views/pledges/index.blade.php`: title "My pledges"; filter links (`All`, `Waiting` `?status=waiting`, `Delivered` `?status=delivered`); an "Add a campaign" link; a table with columns Campaign (link to the campaign URL, `target="_blank" rel="noopener"`), Tier, Value (`{{ $pledge->campaign->currency }} {{ $pledge->value }}`), `Deadline ({{ $reasonable ? 'Reasonable' : 'Original' }})` showing `$pledge->deadline($reasonable)?->toDateString()`, Status (`$pledge->status($reasonable)->label()`), and per-row actions: an Edit link, and two small PATCH forms to `route('pledges.delivery', $pledge)` ("Mark delivered" with `delivered=Yes` and `date_delivered={{ now()->toDateString() }}`; "Mark failed" with `delivered=Failed`), plus "Reset" (`delivered=No`) when not already `No`. Empty state: "No pledges yet." with a link to add a campaign.

- [ ] **Step 4: Run, expect PASS**; full CI set. **Step 5: Commit** (`🎇 Add my pledges list`).

---

### Task 9: Docs, changelog, push

- [ ] **Step 1:** Create `.documentation/pledges.md` (per `.ai/guidelines/documentation.md`): routes table (`/campaigns/create`, `/pledges/create?campaign=`, `/pledges/{pledge}/edit`, `/pledges/{pledge}/delivery`, `/my/projects`), the ownership rule (`PledgePolicy`: 403 for other users), the reasonable-dates toggle (session, default Original), and the invariant "undelivered pledges have no delivery date".
- [ ] **Step 2:** Add an entry to `CHANGELOG.md` under Unreleased/Added: "Campaigns and pledges: add a campaign by hand, create/edit/delete pledges, delivery updates, `/my/projects` list with deadline and lateness status; importer converts legacy zero-dates to null."
- [ ] **Step 3: Full CI set** (`composer lint:check && composer stan && npx biome ci resources/ && composer test`; also `npm run build`, `composer audit`). Expected: all green.
- [ ] **Step 4: Commit** (`📖 Document campaigns and pledges`), then `git push origin laravel-rebuild` and check `gh pr checks 9` until the `test` job is green; report its result.
