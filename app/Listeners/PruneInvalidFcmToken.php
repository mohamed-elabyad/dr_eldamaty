<?php

namespace App\Listeners;

use App\Models\FcmToken;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\LocalizedFcmChannel;
use Illuminate\Notifications\Events\NotificationFailed;
use Kreait\Firebase\Messaging\MessageTarget;
use Kreait\Firebase\Messaging\SendReport;

class PruneInvalidFcmToken
{
    public function handle(NotificationFailed $event): void
    {
        if (! in_array($event->channel, [LocalizedFcmChannel::class, FcmChannel::class], true)) {
            return;
        }

        $report = $event->data['report'] ?? null;

        if (! $report instanceof SendReport) {
            return;
        }

        if (! $report->messageWasSentToUnknownToken() && ! $report->messageTargetWasInvalid()) {
            return;
        }

        if ($report->target()->type() !== MessageTarget::TOKEN) {
            return;
        }

        FcmToken::where('token', $report->target()->value())->delete();
    }
}
