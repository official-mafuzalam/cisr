<?php

namespace App\Notifications;

use App\Enums\ActivityAction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceRequestActivityNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $requestId,
        public readonly string $ticketNumber,
        public readonly string $title,
        public readonly ActivityAction $action,
        public readonly ?string $fromValue = null,
        public readonly ?string $toValue = null,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Store in-app notifications immediately so they appear even when no queue worker is running; only mail is queued.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
            'mail' => (string) config('queue.default'),
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'request_id' => $this->requestId,
            'ticket_no' => $this->ticketNumber,
            'title' => $this->title,
            'event' => $this->action->value,
            'message' => $this->message(),
            'status' => $this->action === ActivityAction::StatusChanged ? $this->toValue : null,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Update for request {$this->ticketNumber}")
            ->greeting('Hello '.$notifiable->name)
            ->line("{$this->ticketNumber}: {$this->title}")
            ->line($this->message());
    }

    private function message(): string
    {
        return match ($this->action) {
            ActivityAction::Created => 'A new service request has been submitted.',
            ActivityAction::Assigned => 'The request assignment was updated.',
            ActivityAction::StatusChanged => $this->toValue
                ? 'The request status changed to '.str_replace('_', ' ', $this->toValue).'.'
                : 'The request status was updated.',
            ActivityAction::PriorityChanged => 'The request priority was updated.',
            ActivityAction::Commented => 'A new public comment was added.',
            ActivityAction::Escalated => 'The overdue request has been escalated.',
            ActivityAction::Reopened => 'The request was reopened.',
            ActivityAction::AutoClosed => 'The request was automatically closed after its resolved response period.',
            default => 'The request was updated.',
        };
    }
}
