<?php

namespace App\Http\Requests;

use App\Support\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Domain::EXCEPTION_STATUSES)],
            'severity' => ['nullable', Rule::in(Domain::SEVERITIES)],
            'resolution_notes' => ['nullable', 'string', 'max:2000', 'required_if:status,RESOLVED'],
        ];
    }

    public function messages(): array
    {
        return [
            'resolution_notes.required_if' => 'Describe how the exception was resolved.',
        ];
    }
}
