<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class ScanCheckpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checkpoint_public_id' => ['required', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}