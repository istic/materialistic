<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Arr;

class UpdateProfileAction
{
    /**
     * Save the profile details. A changed email is unverified until the new address is confirmed.
     *
     * @param  array<string, mixed>  $data  validated name, email, pronoun, home_currency
     * @return bool whether the email changed (and a verification link was sent)
     */
    public function execute(User $user, array $data): bool
    {
        $user->fill(Arr::only($data, ['name', 'email', 'pronoun', 'home_currency']));

        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return $emailChanged;
    }
}
