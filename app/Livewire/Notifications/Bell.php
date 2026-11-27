<?php

namespace App\Livewire\Notifications;

use Livewire\Component;

/**
 * Lonceng notifikasi pada topbar. Membaca tabel notifications milik user aktif.
 */
class Bell extends Component
{
    public bool $open = false;

    public function markAllAsRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.notifications.bell', [
            'unreadCount' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->limit(6)->get(),
        ]);
    }
}
