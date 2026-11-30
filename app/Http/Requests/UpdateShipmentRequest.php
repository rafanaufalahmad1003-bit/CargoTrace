<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        $shipment = $this->route('shipment');

        return [
            'reference_number' => [
                'nullable', 'string', 'max:40',
                Rule::unique('shipments', 'reference_number')->ignore($shipment?->id)->whereNull('deleted_at'),
            ],
            'customer_id' => ['required', Rule::exists('users', 'id')->where('role', 'customer')],
            'carrier_id' => ['required', 'exists:carriers,id'],
            'lane_id' => ['required', 'exists:lanes,id'],
            'origin_location_id' => ['required', 'exists:locations,id', 'different:destination_location_id'],
            'destination_location_id' => ['required', 'exists:locations,id'],
            'cargo_type' => ['required', 'string', 'max:60'],
            'weight_kg' => ['required', 'numeric', 'min:0.1'],
            'volume_m3' => ['required', 'numeric', 'min:0'],
            'expected_departure' => ['required', 'date'],
            'expected_arrival' => ['required', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date', 'after:expected_departure'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
