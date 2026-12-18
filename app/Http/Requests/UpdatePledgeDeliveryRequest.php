<?php

namespace App\Http\Requests;

use App\Enums\Delivered;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePledgeDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('pledge')) ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'delivered' => ['required', Rule::enum(Delivered::class)],
            'date_delivered' => ['nullable', 'date'],
        ];
    }
}
