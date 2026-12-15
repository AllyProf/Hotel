<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class SimulateDeviceEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_type' => ['required', 'string', 'max:48'],
            'message' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}