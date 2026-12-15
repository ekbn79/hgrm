<?php

namespace App\Notifications;

use App\Models\GrmCase;
use App\Notifications\Channels\ExpoPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CaseAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /** Events that also go out by email (others stay in-app + push to avoid inbox noise). */
    private const EMAIL_EVENTS = ['referred', 'escalated', 'high_priority', 'resolved', 'reminder'];

    public function __construct(public GrmCase $case, public string $event, public string $message) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        if (in_array($this->event, self::EMAIL_EVENTS, true) && $notifiable->email) {
            $channels[] = 'mail';
        }
        if ($notifiable->deviceTokens()->exists()) {
            $channels[] = ExpoPushChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[HGRM] {$this->message}")
            ->line($this->message)
            ->action('Open case', route('cases.show', $this->case))
            ->line('This message was sent by the Harmonised GRM MIS. Do not forward personal information.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'message' => $this->message,
            'case_reference' => $this->case->reference,
            'case_uuid' => $this->case->uuid,
        ];
    }

    public function toExpoPush(object $notifiable): array
    {
        return ['title' => 'HGRM', 'body' => $this->message, 'data' => ['reference' => $this->case->reference, 'event' => $this->event]];
    }
}
