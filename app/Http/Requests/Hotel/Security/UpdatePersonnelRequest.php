<?php

namespace App\Http\Requests\Hotel\Security;

use App\Models\HotelSecurityPersonnel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePersonnelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'security_role' => ['required', Rule::in(array_keys(HotelSecurityPersonnel::roles()))],
            'status' => ['required', Rule::in([HotelSecurityPersonnel::STATUS_ACTIVE, HotelSecurityPersonnel::STATUS_SUSPENDED])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}