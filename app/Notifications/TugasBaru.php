<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class TugasBaru extends Notification
{
    public function __construct(
        private string $judul,
        private string $pesan,
        private string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['judul' => $this->judul, 'pesan' => $this->pesan, 'url' => $this->url];
    }
}
