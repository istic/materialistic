<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('campaign'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'date_start' => ['nullable', 'date', 'before_or_equal:date_end'],
            'date_end' => ['required', 'date'],
        ];
    }
}
