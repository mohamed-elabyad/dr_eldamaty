<?php

namespace App\Models;

use App\Enums\WeekDaysEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicBookingDay extends Model
{
    protected $guarded = ['id'];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_weak' => WeekDaysEnum::class,
        ];
    }
}
