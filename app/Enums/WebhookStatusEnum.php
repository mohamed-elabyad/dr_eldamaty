<?php

namespace App\Enums;

enum WebhookStatusEnum: string
{
    case PENDING = 'pending';

    case PROCESSED = 'processed';

    case FAILED = 'failed';
}
