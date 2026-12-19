<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RevokeAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin.access') === true;
    }

    /** @return array<string, never> */
    public function rules(): array
    {
        return [];
    }
}
