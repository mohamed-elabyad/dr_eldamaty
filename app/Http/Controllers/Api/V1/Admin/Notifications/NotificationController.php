<?php

namespace App\Http\Controllers\Api\V1\Admin\Notifications;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\Admin\NotificationResource;
use App\Models\Admin;
use App\Models\Notification;
use App\Responses\CustomJsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = Notification::query()
            ->where('notifiable_type', Admin::morphAlias())
            ->with('notifiable')
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'notifications' => NotificationResource::collection($notifications),
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'per_page' => $notifications->perPage(),
                    'total' => $notifications->total(),
                ],
            ],
        );
    }

    public function show(Notification $notification)
    {
        if ($notification->notifiable_type !== Admin::morphAlias()) {
            return CustomJsonResponse::exception(
                message: __('exceptions.model_not_found'),
                description: __('exceptions.model_not_found'),
                statusCode: Response::HTTP_NOT_FOUND,
            );
        }

        return CustomJsonResponse::success(
            data: ['notification' => NotificationResource::make($notification->load('notifiable'))],
        );
    }

    public function markAsRead(Notification $notification)
    {
        $notification->markAsRead();

        return CustomJsonResponse::success();
    }

    public function markAllAsRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return CustomJsonResponse::success();
    }
}
