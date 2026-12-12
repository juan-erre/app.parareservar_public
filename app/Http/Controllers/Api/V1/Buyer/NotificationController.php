<?php

namespace App\Http\Controllers\Api\V1\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Buyer\NotificationResource;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Http\Request;

// Es el controlador backend encargado de proporcionar el centro de notificaciones para los compradores, permitiéndoles consultar su historial de avisos de forma paginada, ver detalles individuales y marcar notificaciones (individual o masivamente) como leídas de manera segura.
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(
            max($request->integer('per_page', 20), 1),
            100,
        );

        $notifications = $request
            ->user()
            ->notifications()
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return NotificationResource::collection(
            $notifications,
        );
    }

    public function show(
        Request $request,
        string $notification,
    ) {
        $notification = $this->findOwnNotification(
            $request,
            $notification,
        );

        return response()->json([
            'data' => $this->payload($notification),
        ]);
    }

    public function markAsRead(
        Request $request,
        string $notification,
    ) {
        $notification = $this->findOwnNotification(
            $request,
            $notification,
        );

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $notification->refresh();

        return response()->json([
            'data' => $this->payload($notification),
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $request
            ->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return response()->json([
            'message' =>
                'Todas las notificaciones han sido marcadas como leídas.',
        ]);
    }

    private function findOwnNotification(
        Request $request,
        string $notificationId,
    ): DatabaseNotification {
        return $request
            ->user()
            ->notifications()
            ->whereKey($notificationId)
            ->firstOrFail();
    }

    private function payload(
        DatabaseNotification $notification,
    ): array {
        $readAt = $notification->read_at;

        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'data' => $notification->data,
            'read_at' => $readAt?->toISOString(),
            'is_read' => $readAt !== null,
            'created_at' => $notification->created_at?->toISOString(),
            'updated_at' => $notification->updated_at?->toISOString(),
        ];
    }
}