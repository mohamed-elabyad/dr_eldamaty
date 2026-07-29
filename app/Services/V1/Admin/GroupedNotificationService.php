<?php

namespace App\Services\V1\Admin;

use App\Enums\GroupedNotificationTargetEnum;
use App\Jobs\SendGroupedNotificationJob;
use App\Models\Admin;
use App\Models\GroupedNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GroupedNotificationService
{
    public function send(string $content, GroupedNotificationTargetEnum $target, Admin $sentByAdmin): GroupedNotification
    {
        $recipientsCount = $this->countRecipients($target);

        $groupedNotification = DB::transaction(function () use ($content, $target, $sentByAdmin, $recipientsCount) {
            return GroupedNotification::query()->create([
                'content' => $content,
                'target' => $target,
                'sent_by_admin_id' => $sentByAdmin->id,
                'recipients_count' => $recipientsCount,
            ]);
        });

        SendGroupedNotificationJob::dispatch($groupedNotification);

        return $groupedNotification;
    }

    private function countRecipients(GroupedNotificationTargetEnum $target): int
    {
        return match ($target) {
            GroupedNotificationTargetEnum::ADMINS => Admin::query()->count(),
            GroupedNotificationTargetEnum::USERS => User::query()->count(),
            GroupedNotificationTargetEnum::ALL => Admin::query()->count() + User::query()->count(),
        };
    }
}
