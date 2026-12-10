<?php

namespace App\Notifications;

use App\Models\ItemReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ItemClaimSubmittedNotification extends Notification implements ShouldQueue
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
            ->subject('A claim was submitted for your found item')
            ->greeting('Hello '.$notifiable->name)
            ->line('Someone has submitted a claim for an item you reported finding.')
            ->line('Sign in to review the claim and arrange an in-person ownership check.')
            ->action('Review item report', route('lost-found.show', $this->itemReport));
    }
}
