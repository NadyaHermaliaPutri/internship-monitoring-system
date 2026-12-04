<?php

namespace App\Services;

use App\Enums\LogbookStatus;
use App\Enums\TaskStatus;
use App\Models\LeaveRequest;
use App\Models\Logbook;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class HeaderNotificationService
{
    /**
     * Mengambil ringkasan notifikasi real-time (gabungan Database Notifications & pengingat Modul 3) sesuai role pengguna.
     *
     * @return array{count: int, unread_db_count: int, items: array<int, array<string, mixed>>}
     */
    public function forUser(User $user, int $limit = 8): array
    {
        $dbItems = [];
        $unreadDbCount = 0;

        if (Schema::hasTable('notifications')) {
            $unreadDbCount = $user->unreadNotifications()->count();
            $dbNotifications = $user->unreadNotifications()
                ->latest()
                ->limit($limit)
                ->get();

            foreach ($dbNotifications as $notif) {
                $data = $notif->data ?? [];
                $occurredAt = $notif->created_at?->timezone(config('wantrace.timezone', 'Asia/Jakarta'));
                $dbItems[] = [
                    'id' => $notif->id,
                    'is_database' => true,
                    'is_unread' => is_null($notif->read_at),
                    'category' => $data['category'] ?? 'system',
                    'type' => $data['type'] ?? 'info',
                    'title' => $data['title'] ?? 'Notifikasi',
                    'message' => $data['message'] ?? '',
                    'url' => $data['action_url'] ?? route('notifications.index'),
                    'action_url' => $data['action_url'] ?? route('notifications.index'),
                    'read_url' => route('notifications.read', $notif->id),
                    'meta' => $occurredAt
                        ? $occurredAt->translatedFormat('d M Y, H:i').' WIB'
                        : null,
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        $computedItems = $this->computedForUser($user);

        // Hindari duplikasi bila kejadian yang sama sudah tercatat pada database notifications
        $seenKeys = [];
        foreach ($dbItems as $dbItem) {
            $seenKeys[$dbItem['title'].'|'.$dbItem['url']] = true;
        }

        $items = $dbItems;
        foreach ($computedItems as $computedItem) {
            $key = $computedItem['title'].'|'.$computedItem['url'];
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;
            $items[] = $computedItem;
        }

        usort($items, static fn (array $a, array $b): int => ($b['sort_timestamp'] ?? 0) <=> ($a['sort_timestamp'] ?? 0));

        return [
            'count' => count($items),
            'unread_db_count' => $unreadDbCount,
            'items' => array_slice($items, 0, $limit),
        ];
    }

    /**
     * Mengambil seluruh notifikasi real-time (Tugas, Logbook, & Izin) sesuai role pengguna, terurut terbaru di atas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function computedForUser(User $user): array
    {
        $items = match ($user->role) {
            'intern' => $this->forIntern($user),
            'pic' => $this->forPic($user),
            'admin' => $this->forAdmin($user),
            default => [],
        };

        usort($items, static fn (array $a, array $b): int => ($b['sort_timestamp'] ?? 0) <=> ($a['sort_timestamp'] ?? 0));

        return $items;
    }

    /**
     * @return array<int, array{type: string, title: string, message: string, url: string, meta: ?string}>
     */
    private function forIntern(User $intern): array
    {
        $items = [];
        $now = Carbon::now(Task::TIMEZONE);
        $approachingCutoff = $now->copy()->addHours(24);
        $seenTaskIds = [];

        if (Schema::hasTable('tasks')) {
            // 1. Tugas perlu revisi
            $revisionTasks = Task::query()
                ->where('intern_user_id', $intern->id)
                ->where('status', TaskStatus::RevisionRequested->value)
                ->orderByDesc('updated_at')
                ->get();

            foreach ($revisionTasks as $task) {
                $seenTaskIds[$task->id] = true;
                $occurredAt = ($task->updated_at ?? $task->assigned_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'danger',
                    'title' => 'Tugas Perlu Revisi',
                    'message' => sprintf('Tugas "%s" perlu direvisi.', $task->title),
                    'url' => route('intern.tasks.show', $task),
                    'meta' => $task->deadline_at
                        ? 'Deadline: '.$task->deadline_at->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i')
                        : null,
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }

            // 2. Tugas aktif yang overdue, mendekati deadline (<= 24 jam), atau baru ditugaskan (assigned)
            $activeTasks = Task::query()
                ->where('intern_user_id', $intern->id)
                ->where('status', '!=', TaskStatus::Accepted->value)
                ->orderByDesc('assigned_at')
                ->orderByDesc('id')
                ->get();

            foreach ($activeTasks as $task) {
                if (isset($seenTaskIds[$task->id])) {
                    continue;
                }

                $isOverdue = $task->isOverdue($now);
                $isApproaching = ! $isOverdue
                    && $task->deadline_at !== null
                    && $task->deadline_at->lte($approachingCutoff);

                if ($isOverdue) {
                    $occurredAt = ($task->deadline_at ?? $task->updated_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                    $items[] = [
                        'is_database' => false,
                        'type' => 'danger',
                        'title' => 'Tugas Melewati Deadline',
                        'message' => sprintf('Tugas "%s" sudah melewati batas waktu.', $task->title),
                        'url' => route('intern.tasks.show', $task),
                        'meta' => 'Overdue • '.$task->deadline_at?->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i'),
                        'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                    ];
                } elseif ($isApproaching) {
                    $occurredAt = ($task->updated_at ?? $task->assigned_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                    $items[] = [
                        'is_database' => false,
                        'type' => 'warning',
                        'title' => 'Mendekati Deadline',
                        'message' => sprintf('Tugas "%s" harus dikumpulkan sebelum %s.', $task->title, $task->deadline_at?->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i')),
                        'url' => route('intern.tasks.show', $task),
                        'meta' => $task->remainingTimeLabel($now),
                        'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                    ];
                } elseif ($task->status === TaskStatus::Assigned) {
                    $occurredAt = ($task->assigned_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                    $items[] = [
                        'is_database' => false,
                        'type' => 'info',
                        'title' => 'Tugas Baru',
                        'message' => sprintf('Tugas baru "%s" telah diberikan.', $task->title),
                        'url' => route('intern.tasks.show', $task),
                        'meta' => $task->deadline_at
                            ? 'Deadline: '.$task->deadline_at->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i')
                            : null,
                        'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                    ];
                }
            }
        }

        if (Schema::hasTable('logbooks')) {
            // 3. Logbook manual perlu revisi
            $revisionLogbooks = Logbook::query()
                ->manual()
                ->where('intern_user_id', $intern->id)
                ->where('status', LogbookStatus::RevisionRequested->value)
                ->orderByDesc('reviewed_at')
                ->orderByDesc('id')
                ->get();

            foreach ($revisionLogbooks as $logbook) {
                $occurredAt = ($logbook->reviewed_at ?? $logbook->updated_at ?? $logbook->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'danger',
                    'title' => 'Logbook Perlu Revisi',
                    'message' => sprintf('Catatan "%s" (%s) perlu diperbaiki.', $logbook->title, $logbook->log_date->translatedFormat('d M Y')),
                    'url' => route('intern.logbooks.show', $logbook),
                    'meta' => 'Logbook Harian',
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array{type: string, title: string, message: string, url: string, meta: ?string}>
     */
    private function forPic(User $pic): array
    {
        $items = [];

        if (Schema::hasTable('tasks')) {
            $tasksAwaitingReview = Task::query()
                ->with('intern:id,name')
                ->where('pic_user_id', $pic->id)
                ->whereIn('status', [TaskStatus::Submitted->value, TaskStatus::Resubmitted->value])
                ->orderByDesc('updated_at')
                ->get();

            foreach ($tasksAwaitingReview as $task) {
                $occurredAt = ($task->updated_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'warning',
                    'title' => 'Menunggu Review Tugas',
                    'message' => sprintf('%s mengumpulkan tugas "%s".', $task->intern?->name ?? 'Peserta', $task->title),
                    'url' => route('pic.tasks.show', $task),
                    'meta' => $task->status->label(),
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('logbooks')) {
            $pendingLogbooks = Logbook::query()
                ->with(['intern:id,name', 'relatedTask:id,pic_user_id'])
                ->manual()
                ->where('status', LogbookStatus::Pending->value)
                ->forPic($pic->id)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get()
                ->filter(fn (Logbook $logbook) => $logbook->isReviewableByPic($pic->id));

            foreach ($pendingLogbooks as $logbook) {
                $occurredAt = ($logbook->updated_at ?? $logbook->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'info',
                    'title' => 'Menunggu Review Logbook',
                    'message' => sprintf('%s mengisi logbook "%s".', $logbook->intern?->name ?? 'Peserta', $logbook->title),
                    'url' => route('pic.logbooks.show', $logbook),
                    'meta' => $logbook->log_date->translatedFormat('d M Y'),
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array{type: string, title: string, message: string, url: string, meta: ?string}>
     */
    private function forAdmin(User $admin): array
    {
        $items = [];

        if (Schema::hasTable('tasks')) {
            // Tugas buatan Admin ini yang menunggu review
            $adminTasksAwaitingReview = Task::query()
                ->with('intern:id,name')
                ->where('pic_user_id', $admin->id)
                ->whereIn('status', [TaskStatus::Submitted->value, TaskStatus::Resubmitted->value])
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();

            foreach ($adminTasksAwaitingReview as $task) {
                $occurredAt = ($task->updated_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'warning',
                    'title' => 'Menunggu Review Tugas Anda',
                    'message' => sprintf('%s mengumpulkan tugas "%s".', $task->intern?->name ?? 'Peserta', $task->title),
                    'url' => route('admin.tasks.show', $task),
                    'meta' => $task->status->label(),
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('logbooks')) {
            // Logbook manual Mandiri atau yang ditujukan langsung ke Admin ini yang menunggu review
            $adminPendingLogbooks = Logbook::query()
                ->with('intern:id,name')
                ->manual()
                ->where('status', LogbookStatus::Pending->value)
                ->where(function ($q) use ($admin) {
                    $q->whereNull('target_pic_user_id')
                        ->orWhere('target_pic_user_id', $admin->id);
                })
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->filter(fn (Logbook $logbook) => $logbook->canBeReviewedBy($admin));

            foreach ($adminPendingLogbooks as $logbook) {
                $occurredAt = ($logbook->updated_at ?? $logbook->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'info',
                    'title' => 'Menunggu Review Logbook',
                    'message' => sprintf('%s menyelesaikan logbook "%s".', $logbook->intern?->name ?? 'Peserta', $logbook->title),
                    'url' => route('admin.logbooks.show', $logbook),
                    'meta' => $logbook->log_date->translatedFormat('d M Y'),
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('leave_requests')) {
            $pendingLeaves = LeaveRequest::query()
                ->with('intern:id,name')
                ->pending()
                ->orderByDesc('created_at')
                ->limit(5)
                ->get();

            foreach ($pendingLeaves as $leave) {
                $typeLabel = $leave->isSick() ? 'Sakit' : 'Izin';
                $occurredAt = ($leave->created_at ?? $leave->updated_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'warning',
                    'title' => "Pengajuan {$typeLabel} Menunggu Review",
                    'message' => sprintf('%s mengajukan %s (%s).', $leave->intern?->name ?? 'Peserta', strtolower($typeLabel), $leave->start_date?->translatedFormat('d M Y') ?? '-'),
                    'url' => route('admin.leave.index'),
                    'meta' => 'Verifikasi Izin/Sakit',
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        if (Schema::hasTable('tasks')) {
            $overdueTasks = Task::query()
                ->with('intern:id,name')
                ->whereHas('intern', fn ($q) => $q->where('is_active', true))
                ->overdue()
                ->orderByDesc('deadline_at')
                ->limit(5)
                ->get();

            foreach ($overdueTasks as $task) {
                $occurredAt = ($task->deadline_at ?? $task->updated_at ?? $task->created_at)?->timezone(Task::TIMEZONE);
                $items[] = [
                    'is_database' => false,
                    'type' => 'danger',
                    'title' => 'Tugas Melewati Deadline',
                    'message' => sprintf('Tugas "%s" (%s) melewati tenggat waktu.', $task->title, $task->intern?->name ?? 'Peserta'),
                    'url' => route('admin.tasks.show', $task),
                    'meta' => $task->deadline_at?->timezone(Task::TIMEZONE)->translatedFormat('d M Y, H:i'),
                    'sort_timestamp' => $occurredAt?->timestamp ?? 0,
                ];
            }
        }

        return $items;
    }
}
