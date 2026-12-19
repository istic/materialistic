<?php

use App\Actions\ResolveCampaignAction;
use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Sources\CampaignData;
use App\Sources\CampaignSource;
use App\Sources\CampaignSourceException;
use App\Sources\CampaignSourceRegistry;
use App\Sources\UnsupportedCampaignUrlException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

test('it refuses an unsupported host without any network call', function () {
    Http::preventStrayRequests();
    Http::fake();

    $driver = new class implements CampaignSource
    {
        public int $fetches = 0;

        public function hosts(): array
        {
            return ['www.example-ks.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return 'https://www.example-ks.test/projects/x';
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            $this->fetches++;
            throw new LogicException('must not be called');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $action = new ResolveCampaignAction(new CampaignSourceRegistry([$driver]));

    expect(fn () => $action->execute('http://127.0.0.1/admin'))
        ->toThrow(UnsupportedCampaignUrlException::class, "Sorry, I can't grab data from that address automatically (supported: Kickstarter, Indiegogo, Fig). Add it by hand.");

    expect($driver->fetches)->toBe(0);
    Http::assertNothingSent();
    expect(Campaign::count())->toBe(0);
});

test('it refuses a non-project url on a supported host', function () {
    Http::preventStrayRequests();
    Http::fake();

    $driver = new class implements CampaignSource
    {
        public function hosts(): array
        {
            return ['www.example-ks.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return null;
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            throw new LogicException('must not be called');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $action = new ResolveCampaignAction(new CampaignSourceRegistry([$driver]));

    expect(fn () => $action->execute('https://www.example-ks.test/about'))
        ->toThrow(UnsupportedCampaignUrlException::class, "That doesn't look like a project page.");

    Http::assertNothingSent();
});

test('it returns an existing campaign without fetching', function () {
    Http::preventStrayRequests();
    Http::fake();

    $existing = Campaign::factory()->create(['url' => 'https://www.example-ks.test/projects/known']);
    $driver = new class implements CampaignSource
    {
        public int $fetches = 0;

        public function hosts(): array
        {
            return ['www.example-ks.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return 'https://www.example-ks.test/projects/known';
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            $this->fetches++;
            throw new LogicException('must not be called');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $action = new ResolveCampaignAction(new CampaignSourceRegistry([$driver]));

    $campaign = $action->execute('https://www.example-ks.test/projects/known?ref=abc');

    expect($campaign->is($existing))->toBeTrue();
    expect($driver->fetches)->toBe(0);
    expect(Campaign::count())->toBe(1);
    Http::assertNothingSent();
});

test('it fetches once and creates a campaign for a new url', function () {
    Carbon::setTestNow('2026-03-01 12:00:00');

    $driver = new class implements CampaignSource
    {
        public int $fetches = 0;

        public function hosts(): array
        {
            return ['www.example-ks.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return 'https://www.example-ks.test/projects/new';
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            $this->fetches++;

            return new CampaignData(
                site: 'example',
                name: 'Brand New Thing',
                url: $canonicalUrl,
                target: 5000.0,
                pledged: 7500.5,
                currency: 'EUR',
                status: CampaignStatus::Successful,
                creator: 'Some Studio',
                category: 'Games',
                photo: 'https://img.example-ks.test/a.jpg',
                country: 'DE',
                backerCount: 321,
                dateStart: Carbon::parse('2026-01-01 00:00:00'),
                dateEnd: Carbon::parse('2026-02-01 00:00:00'),
            );
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $action = new ResolveCampaignAction(new CampaignSourceRegistry([$driver]));

    $campaign = $action->execute('https://www.example-ks.test/projects/new?utm=1');

    expect($driver->fetches)->toBe(1);
    expect(Campaign::count())->toBe(1);

    $campaign = $campaign->fresh();
    expect($campaign->url)->toBe('https://www.example-ks.test/projects/new');
    expect($campaign->site)->toBe('example');
    expect($campaign->name)->toBe('Brand New Thing');
    expect((float) $campaign->target)->toBe(5000.0);
    expect((float) $campaign->pledged)->toBe(7500.5);
    expect($campaign->currency)->toBe('EUR');
    expect($campaign->status)->toBe(CampaignStatus::Successful);
    expect($campaign->creator)->toBe('Some Studio');
    expect($campaign->category)->toBe('Games');
    expect($campaign->photo)->toBe('https://img.example-ks.test/a.jpg');
    expect($campaign->country)->toBe('DE');
    expect($campaign->backer_count)->toBe(321);
    expect($campaign->date_start->toDateString())->toBe('2026-01-01');
    expect($campaign->date_end->toDateString())->toBe('2026-02-01');
    expect($campaign->date_checked->toDateTimeString())->toBe('2026-03-01 12:00:00');

    Carbon::setTestNow();
});

test('it lets a source failure propagate and creates nothing', function () {
    $driver = new class implements CampaignSource
    {
        public function hosts(): array
        {
            return ['www.example-ks.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return 'https://www.example-ks.test/projects/broken';
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            throw new CampaignSourceException('upstream exploded');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $action = new ResolveCampaignAction(new CampaignSourceRegistry([$driver]));

    expect(fn () => $action->execute('https://www.example-ks.test/projects/broken'))
        ->toThrow(CampaignSourceException::class, 'upstream exploded');

    expect(Campaign::count())->toBe(0);
});
