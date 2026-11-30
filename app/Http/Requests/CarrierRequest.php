<?php

namespace App\Http\Requests;

use App\Support\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $carrier = $this->route('carrier');

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:20', Rule::unique('carriers', 'code')->ignore($carrier?->id)],
            'mode' => ['required', Rule::in(Domain::CARRIER_MODES)],
            'contact_email' => ['nullable', 'email', 'max:160'],
            'tracking_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
