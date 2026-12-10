<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->activeUser($request);
        $notifications = $user->notifications()
            ->where('type', ServiceRequestActivityNotification::class)
            ->latest()
            ->paginate(20)
            ->through(fn (DatabaseNotification $notification): array => $this->notificationData($notification));

        return Inertia::render('notifications/Index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()
                ->where('type', ServiceRequestActivityNotification::class)
                ->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $this->findNotification($this->activeUser($request), $notification)->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->activeUser($request)
            ->unreadNotifications()
            ->where('type', ServiceRequestActivityNotification::class)
            ->update(['read_at' => now()]);

        return back();
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $databaseNotification = $this->findNotification($this->activeUser($request), $notification);
        $requestId = $databaseNotification->data['request_id'] ?? null;
        abort_unless(is_int($requestId) || (is_string($requestId) && ctype_digit($requestId)), 404);

        $serviceRequest = ServiceRequest::query()->findOrFail((int) $requestId);
        $this->authorize('view', $serviceRequest);
        $databaseNotification->markAsRead();

        return to_route('requests.show', $serviceRequest);
    }

    private function activeUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active, 403);

        return $user;
    }

    private function findNotification(User $user, string $id): DatabaseNotification
    {
        return $user->notifications()
            ->where('type', ServiceRequestActivityNotification::class)
            ->findOrFail($id);
    }

    /**
     * @return array<string, mixed>
     */
    private function notificationData(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'ticket_no' => $notification->data['ticket_no'],
            'title' => $notification->data['title'],
            'message' => $notification->data['message'],
            'request_id' => $notification->data['request_id'],
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
