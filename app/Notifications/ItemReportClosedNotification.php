<?php

namespace App\Notifications;

use App\Models\ItemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItemReportClosedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ItemReport $itemReport)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your lost-item report was closed')
            ->greeting('Hello '.$notifiable->name)
            ->line('An administrator closed your lost-item report: '.$this->itemReport->title.'.')
            ->action('View item report', route('lost-found.show', $this->itemReport));
    }
}
