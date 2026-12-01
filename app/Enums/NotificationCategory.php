<?php

namespace App\Enums;

/**
 * Tipos de notificação push que o estudante liga ou desliga em
 * Configurações → Notificações. Cada PushNotification declara o seu.
 */
enum NotificationCategory: string
{
    case Messages = 'messages';
    case Friendships = 'friendships';
    case Deadlines = 'deadlines';
    case Streak = 'streak';

    public function label(): string
    {
        return match ($this) {
            self::Messages => __('Mensagens'),
            self::Friendships => __('Amizades'),
            self::Deadlines => __('Prazos de atividades e provas'),
            self::Streak => __('Foguinho'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Messages => __('Quando um amigo te manda uma mensagem.'),
            self::Friendships => __('Pedidos de amizade recebidos e aceitos.'),
            self::Deadlines => __('Atividades que vencem nas próximas 24 horas (às 8h).'),
            self::Streak => __('Lembrete à noite quando seu foguinho está para apagar (às 20h).'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Messages => 'chat_bubble',
            self::Friendships => 'group',
            self::Deadlines => 'event_upcoming',
            self::Streak => 'local_fire_department',
        };
    }
}
