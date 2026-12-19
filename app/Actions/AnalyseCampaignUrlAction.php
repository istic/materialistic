<?php

namespace App\Actions;

use Illuminate\Support\Str;

/**
 * Pure URL analysis: no HTTP request is ever made. See .documentation/adding-campaigns.md.
 */
class AnalyseCampaignUrlAction
{
    private const MAX_LENGTH = 2048;

    /** Known host => site name, required first path segment (if any), and how many leading segments form the project URL (the last is the slug). */
    private const SITES = [
        'kickstarter.com' => ['site' => 'kickstarter', 'prefix' => 'projects', 'segments' => 3],
        'indiegogo.com' => ['site' => 'indiegogo', 'prefix' => 'projects', 'segments' => 2],
        'backerkit.com' => ['site' => 'backerkit', 'prefix' => 'projects', 'segments' => 2],
        'fig.co' => ['site' => 'fig', 'prefix' => null, 'segments' => 1],
    ];

    /** @return array{url: string, site: string, name: string}|null */
    public function execute(string $url): ?array
    {
        $url = trim($url);

        if ($url === '' || strlen($url) > self::MAX_LENGTH) {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $segments = array_values(array_filter(explode('/', $parts['path'] ?? ''), fn (string $segment): bool => $segment !== ''));

        $known = self::SITES[str_starts_with($host, 'www.') ? substr($host, 4) : $host] ?? null;

        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        if ($known !== null && ($known['prefix'] === null || ($segments[0] ?? null) === $known['prefix'])) {
            $segments = array_slice($segments, 0, $known['segments']);
            // Known sites identify a campaign by path alone; tracking parameters are noise.
            // Anywhere else the query may be the identity (campaign.php?id=1), so it stays.
            $query = '';
        }

        $slug = end($segments) ?: '';

        return [
            'url' => $scheme.'://'.$host.$port.($segments === [] ? '' : '/'.implode('/', $segments)).$query,
            'site' => $known['site'] ?? 'manual',
            'name' => Str::of($slug)->replace(['-', '_'], ' ')->title()->toString(),
        ];
    }
}
