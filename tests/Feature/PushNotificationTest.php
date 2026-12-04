<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssignedPushNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 18, 10, 0, 0, 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_guest_and_inactive_user_cannot_store_or_delete_push_subscriptions(): void
    {
        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/sample-endpoint-1',
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
            'content_encoding' => 'aes128gcm',
        ];

        $this->postJson(route('push-subscriptions.store'), $payload)->assertUnauthorized();
        $this->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $payload['endpoint']])->assertUnauthorized();

        $inactiveIntern = User::factory()->create(['role' => 'intern', 'is_active' => false]);
        $this->actingAs($inactiveIntern)->postJson(route('push-subscriptions.store'), $payload)->assertForbidden();
        $this->actingAs($inactiveIntern)->deleteJson(route('push-subscriptions.destroy'), ['endpoint' => $payload['endpoint']])->assertForbidden();
    }

    public function test_active_user_can_store_and_delete_own_push_subscription(): void
    {
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $endpoint = 'https://fcm.googleapis.com/fcm/send/intern-endpoint-123';

        $this->actingAs($intern)->postJson(route('push-subscriptions.store'), [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                'auth' => 'tBHItJI5svbpez7KI4CCXg',
            ],
            'content_encoding' => 'aes128gcm',
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('push_subscriptions', [
            'subscribable_type' => User::class,
            'subscribable_id' => $intern->id,
            'endpoint' => $endpoint,
        ]);

        $this->actingAs($intern)->deleteJson(route('push-subscriptions.destroy'), [
            'endpoint' => $endpoint,
        ])->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseMissing('push_subscriptions', [
            'subscribable_type' => User::class,
            'subscribable_id' => $intern->id,
            'endpoint' => $endpoint,
        ]);
    }

    public function test_push_subscription_validation_rejects_invalid_payload(): void
    {
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $this->actingAs($intern)->postJson(route('push-subscriptions.store'), [
            'endpoint' => 'not-a-valid-url',
            'keys' => [
                'p256dh' => '',
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['endpoint', 'keys.p256dh', 'keys.auth']);
    }

    public function test_creating_task_sends_web_push_notification_to_target_intern_only(): void
    {
        Notification::fake();
        Config::set('webpush.vapid.public_key', 'test-public-key');

        $pic = User::factory()->create(['role' => 'pic', 'name' => 'Budi Mentor', 'is_active' => true]);
        $targetIntern = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $otherIntern = User::factory()->create(['role' => 'intern', 'is_active' => true]);

        $targetIntern->updatePushSubscription(
            'https://fcm.googleapis.com/fcm/send/target-intern',
            'p256dh-target',
            'auth-target',
            'aes128gcm'
        );
        $otherIntern->updatePushSubscription(
            'https://fcm.googleapis.com/fcm/send/other-intern',
            'p256dh-other',
            'auth-other',
            'aes128gcm'
        );

        $response = $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $targetIntern->id,
            'title' => 'Integrasi Push Notification PWA',
            'description' => 'Pastikan notifikasi masuk ke peserta tujuan.',
            'deadline_at' => '2026-11-21 17:00:00',
        ]);

        $task = Task::first();
        $this->assertNotNull($task);
        $response->assertRedirect(route('pic.tasks.show', $task));

        Notification::assertSentTo(
            $targetIntern,
            TaskAssignedPushNotification::class,
            function (TaskAssignedPushNotification $notification, array $channels) use ($targetIntern, $task): bool {
                $this->assertSame([WebPushChannel::class], $channels);

                $message = $notification->toWebPush($targetIntern, $notification)->toArray();
                $this->assertSame('Tugas Baru dari PIC', $message['title']);
                $this->assertStringContainsString('Budi Mentor', $message['body']);
                $this->assertStringContainsString('Integrasi Push Notification PWA', $message['body']);
                $this->assertSame('/icons/icon-192x192.png', $message['icon']);
                $this->assertSame('/icons/icon-192x192.png', $message['badge']);
                $this->assertSame('task-assigned-' . $task->id, $message['tag']);
                $this->assertSame(route('intern.tasks.show', $task), $message['data']['url'] ?? null);

                return true;
            }
        );

        Notification::assertNotSentTo($otherIntern, TaskAssignedPushNotification::class);
    }

    public function test_task_creation_succeeds_even_when_web_push_delivery_throws_exception(): void
    {
        Config::set('webpush.vapid.public_key', 'test-public-key');

        $pic = User::factory()->create(['role' => 'pic', 'is_active' => true]);
        $intern = User::factory()->create(['role' => 'intern', 'is_active' => true]);
        $intern->updatePushSubscription(
            'https://fcm.googleapis.com/fcm/send/failing-endpoint',
            'p256dh-fail',
            'auth-fail',
            'aes128gcm'
        );

        $this->app->bind(WebPushChannel::class, function () {
            return new class extends WebPushChannel {
                public function __construct() {}

                public function send($notifiable, \Illuminate\Notifications\Notification $notification): void
                {
                    throw new \RuntimeException('Simulated push gateway failure');
                }
            };
        });

        $response = $this->actingAs($pic)->post(route('pic.tasks.store'), [
            'intern_user_id' => $intern->id,
            'title' => 'Tugas Tetap Tersimpan Walau Push Gagal',
            'description' => 'Uji ketahanan transaksi tugas.',
            'deadline_at' => '2026-11-21 17:00:00',
        ]);

        $task = Task::first();
        $this->assertNotNull($task);
        $response->assertRedirect(route('pic.tasks.show', $task));
        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Tugas Tetap Tersimpan Walau Push Gagal',
        ]);
    }
}
