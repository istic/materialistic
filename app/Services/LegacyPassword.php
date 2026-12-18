<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class LegacyPassword
{
    public const PREFIX = 'hash:sha1:';

    /** Verify a legacy hash and, on success, replace it with a modern one. */
    public function upgrade(string $email, string $password): void
    {
        $key = config('services.legacy.encryption_key');
        $user = User::where('email', $email)->whereNotNull('legacy_password')->first();

        if ($user === null || $key === null || $key === '') {
            return;
        }

        $expected = self::PREFIX.sha1($key.$password);

        if (hash_equals($user->legacy_password, $expected)) {
            $user->forceFill(['password' => Hash::make($password), 'legacy_password' => null])->save();
        }
    }
}
