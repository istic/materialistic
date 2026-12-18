<?php

use App\Enums\Pronoun;

test('it returns grammatical forms', function () {
    expect(Pronoun::Spivak->nominative())->toBe('ey')
        ->and(Pronoun::Female->objective())->toBe('her')
        ->and(Pronoun::None->label())->toBe('They')
        ->and(Pronoun::from('MALE'))->toBe(Pronoun::Male);
});
