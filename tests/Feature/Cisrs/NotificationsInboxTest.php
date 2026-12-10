<?php

use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestActivityNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

function cisrsDatabaseNotification(User $user, int $requestId, ?string $type = null, ?Carbon\Carbon $readAt = null): DatabaseNotification
{
    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => $type ?? ServiceRequestActivityNotification::class,
        'data' => [
            'request_id' => $requestId,
            'ticket_no' => 'CIS-2026-000001',
            'title' => 'Broken classroom fan',
            'message' => 'The request status changed.',
        ],
        'read_at' => $readAt,
    ]);
}

it('shows only CISRS notifications and shares the unread count', function () {
    $user = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $user->id]);
    $notification = cisrsDatabaseNotification($user, $serviceRequest->id);
    cisrsDatabaseNotification($user, $serviceRequest->id, 'App\\Notifications\\ItemClaimOutcomeNotification');

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadCount', 1)
            ->has('notifications.data', 1)
            ->where('notifications.data.0.id', $notification->id)
            ->where('notifications.data.0.message', 'The request status changed.'));

    $this->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unreadCount', 1)
            ->has('notifications.recent', 1));
});

it('allows users to mark only their own CISRS notifications as read', function () {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);
    $notification = cisrsDatabaseNotification($owner, $serviceRequest->id);

    $this->actingAs($otherUser)
        ->post(route('notifications.read', $notification->id))
        ->assertNotFound();

    $this->actingAs($owner)
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect();

    expect($notification->refresh()->read_at)->not->toBeNull();
});

it('checks request visibility before opening and marking a notification as read', function () {
    $owner = User::factory()->create();
    $otherRequester = User::factory()->create();
    $foreignRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);
    $foreignNotification = cisrsDatabaseNotification($otherRequester, $foreignRequest->id);

    $this->actingAs($otherRequester)
        ->post(route('notifications.open', $foreignNotification->id))
        ->assertForbidden();

    expect($foreignNotification->refresh()->read_at)->toBeNull();

    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);
    $notification = cisrsDatabaseNotification($owner, $serviceRequest->id);
    $this->actingAs($owner)
        ->post(route('notifications.open', $notification->id))
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect($notification->refresh()->read_at)->not->toBeNull();
});

it('marks only unread CISRS notifications as read in bulk', function () {
    $user = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $user->id]);
    $unread = cisrsDatabaseNotification($user, $serviceRequest->id);
    $read = cisrsDatabaseNotification($user, $serviceRequest->id, readAt: now());
    $other = cisrsDatabaseNotification($user, $serviceRequest->id, 'App\\Notifications\\ItemClaimOutcomeNotification');

    $this->actingAs($user)->post(route('notifications.read-all'))->assertRedirect();

    expect($unread->refresh()->read_at)->not->toBeNull()
        ->and($read->refresh()->read_at)->not->toBeNull()
        ->and($other->refresh()->read_at)->toBeNull();
});
