<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UpdatePasswordAction
{
    /** Passkeys and the current session are deliberately left alone. */
    public function execute(User $user, string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            // A chosen password must never be overridable by the old CodeIgniter hash.
            'legacy_password' => null,
            'remember_token' => Str::random(60),
        ])->save();
    }
}
