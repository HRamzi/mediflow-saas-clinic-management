<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON shape of a clinic in API responses.
 */
class ClinicResource extends JsonResource
{
    /**
     * Transform the Clinic model into an API response array.
     *
     * tenant_id and the timestamps are left out: the app never needs them.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                          => $this->id,
            'name'                        => $this->name,
            'city'                        => $this->city,
            'address'                     => $this->address,
            'phone_number'                => $this->phone_number,
            'email'                       => $this->email,
            'operating_hours_start'       => $this->operating_hours_start,
            'operating_hours_end'         => $this->operating_hours_end,
            'min_receptionists_per_shift' => $this->min_receptionists_per_shift,
            'min_nurses_per_shift'        => $this->min_nurses_per_shift,
            'min_doctors_per_shift'       => $this->min_doctors_per_shift,
            'status'                      => $this->status,
        ];
    }
}