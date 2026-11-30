<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('locations', 'code')->ignore($location?->id)],
            'name' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:80'],
            'region' => ['required', 'string', 'max:40'],
            'type' => ['required', Rule::in(['PORT', 'AIRPORT', 'CITY', 'WAREHOUSE'])],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'string', 'max:60'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
