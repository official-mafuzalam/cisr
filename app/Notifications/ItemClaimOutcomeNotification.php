<?php

namespace App\Notifications;

use App\Models\ItemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItemClaimOutcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ItemReport $itemReport,
        public readonly bool $returned,
    ) {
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
        $message = (new MailMessage)
            ->subject('Update about your item claim')
            ->greeting('Hello '.$notifiable->name);

        if ($this->returned) {
            $message->line('The finder has marked the found item as returned to you.');
        } else {
            $message->line('The item was handed over to another claimant. Your claim was not selected.');
        }

        return $message->action('View item report', route('lost-found.show', $this->itemReport));
    }
}
