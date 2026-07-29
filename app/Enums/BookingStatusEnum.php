<?php

namespace App\Enums;

enum BookingStatusEnum: string
{
    case PENDING = 'pending';

    case CONFIRMED = 'confirmed';

    case IN_PROGRESS = 'in_progress';

    case COMPLETED = 'completed';

    case CANCELLED = 'cancelled';
}
