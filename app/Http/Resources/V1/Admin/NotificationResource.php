<?php

namespace App\Http\Resources\V1\Admin;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notification */
class NotificationResource extends JsonResource
{
    /**
     * @return array<mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'body' => $this->body,
            'status' => $this->read_at ? 'read' : 'unread',
            'admin' => new AdminResource($this->whenLoaded('notifiable')),
            'created_at' => $this->created_at,
        ];
    }
}
