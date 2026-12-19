<?php

namespace App\Http\Requests;

use App\Enums\CampaignStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // auth + verified middleware guard the route; campaigns are shared
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency' => is_string($this->currency) ? strtoupper($this->currency) : $this->currency,
            'country' => is_string($this->country) ? strtoupper($this->country) : $this->country,
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:255'],
            'photo' => ['nullable', 'url:http,https', 'max:255'],
            'target' => ['required', 'integer', 'min:0'],
            'status' => ['required', Rule::enum(CampaignStatus::class)],
            'creator' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3'],
            'category' => ['required', 'string', 'max:63'],
            'country' => ['required', 'string', 'size:2'],
            'date_start' => ['nullable', 'date', 'before_or_equal:date_end'],
            'date_end' => ['required', 'date'],
        ];
    }
}
