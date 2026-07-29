<?php

namespace App\Enums;

enum GroupedNotificationTargetEnum: string
{
    case ALL = 'all';

    case ADMINS = 'admins';

    case USERS = 'users';
}
