<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListPledgesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            // "delivered" is the old name for "complete" and still works.
            'status' => ['nullable', Rule::in(['waiting', 'complete', 'failed', 'delivered'])],
        ];
    }
}
