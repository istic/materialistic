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
            'date_delivered' => ['required_if:delivered,Yes,Partially', 'nullable', 'date', 'before_or_equal:today'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_delivered.required_if' => 'Say when it arrived.',
        ];
    }
}
