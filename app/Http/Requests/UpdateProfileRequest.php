<?php

namespace App\Http\Requests;

use App\Enums\Pronoun;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /** The route edits the signed-in user's own profile and is guarded by auth middleware. */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('home_currency'))) {
            $this->merge(['home_currency' => strtoupper($this->input('home_currency'))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                // Compared case-insensitively whatever the database collation.
                fn (string $attribute, mixed $value, \Closure $fail) => User::query()
                    ->whereRaw('lower(email) = ?', [strtolower((string) $value)])
                    ->whereKeyNot($user->getKey())
                    ->exists() ? $fail('That email address is already in use.') : null,
            ],
            'pronoun' => ['nullable', Rule::enum(Pronoun::class)],
            'home_currency' => ['nullable', 'string', 'size:3', 'alpha'],
            // Only a changed email needs the password; the field is never saved.
            'current_password' => $this->input('email') !== $user->email ? ['required', 'current_password'] : ['nullable'],
        ];
    }
}
