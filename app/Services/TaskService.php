<?php

namespace App\Services;

use App\Enums\TaskReviewDecision;
use App\Enums\TaskStatus;
use App\Models\Logbook;
use App\Models\Task;
use App\Models\TaskReview;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Notifications\TaskAssignedPushNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(
        private readonly LogbookService $logbookService,
        private readonly MediaStorageService $mediaStorageService
    ) {}

    /**
     * Mengambil waktu server saat ini sesuai standar Asia/Jakarta.
     */
    public function now(): Carbon
    {
        return Carbon::now(Task::TIMEZONE);
    }

    /**
     * Memeriksa apakah peserta adalah user role=intern dan is_active=true.
     * Dalam model Multi-PIC, setiap PIC aktif dapat memberikan tugas kepada seluruh peserta magang aktif.
     */
    public function isInternAssignableByPic(int $picUserId, int $internUserId, ?string $onDate = null): bool
    {
        return User::query()
            ->whereKey($internUserId)
            ->where('role', 'intern')
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Mengambil daftar seluruh peserta magang aktif (role=intern, is_active=true) beserta institusinya
     * untuk pemilihan multi-peserta pada form penugasan.
     *
     * @return Collection<int, User>
     */
    public function getActiveAssignedInternsForPic(int $picUserId): Collection
    {
        $interns = User::query()
            ->where('role', 'intern')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        if ($interns->isNotEmpty() && Schema::hasTable('intern_profiles')) {
            $institutions = DB::table('intern_profiles')
                ->whereIn('user_id', $interns->pluck('id'))
                ->pluck('institution', 'user_id');

            $interns->each(function (User $intern) use ($institutions): void {
                $intern->setAttribute('institution', $institutions->get($intern->id));
            });
        }

        return $interns;
    }

    /**
     * Mendistribusikan 1 tugas kepada satu atau beberapa peserta magang aktif sekaligus
     * secara atomik dalam 1 DB Transaction:
     * - Setiap file lampiran (maks. 5) hanya diunggah & disimpan 1 kali di media_files / local_private.
     * - Membuat 1 baris tasks (status assigned) + 1 entri otomatis logbooks per peserta,
     *   lalu mengaitkan file lampiran melalui tabel pivot task_attachments.
     *
     * @param  array{intern_user_ids?: array<int, int|string>, intern_user_id?: int|string, title: string, description?: ?string, deadline_at: string}  $data
     * @param  array<int, UploadedFile>|UploadedFile|null  $attachmentFiles
     * @return Collection<int, Task>
     */
    public function createTasksForInterns(User $pic, array $data, array|UploadedFile|null $attachmentFiles = []): Collection
    {
        $rawIds = $data['intern_user_ids'] ?? (isset($data['intern_user_id']) ? [$data['intern_user_id']] : []);
        $internIds = array_values(array_unique(array_map('intval', is_array($rawIds) ? $rawIds : [])));

        if ($internIds === []) {
            throw ValidationException::withMessages([
                'intern_user_ids' => 'Minimal pilih 1 peserta magang penerima tugas.',
            ]);
        }

        $validCount = User::query()
            ->whereIn('id', $internIds)
            ->where('role', 'intern')
            ->where('is_active', true)
            ->count();

        if ($validCount !== count($internIds)) {
            throw ValidationException::withMessages([
                'intern_user_ids' => 'Terdapat peserta yang tidak valid atau sudah tidak aktif.',
            ]);
        }

        $files = $attachmentFiles instanceof UploadedFile
            ? [$attachmentFiles]
            : array_values(array_filter((array) $attachmentFiles, static fn (mixed $f): bool => $f instanceof UploadedFile));

        $assignedAt = $this->now();
        $deadlineAt = Carbon::parse($data['deadline_at'], Task::TIMEZONE);
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;

        $createdTasks = DB::transaction(function () use ($pic, $internIds, $data, $description, $assignedAt, $deadlineAt, $files) {
            $sharedMediaIds = [];

            foreach ($files as $attachmentFile) {
                $mediaFile = $this->mediaStorageService->storeUploadedFile(
                    file: $attachmentFile,
                    owner: $pic,
                    category: 'task_attachment'
                );
                $sharedMediaIds[] = $mediaFile->id;
            }

            $creatorLabel = $pic->isAdmin() ? 'Admin' : 'PIC';
            $logbookTitle = Str::limit('Penugasan '.$creatorLabel.': '.$data['title'], 150, '');
            $logbookDescription = sprintf(
                '%s (%s) memberikan tugas baru: "%s" dengan batas waktu pengumpulan %s WIB.',
                $creatorLabel,
                $pic->name,
                $data['title'],
                $deadlineAt->translatedFormat('d M Y H:i')
            );

            if ($description !== null) {
                $logbookDescription .= "\n\nDeskripsi Tugas:\n".$description;
            }

            $createdTasks = new Collection;

            foreach ($internIds as $internId) {
                $task = Task::create([
                    'pic_user_id' => $pic->id,
                    'intern_user_id' => $internId,
                    'title' => $data['title'],
                    'description' => $description,
                    'assigned_at' => $assignedAt,
                    'deadline_at' => $deadlineAt,
                    'status' => TaskStatus::Assigned,
                ]);

                if ($sharedMediaIds !== []) {
                    // Diisi secara eksplisit via service (attachment_media_id sengaja tidak berada di $fillable)
                    $task->attachment_media_id = $sharedMediaIds[0];
                    $task->save();
                    $task->attachments()->syncWithoutDetaching($sharedMediaIds);
                }

                $this->logbookService->recordTaskAssignmentEntry(
                    internUserId: $task->intern_user_id,
                    taskId: $task->id,
                    taskTitle: $logbookTitle,
                    activityDescription: $logbookDescription,
                    logDate: $assignedAt->toDateString()
                );

                $createdTasks->push($task);
            }

            return $createdTasks;
        });

        // Kirim Web Push di luar DB transaction agar kegagalan jaringan/push tidak membatalkan penyimpanan tugas
        foreach ($createdTasks as $createdTask) {
            $this->sendTaskAssignedPushNotification($createdTask);
        }

        return $createdTasks;
    }

    /**
     * Mengirim Web Push Notification secara aman (best-effort) saat tugas baru dibuat.
     */
    protected function sendTaskAssignedPushNotification(Task $task): void
    {
        try {
            if (empty(config('webpush.vapid.public_key'))) {
                return;
            }

            $task->loadMissing(['pic:id,name', 'intern']);
            $intern = $task->intern;

            if (! $intern || ! $intern->is_active || ! $intern->isIntern()) {
                return;
            }

            if (! $intern->pushSubscriptions()->exists()) {
                return;
            }

            $intern->notify(new TaskAssignedPushNotification($task));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim Web Push notifikasi tugas baru.', [
                'task_id' => $task->id,
                'intern_user_id' => $task->intern_user_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Wrapper kompatibilitas untuk membuat 1 tugas tunggal bagi 1 peserta.
     *
     * @param  array{intern_user_id: int, title: string, description?: ?string, deadline_at: string}  $data
     * @param  array<int, UploadedFile>|UploadedFile|null  $attachmentFiles
     */
    public function createTask(User $pic, array $data, array|UploadedFile|null $attachmentFiles = null): Task
    {
        return $this->createTasksForInterns($pic, $data, $attachmentFiles)->firstOrFail();
    }

    /**
     * Memperbarui detail tugas (judul, deskripsi, deadline_at, menambah/melepas multi-lampiran) oleh PIC/Admin pembuat.
     * Melepas lampiran hanya melakukan detach dari pivot (tidak menghapus record media_files/file fisik).
     * Tidak membuat baris logbook otomatis baru (anti-duplikasi).
     *
     * @param  array{title: string, description?: ?string, deadline_at: string, remove_attachment_ids?: array<int, int|string>}  $data
     * @param  array<int, UploadedFile>|UploadedFile|null  $attachmentFiles
     */
    public function updateTask(
        Task $task,
        array $data,
        array|UploadedFile|null $attachmentFiles = [],
        ?User $actor = null,
        bool $replacePrimaryLegacy = false
    ): Task {
        $files = $attachmentFiles instanceof UploadedFile
            ? [$attachmentFiles]
            : array_values(array_filter((array) $attachmentFiles, static fn (mixed $f): bool => $f instanceof UploadedFile));

        $removeIds = array_values(array_unique(array_map('intval', (array) ($data['remove_attachment_ids'] ?? []))));

        return DB::transaction(function () use ($task, $data, $files, $removeIds, $actor, $replacePrimaryLegacy) {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! $locked->canBeEditedByPic()) {
                throw ValidationException::withMessages([
                    'task' => 'Tugas yang sudah diterima (accepted) tidak dapat diubah.',
                ]);
            }

            $deadlineAt = Carbon::parse($data['deadline_at'], Task::TIMEZONE);
            $description = isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null;

            $locked->update([
                'title' => $data['title'],
                'description' => $description,
                'deadline_at' => $deadlineAt,
            ]);

            // Pastikan lampiran legacy (bila ada) sudah tersinkron di pivot sebelum operasi detach/attach
            if ($locked->attachment_media_id !== null) {
                $locked->attachments()->syncWithoutDetaching([$locked->attachment_media_id]);
            }

            if ($removeIds !== []) {
                $locked->attachments()->detach($removeIds);
                if ($locked->attachment_media_id !== null && in_array((int) $locked->attachment_media_id, $removeIds, true)) {
                    $locked->attachment_media_id = $locked->attachments()->pluck('media_files.id')->first();
                    $locked->save();
                }
            }

            $currentCount = $locked->attachments()->count();
            if (($currentCount + count($files)) > 5) {
                throw ValidationException::withMessages([
                    'attachments' => 'Total lampiran pada satu tugas maksimal 5 file.',
                ]);
            }

            if ($files !== []) {
                $owner = $actor ?? $locked->pic()->firstOrFail();
                $newMediaIds = [];

                foreach ($files as $attachmentFile) {
                    $mediaFile = $this->mediaStorageService->storeUploadedFile(
                        file: $attachmentFile,
                        owner: $owner,
                        category: 'task_attachment'
                    );
                    $newMediaIds[] = $mediaFile->id;
                }

                $locked->attachments()->syncWithoutDetaching($newMediaIds);

                if ($replacePrimaryLegacy || $locked->attachment_media_id === null) {
                    $locked->attachment_media_id = $newMediaIds[0];
                    $locked->save();
                }
            }

            return $locked->refresh();
        });
    }

    /**
     * Transisi status tugas oleh peserta pemilik dari assigned -> in_progress.
     * Menolak keras transisi dari status selain assigned atau percobaan mengubah ke accepted.
     */
    public function startTask(Task $task, User $intern): Task
    {
        return DB::transaction(function () use ($task, $intern) {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            $locked->assertCanTransitionTo(TaskStatus::InProgress, $intern);

            $locked->update([
                'status' => TaskStatus::InProgress,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Menyimpan pengumpulan hasil tugas (baris baru di task_submissions, tidak pernah menimpa baris lama),
     * menyimpan file bukti ke private storage (jika ada), dan memperbarui status tugas:
     * - assigned / in_progress -> submitted
     * - revision_requested -> resubmitted
     *
     * @param  array{submission_url?: ?string, submission_note?: ?string}  $data
     */
    public function submitTask(Task $task, User $intern, array $data, ?UploadedFile $evidenceFile = null): TaskSubmission
    {
        return DB::transaction(function () use ($task, $intern, $data, $evidenceFile) {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            $nextStatus = $locked->status?->nextStatusAfterSubmission() ?? TaskStatus::Submitted;
            $locked->assertCanTransitionTo($nextStatus, $intern);

            $url = isset($data['submission_url']) && trim((string) $data['submission_url']) !== ''
                ? trim((string) $data['submission_url'])
                : null;

            if ($url === null && $evidenceFile === null) {
                throw ValidationException::withMessages([
                    'submission_url' => 'Minimal salah satu bukti tugas (tautan URL atau berkas/video) wajib diisi.',
                ]);
            }

            $mediaFileId = null;
            if ($evidenceFile !== null) {
                $mediaFile = $this->mediaStorageService->storeUploadedFile(
                    file: $evidenceFile,
                    owner: $intern,
                    category: 'task_evidence'
                );
                $mediaFileId = $mediaFile->id;
            }

            $nextSubmissionNumber = ((int) $locked->submissions()->max('submission_number')) + 1;

            $submission = TaskSubmission::create([
                'task_id' => $locked->id,
                'submitted_by' => $intern->id,
                'submission_number' => $nextSubmissionNumber,
                'submission_note' => $data['submission_note'] ?? null,
                'submission_url' => $url,
                'evidence_media_id' => $mediaFileId,
                'submitted_at' => $this->now(),
            ]);

            $locked->update([
                'status' => $nextStatus,
            ]);

            return $submission;
        });
    }

    /**
     * Meninjau pengumpulan hasil tugas terbaru oleh PIC penanggung jawab tugas.
     * Selalu membuat baris baru di task_reviews (tidak pernah menimpa review lama) di dalam DB::transaction:
     * - revision_requested: wajib feedback, mengubah status tugas -> revision_requested
     * - accepted: mengubah status tugas -> accepted, mengisi accepted_at & accepted_by
     *
     * @param  array{decision: string, feedback?: ?string, task_submission_id?: ?int}  $data
     */
    public function reviewTask(Task $task, User $pic, array $data): TaskReview
    {
        return DB::transaction(function () use ($task, $pic, $data) {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            $decision = TaskReviewDecision::from($data['decision']);
            $targetStatus = $decision->toTaskStatus();

            $locked->assertCanTransitionTo($targetStatus, $pic);

            /** @var TaskSubmission|null $latestSubmission */
            $latestSubmission = $locked->submissions()->orderByDesc('submission_number')->first();

            if (! $latestSubmission) {
                throw ValidationException::withMessages([
                    'task_submission_id' => 'Belum ada pengumpulan hasil tugas yang dapat ditinjau.',
                ]);
            }

            if (! empty($data['task_submission_id']) && (int) $data['task_submission_id'] !== $latestSubmission->id) {
                throw ValidationException::withMessages([
                    'task_submission_id' => 'Peninjauan hanya dapat dilakukan pada pengumpulan (submission) versi terbaru.',
                ]);
            }

            // Cegah duplikasi review pada submission terbaru yang sudah pernah direview
            if ($latestSubmission->reviews()->exists()) {
                throw ValidationException::withMessages([
                    'task_submission_id' => 'Pengumpulan versi terbaru ini sudah pernah ditinjau.',
                ]);
            }

            $feedback = isset($data['feedback']) && trim((string) $data['feedback']) !== ''
                ? trim((string) $data['feedback'])
                : null;

            if ($decision === TaskReviewDecision::RevisionRequested && ($feedback === null || mb_strlen($feedback) < 5)) {
                throw ValidationException::withMessages([
                    'feedback' => 'Catatan revisi (feedback) wajib diisi minimal 5 karakter ketika meminta revisi.',
                ]);
            }

            $now = $this->now();

            $review = TaskReview::create([
                'task_submission_id' => $latestSubmission->id,
                'reviewed_by' => $pic->id,
                'decision' => $decision,
                'feedback' => $feedback,
                'reviewed_at' => $now,
            ]);

            if ($decision === TaskReviewDecision::Accepted) {
                $locked->update([
                    'status' => TaskStatus::Accepted,
                    'accepted_at' => $now,
                    'accepted_by' => $pic->id,
                ]);
            } else {
                $updatePayload = [
                    'status' => TaskStatus::RevisionRequested,
                ];

                if (! empty($data['revision_deadline_at'])) {
                    $updatePayload['deadline_at'] = Carbon::parse((string) $data['revision_deadline_at'], Task::TIMEZONE);
                }

                $locked->update($updatePayload);
            }

            return $review;
        });
    }
}
