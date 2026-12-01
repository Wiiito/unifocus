<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Friendship;
use App\Models\User;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\NewDirectMessage;
use App\Notifications\StreakAtRisk;
use App\Notifications\TestNotification;
use App\Support\WebPush\VapidKeys;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('notification-settings.edit'))->assertRedirect(route('login'));
    }

    public function test_every_category_starts_turned_on(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('notification-settings.edit'))
            ->assertOk()
            ->assertSee('Prazos de atividades e provas');

        $checkedToggles = preg_match_all('/name="categories\[\w+\]" value="1"\s+checked/', $response->getContent());
        $this->assertSame(count(NotificationCategory::cases()), $checkedToggles);
    }

    public function test_unchecked_categories_are_turned_off(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('notification-settings.update'), ['categories' => ['messages' => '1', 'deadlines' => '1']])
            ->assertRedirect(route('notification-settings.edit'))
            ->assertSessionHas('flash');

        $user->refresh();
        $this->assertTrue($user->wantsPushFor(NotificationCategory::Messages));
        $this->assertTrue($user->wantsPushFor(NotificationCategory::Deadlines));
        $this->assertFalse($user->wantsPushFor(NotificationCategory::Friendships));
        $this->assertFalse($user->wantsPushFor(NotificationCategory::Streak));
    }

    public function test_category_value_must_be_boolean(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('notification-settings.update'), ['categories' => ['streak' => 'talvez']])
            ->assertSessionHasErrors('categories.streak');
    }

    public function test_turned_off_category_still_reaches_the_bell_but_not_the_phone(): void
    {
        $user = User::factory()->create(['notification_preferences' => ['streak' => false]]);
        Notification::fake();

        $user->notify(new StreakAtRisk(5));

        Notification::assertSentTo($user, StreakAtRisk::class, fn ($notification, array $channels): bool => $channels === ['database']);
    }

    public function test_turned_on_category_is_pushed_to_the_phone(): void
    {
        $user = User::factory()->create(['notification_preferences' => ['streak' => true]]);
        Notification::fake();

        $user->notify(new StreakAtRisk(5));

        Notification::assertSentTo($user, StreakAtRisk::class, fn ($notification, array $channels): bool => $channels === ['database', WebPushChannel::class]);
    }

    public function test_turned_off_messages_send_nothing(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create(['notification_preferences' => ['messages' => false]]);
        Friendship::factory()->accepted()->create(['requester_id' => $sender->id, 'addressee_id' => $recipient->id]);
        Notification::fake();

        $this->actingAs($sender)->post(route('messages.store', $recipient), ['body' => 'Oi!']);

        Notification::assertNotSentTo($recipient, NewDirectMessage::class);
    }

    public function test_test_notification_ignores_preferences(): void
    {
        $user = User::factory()->create(['notification_preferences' => array_fill_keys(array_column(NotificationCategory::cases(), 'value'), false)]);
        Notification::fake();

        $user->notify(new TestNotification);

        Notification::assertSentTo($user, TestNotification::class, fn ($notification, array $channels): bool => in_array(WebPushChannel::class, $channels, true));
    }

    public function test_first_visit_invites_to_turn_on_notifications(): void
    {
        $this->configureVapid();

        $this->actingAs(User::factory()->create())
            ->get(route('notification-settings.edit'))
            ->assertSee('notificationOnboarding', false)
            ->assertSee('Ativar as notificações?');
    }

    public function test_invite_is_not_repeated_after_the_student_answered(): void
    {
        $this->configureVapid();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('notification-settings.prompted'))->assertNoContent();

        $this->assertNotNull($user->fresh()->notifications_prompted_at);
        $this->actingAs($user->fresh())
            ->get(route('notification-settings.edit'))
            ->assertDontSee('notificationOnboarding', false);
    }

    public function test_answering_again_keeps_the_first_answer_time(): void
    {
        $user = User::factory()->create(['notifications_prompted_at' => now()->subWeek()]);
        $firstAnswer = $user->notifications_prompted_at;

        $this->actingAs($user)->post(route('notification-settings.prompted'))->assertNoContent();

        $this->assertTrue($user->fresh()->notifications_prompted_at->equalTo($firstAnswer));
    }

    public function test_without_push_configured_there_is_no_invite(): void
    {
        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('notification-settings.edit'))
            ->assertOk()
            ->assertDontSee('notificationOnboarding', false)
            ->assertSee('As notificações push ainda não estão disponíveis');
    }

    private function configureVapid(): void
    {
        $vapid = VapidKeys::generate('mailto:suporte@unifocus.test');

        config([
            'webpush.vapid.public_key' => $vapid->encodedPublicKey(),
            'webpush.vapid.private_key' => $vapid->encodedPrivateKey(),
        ]);
    }
}
