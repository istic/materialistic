<?php

use App\Sources\CampaignData;
use App\Sources\CampaignSource;
use App\Sources\CampaignSourceRegistry;

test('it matches an exact host over https and http', function () {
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
            throw new LogicException('not used');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $registry = new CampaignSourceRegistry([$driver]);

    expect($registry->for('https://www.example-ks.test/p'))->toBe($driver);
    expect($registry->for('http://www.example-ks.test/p'))->toBe($driver);
    expect($registry->for('https://WWW.Example-KS.test/p'))->toBe($driver);
    expect($registry->for('HTTPS://www.example-ks.test/p?x=1#top'))->toBe($driver);
});

test('it rejects anything but an exact, plain http(s) host', function (string $url) {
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
            throw new LogicException('not used');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $registry = new CampaignSourceRegistry([$driver]);

    expect($registry->for($url))->toBeNull();
})->with([
    'suffix trick' => 'https://www.example-ks.test.evil.test/p',
    'host in path' => 'https://evil.test/www.example-ks.test',
    'subdomain' => 'https://sub.www.example-ks.test/p',
    'non-default port' => 'https://www.example-ks.test:8080/p',
    'explicit default port' => 'https://www.example-ks.test:443/p',
    'userinfo' => 'https://'.'someone'.':'.'secret'.'@www.example-ks.test/p', // pragma: allowlist secret
    'user only' => 'https://someone@www.example-ks.test/p',
    'userinfo trick host' => 'https://www.example-ks.test@evil.test/p',
    'trailing-dot fqdn' => 'https://www.example-ks.test./p',
    'ftp scheme' => 'ftp://www.example-ks.test/p',
    'metadata ip' => 'http://169.254.169.254/latest',
    'loopback ip' => 'http://127.0.0.1/',
    'javascript scheme' => 'javascript:alert(1)',
    'junk' => 'not a url',
    'empty' => '',
    'no scheme' => '//www.example-ks.test/p',
    'seriously malformed' => 'http:///www.example-ks.test',
]);

test('it returns null when no drivers are registered', function () {
    expect((new CampaignSourceRegistry([]))->for('https://www.example-ks.test/p'))->toBeNull();
});

test('it picks the driver that owns the host', function () {
    $first = new class implements CampaignSource
    {
        public function hosts(): array
        {
            return ['one.example.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return null;
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            throw new LogicException('not used');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $second = new class implements CampaignSource
    {
        public function hosts(): array
        {
            return ['two.example.test', 'www.two.example.test'];
        }

        public function canonicalUrl(string $url): ?string
        {
            return null;
        }

        public function fetch(string $canonicalUrl): CampaignData
        {
            throw new LogicException('not used');
        }

        public function rewards(string $canonicalUrl): array
        {
            return [];
        }
    };
    $registry = new CampaignSourceRegistry([$first, $second]);

    expect($registry->for('https://www.two.example.test/x'))->toBe($second);
    expect($registry->for('https://one.example.test/x'))->toBe($first);
});
