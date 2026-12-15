<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class CheckInVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:64'],
            'email' => ['nullable', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:120'],
            'host_name' => ['required', 'string', 'max:160'],
            'host_user_id' => ['nullable', 'integer'],
            'purpose' => ['required', 'string', 'max:255'],
            'identity_type' => ['nullable', 'string', 'max:32'],
            'identity_reference' => ['nullable', 'string', 'max:120'],
            'badge_number' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}