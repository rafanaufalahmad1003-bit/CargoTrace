<?php

namespace App\Http\Requests;

use App\Support\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Domain::EXCEPTION_TYPES)],
            'severity' => ['required', Rule::in(Domain::SEVERITIES)],
            'detected_at' => ['nullable', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
