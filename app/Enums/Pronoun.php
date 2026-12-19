<?php

namespace App\Enums;

enum Pronoun: string
{
    case Male = 'MALE';
    case Female = 'FEMALE';
    case Spivak = 'SPIVAK';
    case None = 'NONE';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'He',
            self::Female => 'She',
            self::Spivak => 'Ey (Spivak)',
            self::None => 'They',
        };
    }

    public function nominative(): string
    {
        return match ($this) {
            self::Male => 'he', self::Female => 'she', self::Spivak => 'ey', self::None => 'they',
        };
    }

    public function objective(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'her', self::Spivak => 'em', self::None => 'them',
        };
    }

    public function possessiveDeterminer(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'her', self::Spivak => 'eir', self::None => 'their',
        };
    }

    public function possessivePronoun(): string
    {
        return match ($this) {
            self::Male => 'his', self::Female => 'hers', self::Spivak => 'eirs', self::None => 'theirs',
        };
    }

    public function reflexive(): string
    {
        return match ($this) {
            self::Male => 'himself', self::Female => 'herself', self::Spivak => 'emself', self::None => 'themself',
        };
    }
}
