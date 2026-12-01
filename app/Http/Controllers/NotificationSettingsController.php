<?php

namespace App\Http\Controllers;

use App\Enums\NotificationCategory;
use App\Http\Requests\UpdateNotificationSettingsRequest;
use App\Support\WebPush\PushConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Configurações → Notificações: liga o push neste celular e escolhe quais
 * tipos de aviso o estudante quer receber.
 */
class NotificationSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('notification-settings.edit', [
            'categories' => NotificationCategory::cases(),
            'user' => $request->user(),
            'pushConfig' => PushConfig::forRequest($request),
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['notification_preferences' => $request->preferences()])->save();

        return redirect()->route('notification-settings.edit')->with('flash', __('Preferências de notificação salvas.'));
    }

    /**
     * O app já perguntou (no primeiro acesso) se o estudante quer ativar as
     * notificações; a pergunta não volta, o caminho passa a ser este menu.
     */
    public function prompted(Request $request): Response
    {
        $user = $request->user();

        if ($user->notifications_prompted_at === null) {
            $user->forceFill(['notifications_prompted_at' => now()])->save();
        }

        return response()->noContent();
    }
}
