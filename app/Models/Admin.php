<?php

namespace App\Models;

use App\Http\Resources\V1\Admin\AdminResource;
use App\Traits\HasFcmTokens;
use App\Traits\HasTokenLocale;
use Database\Factories\AdminFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

#[UseResource(AdminResource::class)]
class Admin extends Authenticatable implements HasLocalePreference, HasMedia
{
    use HasApiTokens;
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    use HasFcmTokens;

    use HasRoles;
    use HasTokenLocale;
    use InteractsWithMedia;
    use Notifiable;

    protected $guarded = ['id'];

    public static function morphAlias(): string
    {
        return 'admin';
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('user_profile')
            ->singleFile();
    }

    /**
     * @param array{name?: string|null, email?: string|null, phone?: string|null, role?: string|null, status?: bool|string|null} $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['name'] ?? null, fn (Builder $query, $name) => $query->where('name', 'like', "%{$name}%"))
            ->when($filters['email'] ?? null, fn (Builder $query, $email) => $query->where('email', 'like', "%{$email}%"))
            ->when($filters['phone'] ?? null, fn (Builder $query, $phone) => $query->where('phone', 'like', "%{$phone}%"))
            ->when($filters['role'] ?? null, fn (Builder $query, $role) => $query->whereHas('roles', fn (Builder $query) => $query->where('name', $role)))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null, fn (Builder $query) => $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN)));
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
