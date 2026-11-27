<?php

namespace App\Notifications;

use App\Models\FeedCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi database ketika simulasi pemberian pakan gagal.
 * Disimpan pada tabel notifications (multi-user, per penerima).
 */
class FeedingFailedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly FeedCommand $command) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pemberian pakan gagal',
            'message' => sprintf(
                'Perintah %s gram untuk kolam %s gagal diproses.',
                number_format((float) $this->command->amount_grams, 2, ',', '.'),
                $this->command->pond?->name ?? '-'
            ),
            'command_id' => $this->command->id,
            'url' => route('history.index'),
        ];
    }
}
