<?php

namespace App\Http\Requests\Hotel\Security;

use App\Models\HotelSecurityIncident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::in([
                HotelSecurityIncident::STATUS_INVESTIGATING,
                HotelSecurityIncident::STATUS_RESOLVED,
                HotelSecurityIncident::STATUS_CLOSED,
            ])],
            'assigned_personnel_id' => ['nullable', 'integer'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}