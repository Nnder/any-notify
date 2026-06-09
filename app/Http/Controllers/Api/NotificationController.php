<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexNotificationRequest;
use App\Http\Requests\StoreNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $notification = $this->notifications->create(
            userId: (int) $request->validated('user_id'),
            channel: $request->channel(),
            message: (string) $request->validated('message'),
        );

        return NotificationResource::make($notification)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Notification $notification): NotificationResource
    {
        return NotificationResource::make($notification);
    }

    public function index(IndexNotificationRequest $request, User $user): AnonymousResourceCollection
    {
        $notifications = $user->notifications()
            ->status($request->status())
            ->channel($request->channel())
            ->latest()
            ->paginate(15);

        return NotificationResource::collection($notifications);
    }
}
