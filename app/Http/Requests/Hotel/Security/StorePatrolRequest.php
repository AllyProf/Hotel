<?php

namespace App\Http\Requests\Hotel\Security;

use Illuminate\Foundation\Http\FormRequest;

class StorePatrolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'assigned_personnel_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'checkpoint_ids' => ['required', 'array', 'min:1'],
            'checkpoint_ids.*' => ['integer'],
            'offset_minutes' => ['nullable', 'array'],
            'offset_minutes.*' => ['integer', 'min:0'],
            'grace_minutes' => ['nullable', 'array'],
            'grace_minutes.*' => ['integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}