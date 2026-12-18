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
