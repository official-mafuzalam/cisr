<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Notifications\ServiceRequestActivityNotification;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');
        $user = $request->user();
        $cisrsNotifications = $user instanceof User
            ? $user->notifications()->where('type', ServiceRequestActivityNotification::class)
            : null;

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user,
            ],
            'notifications' => [
                'unreadCount' => $cisrsNotifications ? (clone $cisrsNotifications)->whereNull('read_at')->count() : 0,
                'recent' => $cisrsNotifications
                    ? (clone $cisrsNotifications)->latest()->limit(5)->get(['id', 'data', 'read_at', 'created_at'])
                        ->map(static fn ($notification): array => [
                            'id' => $notification->id,
                            'ticket_no' => $notification->data['ticket_no'],
                            'title' => $notification->data['title'],
                            'message' => $notification->data['message'],
                            'request_id' => $notification->data['request_id'],
                            'read_at' => $notification->read_at?->toIso8601String(),
                            'created_at' => $notification->created_at?->toIso8601String(),
                        ])
                        ->values()
                    : [],
            ],
        ];
    }
}
