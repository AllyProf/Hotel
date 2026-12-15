<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class StoreAccessCredentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'credential_code' => ['required', 'string', 'min:4', 'max:120'],
            'personnel_id' => ['nullable', 'integer'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after:valid_from'],
        ];
    }
}