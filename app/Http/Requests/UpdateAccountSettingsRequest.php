<?php

namespace App\Http\Requests;

use App\Enums\Pronoun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountSettingsRequest extends FormRequest
{
    /** The route edits the signed-in user's own settings and is guarded by auth middleware. */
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
        return [
            'name' => ['required', 'string', 'max:255'],
            'pronoun' => ['nullable', Rule::enum(Pronoun::class)],
            'home_currency' => ['nullable', 'string', 'size:3', 'alpha'],
        ];
    }
}
