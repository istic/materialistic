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
