<?php

use App\Actions\AnalyseCampaignUrlAction;

test('it analyses a kickstarter url and trims the sub page, query and fragment', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://www.kickstarter.com/projects/some-creator/cool-game-2/description?ref=x#top');

    expect($result)->toBe([
        'url' => 'https://www.kickstarter.com/projects/some-creator/cool-game-2',
        'site' => 'kickstarter',
        'name' => 'Cool Game 2',
    ]);
});

test('it analyses an indiegogo url', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://www.indiegogo.com/projects/space_dice/');

    expect($result)->toBe([
        'url' => 'https://www.indiegogo.com/projects/space_dice',
        'site' => 'indiegogo',
        'name' => 'Space Dice',
    ]);
});

test('it analyses a backerkit url', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://backerkit.com/projects/tiny-dungeons/posts');

    expect($result)->toBe([
        'url' => 'https://backerkit.com/projects/tiny-dungeons',
        'site' => 'backerkit',
        'name' => 'Tiny Dungeons',
    ]);
});

test('it analyses a fig url', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://fig.co/old-quest');

    expect($result)->toBe([
        'url' => 'https://fig.co/old-quest',
        'site' => 'fig',
        'name' => 'Old Quest',
    ]);
});

test('it lowercases the host and scheme and treats www and apex alike', function () {
    $upper = (new AnalyseCampaignUrlAction)->execute('HTTPS://WWW.KICKSTARTER.COM/projects/a/b-c');
    $apex = (new AnalyseCampaignUrlAction)->execute('http://kickstarter.com/projects/a/b-c');

    expect($upper)->toBe(['url' => 'https://www.kickstarter.com/projects/a/b-c', 'site' => 'kickstarter', 'name' => 'B C'])
        ->and($apex)->toBe(['url' => 'http://kickstarter.com/projects/a/b-c', 'site' => 'kickstarter', 'name' => 'B C']);
});

test('it removes a trailing slash from an unknown host and uses the last segment as the name', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://Example.test/games/cool-game/#top');

    expect($result)->toBe([
        'url' => 'https://example.test/games/cool-game',
        'site' => 'manual',
        'name' => 'Cool Game',
    ]);
});

test('it keeps the query string on an unknown host, where it may identify the campaign', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://Example.test/campaign.php?id=2&x=1#top');

    expect($result['url'])->toBe('https://example.test/campaign.php?id=2&x=1');
});

test('it still drops tracking parameters on a known site', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://www.kickstarter.com/projects/a/b-c?ref=x');

    expect($result['url'])->toBe('https://www.kickstarter.com/projects/a/b-c');
});

test('it gives an empty name when there is no path', function () {
    $result = (new AnalyseCampaignUrlAction)->execute('https://example.test');

    expect($result)->toBe(['url' => 'https://example.test', 'site' => 'manual', 'name' => '']);
});

test('it does not treat look-alike hosts as known sites', function () {
    $suffix = (new AnalyseCampaignUrlAction)->execute('https://kickstarter.com.evil.test/projects/a/b');
    $prefix = (new AnalyseCampaignUrlAction)->execute('https://notkickstarter.com/projects/a/b');

    expect($suffix['site'])->toBe('manual')
        ->and($prefix['site'])->toBe('manual');
});

test('it rejects urls that are not safe web urls', function () {
    $action = new AnalyseCampaignUrlAction;
    $withUserinfo = 'https://'.'someone'.':'.'secret'.'@example.test/a'; // pragma: allowlist secret

    expect($action->execute('javascript:alert(1)'))->toBeNull()
        ->and($action->execute('ftp://x.test/a'))->toBeNull()
        ->and($action->execute('not a url'))->toBeNull()
        ->and($action->execute(''))->toBeNull()
        ->and($action->execute($withUserinfo))->toBeNull()
        ->and($action->execute('https://'.str_repeat('a', 3000).'.test/'))->toBeNull();
});
