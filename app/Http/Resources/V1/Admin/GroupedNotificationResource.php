<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\GroupedNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GroupedNotification */
class GroupedNotificationResource extends JsonResource
{
    /**
     * @return array<mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'target' => $this->target,
            'recipients_count' => $this->recipients_count,
            'sent_by_admin' => new AdminResource($this->whenLoaded('sentByAdmin')),
            'created_at' => $this->created_at,
        ];
    }
}
