<?php

namespace App\Http\Requests\Hotel\Security;

use App\Models\HotelSecurityDevice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'device_type' => ['required', Rule::in(['camera', 'nvr_vms', 'access_control', 'rfid_reader', 'alarm', 'iot_sensor'])],
            'provider' => ['nullable', 'string', 'max:48'],
            'integration_mode' => ['required', Rule::in([HotelSecurityDevice::MODE_SIMULATED, HotelSecurityDevice::MODE_WEBHOOK])],
            'location' => ['nullable', 'string', 'max:160'],
            'serial_number' => ['nullable', 'string', 'max:120'],
        ];
    }
}