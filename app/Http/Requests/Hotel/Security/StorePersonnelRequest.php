<?php

namespace App\Http\Requests\Hotel\Security;

use App\Models\HotelSecurityPersonnel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePersonnelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer'],
            'security_role' => ['required', Rule::in(array_keys(HotelSecurityPersonnel::roles()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}