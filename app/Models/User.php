<?php

namespace App\Models;

use App\Http\Resources\V1\UserResource;
use App\Traits\HasFcmTokens;
use App\Traits\HasTokenLocale;
use App\Traits\InteractsWithOtp;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable(['name', 'email', 'password', 'phone', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
#[UseResource(UserResource::class)]
class User extends Authenticatable implements HasLocalePreference, HasMedia, MustVerifyEmail
{
    use HasApiTokens;
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasFcmTokens;

    use HasTokenLocale;
    use InteractsWithMedia;
    use InteractsWithOtp;
    use Notifiable;

    public static function morphAlias(): string
    {
        return 'user';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('user_profile')
            ->singleFile();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['name'] ?? null, fn (Builder $query, $name) => $query->where('name', 'like', "%{$name}%"))
            ->when($filters['email'] ?? null, fn (Builder $query, $email) => $query->where('email', 'like', "%{$email}%"))
            ->when($filters['phone'] ?? null, fn (Builder $query, $phone) => $query->where('phone', 'like', "%{$phone}%"))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null, fn (Builder $query) => $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
