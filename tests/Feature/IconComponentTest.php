<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

test('it renders a decorative glyphicon span for a known icon', function () {
    $html = Blade::render('<x-icon name="stats" />');

    expect($html)
        ->toContain('<span class="glyphicon glyphicon-stats" aria-hidden="true"></span>');
});

test('it renders every icon name used by the layout and pages', function () {
    foreach (['stats', 'list', 'book', 'calendar', 'time', 'user', 'log-out', 'ok', 'remove', 'gift', 'edit'] as $name) {
        expect(Blade::render('<x-icon name="'.$name.'" />'))
            ->toContain('glyphicon glyphicon-'.$name.'"')
            ->toContain('aria-hidden="true"');
    }
});

test('it throws for an icon name that is not known', function () {
    Blade::render('<x-icon name="statz" />');
})->throws(ViewException::class, 'Unknown icon [statz]');
