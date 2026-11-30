<?php

namespace App\Http\Requests;

use App\Support\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'delay_threshold_hours' => ['required', 'integer', 'min:1', 'max:168'],
            'kpi' => ['required', Rule::in(array_keys(Domain::KPI_LABELS))],
            'focus_exception' => ['nullable', Rule::in(Domain::EXCEPTION_TYPES)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
