<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class ReportIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'incident_type' => ['required', 'string', 'max:48'],
            'severity' => ['required', 'string', 'in:low,medium,high,critical'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['required', 'string', 'max:160'],
            'occurred_at' => ['required', 'date'],
            'source_device_id' => ['nullable', 'integer'],
        ];
    }
}