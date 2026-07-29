<?php

namespace App\Models;

use App\Http\Resources\V1\NotificationResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[UseResource(NotificationResource::class)]
class Notification extends Model
{
    public $incrementing = false;

    protected $guarded = ['id'];

    protected $keyType = 'string';

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
    ];

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function markAsRead(): void
    {
        if (is_null($this->read_at)) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }

    /**
     * Resolves to the current locale for notifications stored as a translated
     * {locale => text} map, or to the raw value for single-language notifications.
     */
    protected function title(): Attribute
    {
        return Attribute::get(fn () => $this->resolveLocalizedData('title'));
    }

    protected function body(): Attribute
    {
        return Attribute::get(fn () => $this->resolveLocalizedData('body'));
    }

    private function resolveLocalizedData(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) ? ($value[app()->getLocale()] ?? null) : $value;
    }
}
