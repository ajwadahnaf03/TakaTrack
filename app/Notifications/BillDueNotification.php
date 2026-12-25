<?php

namespace App\Notifications;

use App\Models\Bill;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The email reminder for a bill (R10). */
class BillDueNotification extends Notification
{
    public function __construct(public Bill $bill)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Bill reminder: '.$this->bill->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->bill->title.' of ৳'.number_format($this->bill->amount, 2).' is due on '.$this->bill->due_date->format('d M Y').'.')
            ->line($this->bill->dueLabel().'.')
            ->action('Open my bills', route('bills.index'))
            ->line('After you pay it, mark it as paid in TakaTrack to stop the reminders.');
    }
}
