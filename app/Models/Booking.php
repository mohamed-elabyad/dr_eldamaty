<?php

namespace App\Models;

use App\Enums\BookingStatusEnum;
use App\Http\Resources\V1\BookingResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[UseResource(BookingResource::class)]
class Booking extends Model
{
    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @param array{clinic_id?: int|null, status?: BookingStatusEnum|string|null, date?: string|null} $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['clinic_id'] ?? null, fn (Builder $query, $clinicId) => $query->where('clinic_id', $clinicId))
            ->when($filters['status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn (Builder $query, $date) => $query->whereDate('date', $date));
    }

    protected function casts(): array
    {
        return [
            'status' => BookingStatusEnum::class,
            'reminded_at' => 'datetime',
        ];
    }
}
