<?php

use App\Support\BookmarkletScript;

test('it builds a javascript url that reads metadata and opens the create page', function () {
    $script = BookmarkletScript::for('https://app.test/campaigns/create');

    expect($script)->toStartWith('javascript:(function(){')
        ->and($script)->toEndWith('})();')
        ->and(substr_count($script, '"https://app.test/campaigns/create"'))->toBe(1)
        ->and($script)->toContain('og:title')
        ->and($script)->toContain('og:image')
        ->and($script)->toContain('canonical')
        ->and($script)->toContain('||d.title;')
        ->and($script)->toContain('location.href=');
});

test('it contains no external requests, eval or script tags', function () {
    $script = BookmarkletScript::for('https://app.test/campaigns/create');

    expect($script)->not->toContain('eval(')
        ->and($script)->not->toContain('fetch(')
        ->and($script)->not->toContain('XMLHttpRequest')
        ->and($script)->not->toContain('<script')
        ->and($script)->not->toContain('document.write')
        ->and($script)->not->toContain('innerHTML')
        ->and($script)->not->toContain('import(')
        ->and($script)->not->toContain('document.cookie');
});

test('it is a single line with no percent signs the browser would decode', function () {
    $script = BookmarkletScript::for("https://app.test/a%22;alert(1);//\n\r\u{2028}");

    expect($script)->not->toContain("\n")
        ->and($script)->not->toContain("\r")
        ->and($script)->not->toContain("\u{2028}")
        ->and($script)->not->toContain('%');
});

test('it keeps a hostile create url inside its string literal', function () {
    $script = BookmarkletScript::for('https://x.test/\'";alert(1);//');

    // The quote characters of the input are escaped, so the literal stays closed.
    expect($script)->toContain('"https://x.test/'.'\\'.'u0027'.'\\'.'u0022;alert(1);//"')
        ->and(substr_count($script, 'alert(1)'))->toBe(1)
        ->and($script)->not->toContain('\'";')
        ->and($script)->not->toContain('"";');
});

test('it escapes a percent encoded quote that the browser would decode', function () {
    $script = BookmarkletScript::for('https://x.test/%22;alert(1);//');

    // "%" is written as a unicode escape, so the browser's percent-decoding of javascript: urls has nothing to decode.
    expect($script)->toContain('"https://x.test/'.'\\'.'u002522;alert(1);//"')
        ->and($script)->not->toContain('%');
});
