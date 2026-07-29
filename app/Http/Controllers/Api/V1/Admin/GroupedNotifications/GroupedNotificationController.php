<?php

namespace App\Http\Controllers\Api\V1\Admin\GroupedNotifications;

use App\Enums\GroupedNotificationTargetEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Admin\GroupedNotifications\IndexGroupedNotificationRequest;
use App\Http\Requests\V1\Admin\GroupedNotifications\StoreGroupedNotificationRequest;
use App\Http\Resources\V1\Admin\GroupedNotificationResource;
use App\Models\GroupedNotification;
use App\Responses\CustomJsonResponse;
use App\Services\V1\Admin\GroupedNotificationService;
use Symfony\Component\HttpFoundation\Response;

class GroupedNotificationController extends Controller
{
    public function __construct(
        private readonly GroupedNotificationService $groupedNotificationService
    ) {}

    public function index(IndexGroupedNotificationRequest $request)
    {
        $groupedNotifications = GroupedNotification::query()
            ->with('sentByAdmin')
            ->latest()
            ->paginate(perPage: $request->integer('per_page', 15));

        return CustomJsonResponse::success(
            data: [
                'grouped_notifications' => GroupedNotificationResource::collection($groupedNotifications),
                'pagination' => [
                    'current_page' => $groupedNotifications->currentPage(),
                    'last_page' => $groupedNotifications->lastPage(),
                    'per_page' => $groupedNotifications->perPage(),
                    'total' => $groupedNotifications->total(),
                ],
            ],
        );
    }

    public function store(StoreGroupedNotificationRequest $request)
    {
        $groupedNotification = $this->groupedNotificationService->send(
            content: $request->validated('content'),
            target: $request->enum('target', GroupedNotificationTargetEnum::class),
            sentByAdmin: $request->user(),
        );

        return CustomJsonResponse::success(
            message: __('grouped_notifications.created'),
            data: ['grouped_notification' => $groupedNotification->load('sentByAdmin')->toResource()],
            statusCode: Response::HTTP_CREATED,
        );
    }
}
