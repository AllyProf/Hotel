<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class LogManualAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'access_point' => ['required', 'string', 'max:120'],
            'event_type' => ['required', 'string', 'in:entry,exit,unknown'],
            'decision' => ['required', 'string', 'in:granted,denied'],
            'detail' => ['nullable', 'string', 'max:255'],
            'device_id' => ['nullable', 'integer'],
            'personnel_id' => ['nullable', 'integer'],
            'visitor_id' => ['nullable', 'integer'],
            'credential_last4' => ['nullable', 'string', 'max:8'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}