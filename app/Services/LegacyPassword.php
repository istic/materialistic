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

        // null = not configured: check nothing. The old app salted with encryption_key, but hashes
        // made while it was empty are plain sha1(password), so try the key first, then no salt.
        if ($user === null || $key === null) {
            return;
        }

        foreach (array_unique([$key, '']) as $salt) {
            if (hash_equals($user->legacy_password, self::PREFIX.sha1($salt.$password))) {
                $user->forceFill(['password' => Hash::make($password), 'legacy_password' => null])->save();

                return;
            }
        }
    }
}
