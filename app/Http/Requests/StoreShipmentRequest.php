<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:40', Rule::unique('shipments', 'reference_number')->whereNull('deleted_at')],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'lane_id' => ['required', 'exists:lanes,id'],
            'origin_location_id' => ['required', 'exists:locations,id', 'different:destination_location_id'],
            'destination_location_id' => ['required', 'exists:locations,id'],
            'cargo_type' => ['required', 'string', 'max:60'],
            'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:99999999'],
            'volume_m3' => ['required', 'numeric', 'min:0', 'max:999999'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date', 'after:expected_departure'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.description' => ['required_with:items', 'string', 'max:160'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1', 'max:100000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume_m3' => ['nullable', 'numeric', 'min:0'],
            'items.*.hs_code' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.exists' => 'Select a registered customer account.',
            'origin_location_id.different' => 'Origin and destination must be different locations.',
            'expected_arrival.after' => 'Expected arrival must be after the expected departure.',
        ];
    }
}
