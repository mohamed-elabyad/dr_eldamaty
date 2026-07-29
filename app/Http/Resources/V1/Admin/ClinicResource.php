<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Clinic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Clinic */
class ClinicResource extends JsonResource
{
    /**
     * @return array<mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'waiting_time' => $this->waiting_time,
            'price' => $this->price,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'days' => $this->whenLoaded(
                'clinicBookingDays',
                fn () => $this->clinicBookingDays->map(fn ($day) => [
                    'day_of_weak' => $day->day_of_weak,
                    'from' => $day->from,
                    'to' => $day->to,
                ])
            ),
        ];
    }
}
