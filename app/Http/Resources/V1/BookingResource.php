<?php

namespace App\Http\Resources\V1;

use App\Http\Resources\V1\Admin\ClinicResource;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    /**
     * @return array<mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'date' => $this->date,
            'from' => $this->from,
            'to' => $this->to,
            'status' => $this->status,
            'notes' => $this->notes,
            'clinic' => new ClinicResource($this->whenLoaded('clinic')),
        ];
    }
}
