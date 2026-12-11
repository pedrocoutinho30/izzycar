<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/** Outro parceiro referenciou um cliente que ainda está atribuído a um parceiro (12 meses). */
class PartnerAttributionConflictNotification extends Notification
{
    use Queueable;

    public function __construct(private Client $client, private User $parceiroPedido, private User $parceiroAtual)
    {
    }

    public function via($notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return (new WebPushMessage())
            ->title('Conflito de parceiros — ' . $this->client->name)
            ->icon('/img/logo-arredondado.png')
            ->body("{$this->parceiroPedido->full_name} referenciou um cliente de {$this->parceiroAtual->full_name}.")
            ->tag('conflito-parceiro-' . $this->client->id)
            ->data(['url' => route('admin.v2.leads.show', $this->client->id)]);
    }
}
