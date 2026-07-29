<?php

namespace App\Models;

use App\Enums\GroupedNotificationTargetEnum;
use App\Http\Resources\V1\Admin\GroupedNotificationResource;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseResource(GroupedNotificationResource::class)]
class GroupedNotification extends Model
{
    protected $guarded = ['id'];

    public function sentByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'sent_by_admin_id');
    }

    protected function casts(): array
    {
        return [
            'target' => GroupedNotificationTargetEnum::class,
        ];
    }
}
