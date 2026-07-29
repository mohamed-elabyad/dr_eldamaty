<?php

namespace App\Policies;

use App\Models\Admin;
use App\Models\Notification;
use Illuminate\Foundation\Auth\User as Authenticatable;

class NotificationPolicy
{
    public function view(Authenticatable $user, Notification $notification): bool
    {
        return $user->is($notification->notifiable);
    }

    public function update(Authenticatable $user, Notification $notification): bool
    {
        if (! $user->is($notification->notifiable)) {
            return false;
        }

        return $user instanceof Admin ? $user->can('show notification') : true;
    }
}
