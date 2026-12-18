<?php

namespace App\Http\Requests;

use App\Enums\Delivered;
use App\Models\Pledge;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePledgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pledge::class) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'backing_tier' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1023'],
            'value' => ['nullable', 'numeric', 'min:0'],
            'delivered' => ['required', Rule::enum(Delivered::class)],
            'date_promised' => ['required', 'date'],
            'date_reasonable' => ['nullable', 'date'],
            'date_delivered' => ['nullable', 'date'],
        ];
    }
}
