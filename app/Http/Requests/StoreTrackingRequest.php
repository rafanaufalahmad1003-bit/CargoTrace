<?php

namespace App\Http\Requests;

use App\Support\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', Rule::in(Domain::EVENT_TYPES)],
            'status' => ['nullable', Rule::in(Domain::STATUSES)],
            'occurred_at' => ['nullable', 'date'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'description' => ['required', 'string', 'min:3', 'max:1000'],
            'is_exception' => ['nullable', 'boolean'],
        ];
    }
}
