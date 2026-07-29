<?php

namespace App\Jobs;

use App\Enums\GroupedNotificationTargetEnum;
use App\Models\Admin;
use App\Models\GroupedNotification;
use App\Models\User;
use App\Notifications\GroupedNotificationAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;

class SendGroupedNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    private const int CHUNK_SIZE = 200;

    public function __construct(public GroupedNotification $groupedNotification) {}

    public function handle(): void
    {
        $notification = new GroupedNotificationAlert($this->groupedNotification->content);

        match ($this->groupedNotification->target) {
            GroupedNotificationTargetEnum::ADMINS => $this->notifyChunked(Admin::query(), $notification),
            GroupedNotificationTargetEnum::USERS => $this->notifyChunked(User::query(), $notification),
            GroupedNotificationTargetEnum::ALL => $this->notifyBoth($notification),
        };
    }

    private function notifyBoth(GroupedNotificationAlert $notification): void
    {
        $this->notifyChunked(Admin::query(), $notification);
        $this->notifyChunked(User::query(), $notification);
    }

    private function notifyChunked(Builder $query, GroupedNotificationAlert $notification): void
    {
        $query->chunkById(self::CHUNK_SIZE, function ($recipients) use ($notification) {
            Notification::send($recipients, $notification);
        });
    }
}
