<?php

namespace App\Enums;

enum PaymentStatusEnum: string
{
    case PENDING = 'pending';

    case CONFIRMED = 'confirmed';

    case FAILED = 'failed';

    case CANCELLED = 'cancelled';
}
