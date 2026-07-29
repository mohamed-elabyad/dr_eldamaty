<?php

namespace App\Models;

use App\Http\Resources\V1\Admin\ClinicResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

#[UseResource(ClinicResource::class)]
class Clinic extends Model
{
    use HasTranslations;
    use SoftDeletes;

    public array $translatable = ['name', 'address'];

    protected $guarded = ['id'];

    public function clinicBookingDays(): HasMany
    {
        return $this->hasMany(ClinicBookingDay::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
