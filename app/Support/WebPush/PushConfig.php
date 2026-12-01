<?php

namespace App\Support\WebPush;

use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Http\Request;

/**
 * Configuração do push que o front (resources/js/pwa.js) recebe: a chave
 * pública VAPID e o endpoint que este navegador já registrou nesta sessão.
 */
final class PushConfig
{
    /**
     * @return array{publicKey: string|null, subscribeUrl: string, syncedEndpoint: string|null}
     */
    public static function forRequest(Request $request): array
    {
        return [
            'publicKey' => VapidKeys::fromConfig()?->encodedPublicKey(),
            'subscribeUrl' => route('push-subscriptions.store'),
            'syncedEndpoint' => $request->session()->get(PushSubscriptionController::SESSION_KEY),
        ];
    }
}
