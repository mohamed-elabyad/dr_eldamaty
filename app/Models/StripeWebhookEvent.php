<?php

namespace App\Models;

use App\Enums\WebhookStatusEnum;
use Illuminate\Database\Eloquent\Model;

class StripeWebhookEvent extends Model
{
    protected $fillable = [
        'event_id',
        'type',
        'api_version',
        'livemode',
        'payload',
        'status',
        'error',
        'processed_at',
    ];

    protected $casts = [
        'livemode' => 'boolean',
        'payload' => 'array',
        'status' => WebhookStatusEnum::class,
        'processed_at' => 'datetime',
    ];
}
