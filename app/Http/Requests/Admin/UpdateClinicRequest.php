<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicRequest extends FormRequest
{
    /**
     * Permission is checked by ClinicPolicy::update in the controller,
     * once the clinic has been found.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'                        => ['sometimes', 'required', 'string', 'max:100'],
            'city'                        => ['sometimes', 'required', 'string', 'max:100'],
            'address'                     => ['sometimes', 'required', 'string', 'max:500'],
            'phone_number'                => ['sometimes', 'required', 'string', 'max:20'],
            'email'                       => ['sometimes', 'required', 'email', 'max:255'],
            'operating_hours_start'       => ['required_with:operating_hours_end', 'date_format:H:i,H:i:s'],
            'operating_hours_end'         => ['required_with:operating_hours_start', 'date_format:H:i,H:i:s', 'after:operating_hours_start'],
            'min_receptionists_per_shift' => ['sometimes', 'required', 'integer', 'min:1'],
            'min_nurses_per_shift'        => ['sometimes', 'required', 'integer', 'min:1'],
            'min_doctors_per_shift'       => ['sometimes', 'required', 'integer', 'min:1'],
            'status'                      => ['sometimes', 'required', 'in:active,inactive'],
            'tenant_id'                   => ['prohibited'],
        ];
    }
}
