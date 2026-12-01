<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\Messages\WebPushMessage;
use Illuminate\Notifications\Notification;

/**
 * Base das notificações do estudante: o mesmo conteúdo vai para o sino
 * (database) e para os dispositivos inscritos (Web Push).
 *
 * Quando a notificação também fica no sino, o clique no push passa por
 * notifications.show, que a marca como lida antes de levar ao destino.
 *
 * O push respeita as preferências do estudante (Configurações →
 * Notificações); o sino recebe sempre.
 */
abstract class PushNotification extends Notification
{
    abstract protected function message(object $notifiable): WebPushMessage;

    /**
     * Tipo que o estudante pode desligar. NULL = sempre enviada (ex.: teste).
     */
    abstract protected function category(): ?NotificationCategory;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', ...$this->pushChannel($notifiable)];
    }

    /**
     * Esta notificação chega ao celular deste estudante (preferências respeitadas)?
     */
    public function pushesTo(object $notifiable): bool
    {
        return in_array(WebPushChannel::class, $this->via($notifiable), true);
    }

    /**
     * @return array<int, string>
     */
    protected function pushChannel(object $notifiable): array
    {
        $category = $this->category();

        if ($category !== null && $notifiable instanceof User && ! $notifiable->wantsPushFor($category)) {
            return [];
        }

        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable): WebPushMessage
    {
        $message = $this->message($notifiable);

        return in_array('database', $this->via($notifiable), true)
            ? $message->withUrl(route('notifications.show', $this->id))
            : $message;
    }

    /**
     * @return array{title: string, body: string, url: string, symbol: string}
     */
    public function toArray(object $notifiable): array
    {
        return $this->message($notifiable)->toArray();
    }
}
