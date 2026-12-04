<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class TaskAssignedPushNotification extends Notification
{
    public function __construct(
        public readonly Task $task
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $picName = $this->task->pic?->name ?? 'PIC';
        $deadlineText = $this->task->deadline_at
            ? ' (Tenggat: ' . $this->task->deadline_at->copy()->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i') . ' WIB)'
            : '';

        $body = sprintf(
            '%s menugaskan: "%s"%s',
            $picName,
            $this->task->title,
            $deadlineText
        );

        return (new WebPushMessage)
            ->title('Tugas Baru dari PIC')
            ->icon('/icons/icon-192x192.png')
            ->badge('/icons/icon-192x192.png')
            ->body($body)
            ->tag('task-assigned-' . $this->task->id)
            ->data([
                'url' => route('intern.tasks.show', $this->task),
            ]);
    }
}
